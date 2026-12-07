<?php
require_once __DIR__ . '/../models/ClienteModel.php';
require_once __DIR__ . '/../config/Validador.php';

class ClienteController
{
    private const MSG_ERRO = 'Não foi possível concluir a operação. Tente novamente.';

    private ClienteModel $model;

    public function __construct()
    {
        $this->model = new ClienteModel();
    }

    /** GET /clientes  (listagem + formulário de cadastro na mesma tela) */
    public function index(): void
    {
        $busca = trim((string) ($_GET['busca'] ?? ''));
        $this->exibirLista($busca, [], []);
    }

    /** POST /clientes/salvar */
    public function salvar(): void
    {
        [$dados, $erros] = $this->validar(null);

        if (!$erros) {
            try {
                $this->model->inserir($dados);
                flash('sucesso', 'Cliente cadastrado com sucesso.');
                redirecionar('/clientes');
            } catch (PDOException $e) {
                registrarErro($e, 'clientes.salvar');
                $erros['geral'] = codigoErroMysql($e) === 1062
                    ? 'CPF ou CNH já cadastrado.'
                    : self::MSG_ERRO;
            }
        }

        $this->exibirLista('', $dados, $erros);
    }

    /** GET /clientes/editar?id=N */
    public function editar(): void
    {
        $id = Validador::inteiroPositivo($_GET['id'] ?? null);
        if (!$id) {
            flash('erro', 'Cliente inválido.');
            redirecionar('/clientes');
        }

        try {
            $cliente = $this->model->buscarPorId($id);
        } catch (PDOException $e) {
            registrarErro($e, 'clientes.editar');
            flash('erro', self::MSG_ERRO);
            redirecionar('/clientes');
        }

        if (!$cliente) {
            flash('erro', 'Cliente não encontrado.');
            redirecionar('/clientes');
        }

        view('clientes/form', ['cliente' => $cliente, 'erros' => []]);
    }

    /** POST /clientes/atualizar */
    public function atualizar(): void
    {
        $id = Validador::inteiroPositivo($_POST['id_cliente'] ?? null);
        if (!$id) {
            flash('erro', 'Cliente inválido.');
            redirecionar('/clientes');
        }

        [$dados, $erros] = $this->validar($id);
        $dados['id_cliente'] = $id;

        if (!$erros) {
            try {
                $this->model->atualizar($id, $dados);
                flash('sucesso', 'Cliente atualizado com sucesso.');
                redirecionar('/clientes');
            } catch (PDOException $e) {
                registrarErro($e, 'clientes.atualizar');
                $erros['geral'] = codigoErroMysql($e) === 1062 ? 'CPF ou CNH já cadastrado.' : self::MSG_ERRO;
            }
        }

        view('clientes/form', ['cliente' => $dados, 'erros' => $erros]);
    }

    // ---------------------------------------------------------------------

    private function validar(?int $idAtual): array
    {
        $dados = [
            'nome'     => post('nome'),
            'cpf'      => Validador::somenteDigitos(post('cpf')),
            'cnh'      => Validador::somenteDigitos(post('cnh')),
            'telefone' => post('telefone'),
            'email'    => post('email'),
        ];
        $erros = [];

        if ($dados['nome'] === '') {
            $erros['nome'] = 'O nome é obrigatório.';
        } elseif (mb_strlen($dados['nome']) > 100) {
            $erros['nome'] = 'O nome deve ter no máximo 100 caracteres.';
        }

        if (!Validador::cpf($dados['cpf'])) {
            $erros['cpf'] = 'CPF inválido.';
        }

        if (!Validador::cnh($dados['cnh'])) {
            $erros['cnh'] = 'CNH inválida (11 dígitos).';
        }

        // telefone é NOT NULL no banco real: passa a ser obrigatório
        if ($dados['telefone'] === '') {
            $erros['telefone'] = 'O telefone é obrigatório.';
        } elseif (!preg_match('/^[\d\s()+\-]{8,20}$/', $dados['telefone'])) {
            $erros['telefone'] = 'Telefone inválido.';
        }

        if ($dados['email'] === '') {
            $erros['email'] = 'O e-mail é obrigatório.';
        } elseif (!Validador::email($dados['email'])) {
            $erros['email'] = 'E-mail inválido.';
        }

        try {
            if (!isset($erros['cpf']) && $this->model->documentoEmUso('cpf', $dados['cpf'], $idAtual)) {
                $erros['cpf'] = 'Este CPF já está cadastrado.';
            }
            if (!isset($erros['cnh']) && $this->model->documentoEmUso('cnh', $dados['cnh'], $idAtual)) {
                $erros['cnh'] = 'Esta CNH já está cadastrada.';
            }
        } catch (PDOException $e) {
            registrarErro($e, 'clientes.validar');
            $erros['geral'] = self::MSG_ERRO;
        }

        return [$dados, $erros];
    }

    private function exibirLista(string $busca, array $dados, array $erros): void
    {
        try {
            $clientes = $this->model->listar($busca);
        } catch (PDOException $e) {
            registrarErro($e, 'clientes.index');
            flash('erro', self::MSG_ERRO);
            $clientes = [];
        }
        view('clientes/index', [
            'clientes' => $clientes,
            'busca'    => $busca,
            'dados'    => $dados,
            'erros'    => $erros,
        ]);
    }
}
