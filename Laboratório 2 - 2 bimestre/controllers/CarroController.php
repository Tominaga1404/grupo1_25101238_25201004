<?php
require_once __DIR__ . '/../models/CarroModel.php';
require_once __DIR__ . '/../config/Validador.php';

class CarroController
{
    private const MSG_ERRO = 'Não foi possível concluir a operação. Tente novamente.';

    private CarroModel $model;

    public function __construct()
    {
        $this->model = new CarroModel();
    }

    /** GET /carros */
    public function index(): void
    {
        $busca = trim((string) ($_GET['busca'] ?? ''));
        try {
            $carros = $this->model->listar($busca);
        } catch (PDOException $e) {
            registrarErro($e, 'carros.index');
            flash('erro', self::MSG_ERRO);
            $carros = [];
        }
        view('carros/index', ['carros' => $carros, 'busca' => $busca]);
    }

    /** GET /carros/novo */
    public function novo(): void
    {
        $this->exibirForm(['situacao' => 'Disponível', 'ano' => date('Y')], []);
    }

    /** POST /carros/salvar */
    public function salvar(): void
    {
        [$dados, $erros] = $this->validar(null);

        if ($erros) {
            $this->exibirForm($dados, $erros);
            return;
        }

        try {
            $this->model->inserir($dados);
            flash('sucesso', 'Carro cadastrado com sucesso.');
            redirecionar('/carros');
        } catch (PDOException $e) {
            registrarErro($e, 'carros.salvar');
            $msg = codigoErroMysql($e) === 1062 ? 'Já existe um carro com esta placa.' : self::MSG_ERRO;
            $this->exibirForm($dados, ['geral' => $msg]);
        }
    }

    /** GET /carros/editar?id=N */
    public function editar(): void
    {
        $id = Validador::inteiroPositivo($_GET['id'] ?? null);
        if (!$id) {
            flash('erro', 'Carro inválido.');
            redirecionar('/carros');
        }

        try {
            $carro = $this->model->buscarPorId($id);
        } catch (PDOException $e) {
            registrarErro($e, 'carros.editar');
            flash('erro', self::MSG_ERRO);
            redirecionar('/carros');
        }

        if (!$carro) {
            flash('erro', 'Carro não encontrado.');
            redirecionar('/carros');
        }

        // Formulário já vem preenchido com os dados atuais
        $this->exibirForm($carro, []);
    }

    /** POST /carros/atualizar */
    public function atualizar(): void
    {
        $id = Validador::inteiroPositivo($_POST['id_veiculo'] ?? null);
        if (!$id) {
            flash('erro', 'Carro inválido.');
            redirecionar('/carros');
        }

        [$dados, $erros] = $this->validar($id);
        $dados['id_veiculo'] = $id;

        if ($erros) {
            $this->exibirForm($dados, $erros);
            return;
        }

        try {
            $this->model->atualizar($id, $dados);
            flash('sucesso', 'Carro atualizado com sucesso.');
            redirecionar('/carros');
        } catch (PDOException $e) {
            registrarErro($e, 'carros.atualizar');
            $msg = codigoErroMysql($e) === 1062 ? 'Já existe um carro com esta placa.' : self::MSG_ERRO;
            $this->exibirForm($dados, ['geral' => $msg]);
        }
    }

    /** POST /carros/excluir  -> soft delete */
    public function excluir(): void
    {
        $id = Validador::inteiroPositivo($_POST['id_veiculo'] ?? null);
        try {
            if ($id && $this->model->excluir($id)) {
                flash('sucesso', 'Carro movido para a lixeira (soft delete). O registro continua no banco.');
            } else {
                flash('erro', 'Carro não encontrado.');
            }
        } catch (PDOException $e) {
            registrarErro($e, 'carros.excluir');
            flash('erro', self::MSG_ERRO);
        }
        redirecionar('/carros');
    }

    /** GET /carros/lixeira */
    public function lixeira(): void
    {
        try {
            $carros = $this->model->listarExcluidos();
        } catch (PDOException $e) {
            registrarErro($e, 'carros.lixeira');
            flash('erro', self::MSG_ERRO);
            $carros = [];
        }
        view('carros/lixeira', ['carros' => $carros]);
    }

