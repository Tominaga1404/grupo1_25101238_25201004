<?php
require_once __DIR__ . '/../models/LocacaoModel.php';
require_once __DIR__ . '/../config/Validador.php';

class LocacaoController
{
    private const MSG_ERRO = 'Não foi possível concluir a operação. Tente novamente.';

    private LocacaoModel $model;

    public function __construct()
    {
        $this->model = new LocacaoModel();
    }

    /** GET /locacoes */
    public function index(): void
    {
        try {
            $locacoes = $this->model->listar();
            $filiais  = $this->model->filiais();
        } catch (PDOException $e) {
            registrarErro($e, 'locacoes.index');
            flash('erro', self::MSG_ERRO);
            $locacoes = $filiais = [];
        }
        view('locacoes/index', ['locacoes' => $locacoes, 'filiais' => $filiais]);
    }

    /** GET /locacoes/nova */
    public function nova(): void
    {
        $this->exibirForm([
            'data_retirada'           => date('Y-m-d'),
            'data_prevista_devolucao' => date('Y-m-d', strtotime('+1 day')),
        ], []);
    }

    /** POST /locacoes/salvar */
    public function salvar(): void
    {
        $dados = [
            'id_cliente'              => post('id_cliente'),
            'id_veiculo'              => post('id_veiculo'),
            'id_filial_retirada'      => post('id_filial_retirada'),
            'data_retirada'           => post('data_retirada'),
            'data_prevista_devolucao' => post('data_prevista_devolucao'),
        ];
        $erros = [];

        $idCliente = Validador::inteiroPositivo($dados['id_cliente']);
        $idVeiculo = Validador::inteiroPositivo($dados['id_veiculo']);
        $idFilial  = Validador::inteiroPositivo($dados['id_filial_retirada']);

        // --- validação de datas ---
        if (!Validador::data($dados['data_retirada'])) {
            $erros['data_retirada'] = 'Data de retirada inválida.';
        }
        if (!Validador::data($dados['data_prevista_devolucao'])) {
            $erros['data_prevista_devolucao'] = 'Data de devolução inválida.';
        } elseif (!isset($erros['data_retirada'])
            && !Validador::dataPosterior($dados['data_retirada'], $dados['data_prevista_devolucao'])) {
            $erros['data_prevista_devolucao'] = 'A data de devolução deve ser posterior à data de retirada.';
        }

        try {
            if (!$idCliente || !$this->model->existe('cliente', $idCliente)) {
                $erros['id_cliente'] = 'Selecione um cliente válido.';
            }
            if (!$idFilial || !$this->model->existe('filial', $idFilial)) {
                $erros['id_filial_retirada'] = 'Selecione uma filial válida.';
            }
            $diaria = $idVeiculo ? $this->model->diariaVeiculoDisponivel($idVeiculo) : null;
            if ($diaria === null) {
                $erros['id_veiculo'] = 'Selecione um veículo disponível.';
            }

            if (!$erros) {
                // O valor é calculado no servidor; nunca confiamos em valor vindo do formulário.
                $dias = (new DateTime($dados['data_retirada']))->diff(new DateTime($dados['data_prevista_devolucao']))->days;
                $this->model->criar([
                    'id_cliente'              => $idCliente,
                    'id_veiculo'              => $idVeiculo,
                    'id_filial_retirada'      => $idFilial,
                    'data_retirada'           => $dados['data_retirada'],
                    'data_prevista_devolucao' => $dados['data_prevista_devolucao'],
                    'valor_total'             => round($dias * $diaria, 2),
                ]);
                flash('sucesso', "Locação registrada: {$dias} diária(s), total R$ " . number_format($dias * $diaria, 2, ',', '.') . '.');
                redirecionar('/locacoes');
            }
        } catch (PDOException $e) {
            registrarErro($e, 'locacoes.salvar');
            $erros['geral'] = self::MSG_ERRO;
        }

        $this->exibirForm($dados, $erros);
    }

    /** POST /locacoes/devolver */
    public function devolver(): void
    {
        $id      = Validador::inteiroPositivo($_POST['id_locacao'] ?? null);
        $data    = post('data_real_devolucao');
        $filial  = Validador::inteiroPositivo($_POST['id_filial_devolucao'] ?? null);

        try {
            $loc = $id ? $this->model->buscarPorId($id) : null;

            if (!$loc || $loc['data_real_devolucao'] !== null) {
                flash('erro', 'Locação inválida ou já devolvida.');
            } elseif (!Validador::data($data)) {
                flash('erro', 'Data de devolução inválida.');
            } elseif ($data < $loc['data_retirada']) {
                flash('erro', 'A data de devolução não pode ser anterior à data de retirada.');
            } elseif (!$filial || !$this->model->existe('filial', $filial)) {
                flash('erro', 'Selecione a filial de devolução.');
            } else {
                $dias  = max(1, (new DateTime($loc['data_retirada']))->diff(new DateTime($data))->days);
                $total = round($dias * (float) $this->model->diariaDaLocacao($id), 2);
                $this->model->devolver($id, $data, $filial, $total);
                flash('sucesso', 'Devolução registrada. Valor final: R$ ' . number_format($total, 2, ',', '.') . '.');
            }
        } catch (PDOException $e) {
            registrarErro($e, 'locacoes.devolver');
            flash('erro', self::MSG_ERRO);
        }
        redirecionar('/locacoes');
    }

    private function exibirForm(array $dados, array $erros): void
    {
        try {
            $clientes = $this->model->clientes();
            $veiculos = $this->model->veiculosDisponiveis();
            $filiais  = $this->model->filiais();
        } catch (PDOException $e) {
            registrarErro($e, 'locacoes.form');
            $clientes = $veiculos = $filiais = [];
            $erros['geral'] = self::MSG_ERRO;
        }
        view('locacoes/form', compact('dados', 'erros', 'clientes', 'veiculos', 'filiais'));
    }
}
