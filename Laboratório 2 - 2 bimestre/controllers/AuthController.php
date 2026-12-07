<?php
require_once __DIR__ . '/../models/UsuarioModel.php';
require_once __DIR__ . '/../config/Validador.php';

class AuthController
{
    private const MSG_LOGIN_INVALIDO = 'E-mail ou senha inválidos.';
    private const MSG_ERRO_GENERICO  = 'Não foi possível concluir a operação. Tente novamente.';

    public function formLogin(): void
    {
        if (usuarioLogado()) {
            redirecionar('/carros');
        }
        view('login', ['erro' => '', 'email' => '']);
    }

    public function login(): void
    {
        $email = post('email');
        $senha = $_POST['senha'] ?? '';
        $erro  = '';

        if ($email === '' || !is_string($senha) || $senha === '' || !Validador::email($email)) {
            // Mesma mensagem para qualquer falha: não revela o que estava errado.
            $erro = self::MSG_LOGIN_INVALIDO;
        } else {
            try {
                $model   = new UsuarioModel();
                $usuario = $model->buscarPorEmail($email);

                // Hash "falso" para gastar o mesmo tempo quando o e-mail não existe
                // (evita descobrir e-mails cadastrados pelo tempo de resposta).
                $hash = $usuario['senha_hash'] ?? password_hash(random_bytes(16), PASSWORD_DEFAULT);

                if ($usuario && password_verify($senha, $hash)) {
                    // Atualiza o hash se o PHP passar a usar algoritmo/custo melhor.
                    if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
                        $model->atualizarHash((int) $usuario['id'], password_hash($senha, PASSWORD_DEFAULT));
                    }

                    session_regenerate_id(true); // evita fixação de sessão
                    $_SESSION['usuario_id']   = (int) $usuario['id'];
                    $_SESSION['usuario_nome'] = $usuario['nome'];
                    $_SESSION['perfil']       = $usuario['perfil'];
                    $_SESSION['ultimo_acesso'] = time();

                    flash('sucesso', 'Bem-vindo(a), ' . $usuario['nome'] . '!');
                    redirecionar('/carros');
                }

                $erro = self::MSG_LOGIN_INVALIDO;
            } catch (PDOException $e) {
                registrarErro($e, 'login');
                $erro = self::MSG_ERRO_GENERICO;
            }
        }

        view('login', ['erro' => $erro, 'email' => $email]);
    }

    public function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();

        redirecionar('/login');
    }

    // ---------------------------------------------------------------------
    // Cadastro de usuários do sistema (somente perfil admin)
    // ---------------------------------------------------------------------
    public function usuarios(): void
    {
        try {
            $usuarios = (new UsuarioModel())->listar();
        } catch (PDOException $e) {
            registrarErro($e, 'usuarios.listar');
            flash('erro', self::MSG_ERRO_GENERICO);
            $usuarios = [];
        }
        view('usuarios/index', ['usuarios' => $usuarios, 'erros' => [], 'dados' => []]);
    }

    public function cadastrarUsuario(): void
    {
        $dados = [
            'nome'   => post('nome'),
            'email'  => post('email'),
            'perfil' => post('perfil'),
        ];
        $senha  = $_POST['senha'] ?? '';
        $senha2 = $_POST['senha_confirmacao'] ?? '';
        $erros  = [];

        if ($dados['nome'] === '' || mb_strlen($dados['nome']) > 100) {
            $erros['nome'] = 'Informe o nome (até 100 caracteres).';
        }
        if (!Validador::email($dados['email'])) {
            $erros['email'] = 'Informe um e-mail válido.';
        }
        if (!in_array($dados['perfil'], ['admin', 'atendente'], true)) {
            $erros['perfil'] = 'Perfil inválido.';
        }
        if (!is_string($senha) || mb_strlen($senha) < 8) {
            $erros['senha'] = 'A senha deve ter pelo menos 8 caracteres.';
        } elseif ($senha !== $senha2) {
            $erros['senha'] = 'A confirmação de senha não confere.';
        }

        try {
            $model = new UsuarioModel();
            if (!$erros && $model->emailExiste($dados['email'])) {
                $erros['email'] = 'Este e-mail já está cadastrado.';
            }
            if (!$erros) {
                $model->criar($dados['nome'], $dados['email'], $senha, $dados['perfil']);
                flash('sucesso', 'Usuário cadastrado com sucesso.');
                redirecionar('/usuarios');
            }
            $usuarios = $model->listar();
        } catch (PDOException $e) {
            registrarErro($e, 'usuarios.cadastrar');
            flash('erro', self::MSG_ERRO_GENERICO);
            $usuarios = [];
        }

        view('usuarios/index', ['usuarios' => $usuarios, 'erros' => $erros, 'dados' => $dados]);
    }
}