    /** POST /carros/restaurar */
    public function restaurar(): void
    {
        $id = Validador::inteiroPositivo($_POST['id_veiculo'] ?? null);
        try {
            if ($id && $this->model->restaurar($id)) {
                flash('sucesso', 'Carro restaurado.');
            } else {
                flash('erro', 'Carro não encontrado.');
            }
        } catch (PDOException $e) {
            registrarErro($e, 'carros.restaurar');
            flash('erro', self::MSG_ERRO);
        }
        redirecionar('/carros/lixeira');
    }

    /**
     * POST /carros/excluir-definitivo  (somente admin)
     * Demonstração da Etapa 5: tenta um DELETE físico. Como a aplicação
     * conecta com app_locadora (sem privilégio DELETE), o MySQL nega
     * com o erro 1142. O detalhe vai para o log; a tela mostra só um aviso.
     */
    public function excluirDefinitivo(): void
    {
        $id = Validador::inteiroPositivo($_POST['id_veiculo'] ?? null);
        try {
            if ($id) {
                $this->model->excluirDefinitivo($id);
                flash('sucesso', 'Registro apagado fisicamente (o usuário do banco tem privilégio DELETE).');
            }
        } catch (PDOException $e) {
            registrarErro($e, 'carros.excluirDefinitivo');
            if (codigoErroMysql($e) === 1142) {
                flash('erro', 'Operação negada pelo banco de dados: a aplicação não tem permissão para exclusão física.');
            } else {
                flash('erro', self::MSG_ERRO);
            }
        }
        redirecionar('/carros/lixeira');
    }

    // ---------------------------------------------------------------------

    /** Valida e normaliza a entrada. Retorna [dados, erros]. */
    private function validar(?int $idAtual): array
    {
        $dados = [
            'modelo'       => post('modelo'),
            'placa'        => Validador::normalizarPlaca(post('placa')),
            'ano'          => post('ano'),
            'situacao'     => post('situacao'),
            'id_categoria' => post('id_categoria'),
        ];
        $erros = [];

        if ($dados['modelo'] === '') {
            $erros['modelo'] = 'O modelo é obrigatório.';
        } elseif (mb_strlen($dados['modelo']) > 100) {
            $erros['modelo'] = 'O modelo deve ter no máximo 100 caracteres.';
        }

        if ($dados['placa'] === '') {
            $erros['placa'] = 'A placa é obrigatória.';
        } elseif (!Validador::placa($dados['placa'])) {
            $erros['placa'] = 'Placa inválida. Use o formato ABC1234 ou ABC1D23.';
        }

        if (!Validador::ano($dados['ano'])) {
            $erros['ano'] = 'Ano inválido. Informe um ano entre 1950 e ' . ((int) date('Y') + 1) . '.';
        } else {
            $dados['ano'] = (int) $dados['ano'];
        }

        if (!in_array($dados['situacao'], Validador::SITUACAO_VEICULO, true)) {
            $erros['situacao'] = 'Situação inválida.';
        }

        $idCat = Validador::inteiroPositivo($dados['id_categoria']);
        try {
            if (!$idCat || !$this->model->categoriaExiste($idCat)) {
                $erros['id_categoria'] = 'Selecione uma categoria válida.';
            } else {
                $dados['id_categoria'] = $idCat;
            }

            if (!isset($erros['placa']) && $this->model->placaEmUso($dados['placa'], $idAtual)) {
                $erros['placa'] = 'Já existe um carro com esta placa.';
            }
        } catch (PDOException $e) {
            registrarErro($e, 'carros.validar');
            $erros['geral'] = self::MSG_ERRO;
        }

        return [$dados, $erros];
    }

    private function exibirForm(array $carro, array $erros): void
    {
        try {
            $categorias = $this->model->categorias();
        } catch (PDOException $e) {
            registrarErro($e, 'carros.categorias');
            $categorias = [];
            $erros['geral'] = self::MSG_ERRO;
        }

        view('carros/form', [
            'carro'      => $carro,
            'erros'      => $erros,
            'categorias' => $categorias,
            'situacaoList' => Validador::SITUACAO_VEICULO,
            'edicao'     => !empty($carro['id_veiculo']),
        ]);
    }
}
