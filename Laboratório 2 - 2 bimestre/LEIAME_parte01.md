# Laboratório – Locadora v2

**Dupla:** Amanda de Jesus Ferreira e Rafael Tominaga
**Stack:** PHP 8 + MySQL/MariaDB (PDO), sem frameworks
**Banco:** `bd_locadora`

---

## Como rodar

1. No HeidiSQL/phpMyAdmin ou no terminal, **como root**, execute `sql/01_complemento_lab.sql`
   (corrige o nome da tabela de veículos, cria `deleted_at`, a tabela `usuarios`, o admin inicial e os usuários do SGBD).
   O script pode ser executado mais de uma vez sem erro. Se o login acusar `Access denied` (erro 1045),
   execute também `sql/04_corrigir_acesso.sql`.
2. Servidor:
   - **Laragon (usado pela dupla):** pasta em `D:\laragon\www\bd_locadora`, acesse
     `http://localhost/bd_locadora/public/`.
   - **XAMPP:** coloque a pasta em `C:\xampp\htdocs\bd_locadora` e acesse
     `http://localhost/bd_locadora/public/` (o `mod_rewrite` precisa estar ativo).
   - **Servidor embutido do PHP:** na raiz do projeto, rode
     `php -S localhost:8000 -t public public/index.php` e acesse `http://localhost:8000`.
3. Login inicial: **admin@locadora.com** / **Admin@123** (troque depois).

## Estrutura (MVC)

```
bd_locadora/
├── config/
│   ├── config.php        # ÚNICO lugar com credenciais (usuário app_locadora)
│   ├── database.php      # getConnection() + registrarErro() (log)
│   ├── helpers.php       # e() = htmlspecialchars, url(), flash, CSRF
│   └── Validador.php     # validações de servidor (placa, ano, CPF, e-mail, datas)
├── controllers/          # AuthController, CarroController, ClienteController, LocacaoController
├── models/               # UsuarioModel, CarroModel, ClienteModel, LocacaoModel
├── views/                # login, carros/, clientes/, locacoes/, usuarios/, partials/
├── logs/erros.log        # erros técnicos (nunca exibidos na tela)
├── public/index.php      # FRONT CONTROLLER: rotas + exigirLogin()
└── sql/                  # scripts do laboratório
```

---

## Resumo das etapas

### Etapa 0 – Preparação
Projeto do Bimestre I aberto no Laragon (Apache + MySQL 8.4), conexão com o MySQL confirmada e listagem de veículos funcionando no navegador.

**Inconsistência encontrada e corrigida no esquema do Bimestre I:** ao conferir as tabelas pelo
`information_schema`, percebemos que a tabela de veículos tinha sido criada com o nome **`usuario`**
(colunas `id_veiculo, modelo, placa, ano, status, id_categoria`), e não existia nenhuma tabela `veiculo`.
Isso gerava o erro `1146 – Table 'bd_locadora.veiculo' doesn't exist` e ainda confundia com a tabela
`usuarios` (login do sistema). Corrigimos com:
```sql
RENAME TABLE usuario TO veiculo;
```
O `RENAME TABLE` mantém todos os dados, e as chaves estrangeiras de `locacao` e `manutencao` passam a
apontar automaticamente para `veiculo`. Nos scripts, a renomeação é condicional (só acontece se `veiculo`
não existir e `usuario` tiver a coluna `id_veiculo`), então eles podem ser executados de novo sem problema.

Consulta usada para conferir o esquema real:
```sql
SELECT TABLE_NAME, GROUP_CONCAT(COLUMN_NAME ORDER BY ORDINAL_POSITION) AS colunas
  FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA = 'bd_locadora'
 GROUP BY TABLE_NAME;
```

### Etapa 1 – Estrutura de arquivos (MVC)
- Projeto reorganizado em `config/`, `controllers/`, `models/`, `views/`, `logs/` e `public/`.
- `public/index.php` é a **única porta de entrada**: recebe todas as requisições (via `.htaccess`) e chama o controller certo a partir de uma tabela de rotas.
- Conexão PDO centralizada em `config/database.php`; credenciais **só** em `config/config.php`.
- Pastas internas têm `.htaccess` com `Require all denied`, então só `public/` fica acessível pelo navegador.
- CRUD de Carros (tabela `veiculo`) com `CarroModel` (SQL), `CarroController` (regras/validação) e views `carros/index.php` e `carros/form.php`. **Nenhuma SQL nas views.**

### Etapa 2 – Frontend + Backend
- **Clientes:** formulário HTML enviando por POST para o `ClienteController`, listagem dinâmica com busca, edição com formulário **já preenchido**.
- **Locações:** cadastro (cliente, veículo disponível, filial, datas) e registro de devolução. O valor total é **calculado no servidor** (diárias × valor da categoria) e o veículo muda de status na mesma transação.
- Mensagem de sucesso ou erro após cada ação (mensagens *flash* na sessão).

### Etapa 3 – Backup e recuperação
**Parte A – Soft delete**
```sql
ALTER TABLE veiculo ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL;
```
- "Excluir" executa `UPDATE veiculo SET deleted_at = NOW() WHERE id_veiculo = ?`.
- Todas as listagens filtram `WHERE deleted_at IS NULL`.
- Tela **Lixeira** lista os excluídos e permite **restaurar** (`deleted_at = NULL`).

**Parte B – Backup e restauração** (testado)

Comandos no formato que funciona tanto no `cmd` quanto no PowerShell (terminal do Laragon):
```bash
D:
cd D:\laragon\www\bd_locadora

# 1) cria a tabela de teste
mysql -u root bd_locadora -e "source sql/02_teste_backup_restore.sql"

# 2) backup  (--result-file evita que o PowerShell grave o arquivo em UTF-16)
mysqldump -u root --routines --triggers --single-transaction --result-file=backup_locadora.sql bd_locadora

# 3) apaga a tabela de teste
mysql -u root bd_locadora -e "DROP TABLE teste_restore;"

# 4) restaura
mysql -u root bd_locadora -e "source backup_locadora.sql"

# 5) confere: os 2 registros voltaram
mysql -u root bd_locadora -e "SELECT * FROM teste_restore;"
```
Forma equivalente no `cmd` com redirecionamento: `mysqldump -u root bd_locadora > backup_locadora.sql`
e `mysql -u root bd_locadora < backup_locadora.sql`.

No Laragon, `mysql` e `mysqldump` já estão no PATH do botão **Terminal**. No XAMPP ficam em `C:\xampp\mysql\bin\`.

> Observação: o backup **não** funciona com `app_locadora`. O `mysqldump` precisa de `LOCK TABLES`, que esse usuário não tem
> (`ERROR 1044 ... when using LOCK TABLES`). Por isso o backup é feito com `root` ou `admin_locadora`.

### Etapa 4 – Segurança
- **100% das consultas com prepared statements** (`prepare` + `execute` com parâmetros nomeados).
  Onde o nome de coluna/tabela varia, usamos **lista branca** (nomes não podem ser parâmetros).
- `PDO::ATTR_EMULATE_PREPARES => false`: o MySQL recebe a consulta e os dados separados.
- **Toda saída HTML escapada** com `htmlspecialchars($valor, ENT_QUOTES, 'UTF-8')` (função `e()` em `config/helpers.php`).
- Teste de XSS: cadastrar um carro com modelo `<script>alert(1)</script>` → a tela mostra o texto literal
  (`&lt;script&gt;...`), o script **não executa**.
- Extras: token **CSRF** em todos os formulários POST, cookie de sessão `HttpOnly` + `SameSite=Lax`,
  cabeçalhos `X-Frame-Options` e `X-Content-Type-Options`.

### Etapa 5 – Privilégios no banco
- `config/config.php` usa **`app_locadora`**, não root.
- Na Lixeira, o admin tem o botão **"Excluir definitivamente"**, que tenta um `DELETE` físico.
  O MySQL **nega** (erro 1142), a tela mostra *"Operação negada pelo banco de dados..."* e o detalhe vai para o log:
  ```
  [2026-11-08T19:40:22+00:00] carros.excluirDefinitivo | PDOException: SQLSTATE[42000]: ... 1142 DELETE command denied to user 'app_locadora'@'localhost' for table `bd_locadora`.`veiculo`
  ```
- Matriz de privilégios completa mais abaixo.

### Etapa 6 – Autenticação, validação e erros
- Tabela `usuarios` com `senha_hash`. Senhas gravadas **somente** com `password_hash()` e conferidas com `password_verify()`
  (admin pode cadastrar novos usuários em **Usuários**).
- Login: `session_regenerate_id(true)` após autenticar; `$_SESSION['usuario_id']` e `$_SESSION['perfil']`.
- Mensagem **sempre igual** para e-mail inexistente e senha errada: *"E-mail ou senha inválidos."*
- `exigirLogin()` no front controller: acessar `/carros` sem login redireciona para `/login`. Rotas de admin usam `exigirAdmin()`.
  Sessão expira após 30 min sem uso.
- **Validação no servidor** (os formulários usam `novalidate` justamente para provar isso):
  - campos obrigatórios;
  - placa `ABC1234` ou `ABC1D23` (aceita minúsculas/hífen e normaliza);
  - ano entre 1950 e o ano seguinte ao atual;
  - e-mail com `filter_var($email, FILTER_VALIDATE_EMAIL)`;
  - CPF com dígitos verificadores; CNH com 11 dígitos; placa/CPF/CNH sem duplicidade
    (CPF e CNH são gravados só com dígitos; a listagem formata o CPF na tela);
  - **data de devolução posterior à data de retirada**; devolução real não anterior à retirada.
- **Erros:** todo acesso ao banco está em `try/catch (PDOException)`. O usuário vê
  *"Não foi possível concluir a operação. Tente novamente."* e o detalhe vai para `logs/erros.log` com data/hora.
  Exemplo real (senha do banco errada de propósito):
  ```
  [2026-11-08T19:40:31+00:00] login | PDOException: SQLSTATE[HY000] [1045] Access denied for user 'app_locadora'@'localhost' (using password: YES) em database.php:14
  ```

---

## Teste de SQL Injection – `' OR '1'='1`

Entrada digitada na busca de carros: **`' OR '1'='1`**

### ❌ Consulta concatenada (vulnerável)
```php
$sql = "SELECT * FROM veiculo WHERE modelo LIKE '%" . $busca . "%' AND deleted_at IS NULL";
$pdo->query($sql);
```
SQL que chega ao MySQL:
```sql
SELECT * FROM veiculo WHERE modelo LIKE '%' OR '1'='1%' AND deleted_at IS NULL
```
A aspa digitada **fecha a string** e o `OR` vira parte do comando. Como `AND` tem precedência sobre `OR`,
a condição vira `modelo LIKE '%'` **OU** (`'1'='1%'` E não excluído) → **retorna todos os carros, inclusive os excluídos**.
No nosso teste: **3 de 3 registros** da tabela retornados — o filtro `deleted_at IS NULL` deixa de valer, então carros na lixeira também apareceriam.
Com uma igualdade simples (`WHERE modelo = '' OR '1'='1'`), também retornou **todas as linhas**.
Num login, isso permitiria entrar sem senha.

### ✅ Prepared statement (nosso código)
```php
$stmt = $pdo->prepare('SELECT ... FROM veiculo v ... WHERE v.deleted_at IS NULL AND (v.modelo LIKE :busca OR v.placa LIKE :busca2)');
$stmt->execute([':busca' => '%' . $busca . '%', ':busca2' => '%' . $busca . '%']);
```
O valor vai separado do comando; o MySQL procura literalmente um modelo que contenha o texto `' OR '1'='1`.
Resultado: **0 registros** e a tela mostra *"Nenhum carro encontrado."* A injeção **não tem efeito**.

| Versão | O que o MySQL executa | Resultado |
|---|---|---|
| Concatenada | `... LIKE '%' OR '1'='1%' ...` | 3/3 linhas (ignora até o filtro de excluídos) |
| Prepared statement | `... LIKE ?` com o valor `%' OR '1'='1%` | 0 linhas |

---

## Privilégios do SGBD

> **Usuário do SGBD** (quem conecta no MySQL: `app_locadora`, `admin_locadora`) ≠
> **usuário do sistema** (linha na tabela `usuarios`, quem faz login na tela).

### Comandos usados
```sql
CREATE USER 'app_locadora'@'localhost' IDENTIFIED BY 'senha_app_123';
GRANT SELECT, INSERT, UPDATE ON bd_locadora.* TO 'app_locadora'@'localhost';

CREATE USER 'admin_locadora'@'localhost' IDENTIFIED BY 'senha_admin_123';
GRANT ALL PRIVILEGES ON bd_locadora.* TO 'admin_locadora'@'localhost';

FLUSH PRIVILEGES;
```

### Matriz (testada com `sql/03_teste_privilegios.sql`)

| Comando | `app_locadora` | `admin_locadora` |
|---|:---:|:---:|
| `SELECT` | ✅ | ✅ |
| `INSERT` | ✅ | ✅ |
| `UPDATE` (inclui o soft delete) | ✅ | ✅ |
| `DELETE` | ❌ ERROR 1142 | ✅ |
| `DROP TABLE` | ❌ ERROR 1142 | ✅ |
| `TRUNCATE` | ❌ ERROR 1142 | ✅ |
| `ALTER TABLE` | ❌ ERROR 1142 | ✅ |
| `CREATE TABLE` | ❌ ERROR 1142 | ✅ |
| `GRANT` | ❌ ERROR 1044 | ❌ (não recebeu `WITH GRANT OPTION`) |
| `mysqldump` (precisa `LOCK TABLES`) | ❌ ERROR 1044 | ✅ |

Por que isso protege: mesmo que um invasor achasse uma falha na aplicação, a conexão dela **não consegue apagar ou destruir** dados.
O soft delete é o que permite "excluir" usando só `UPDATE`.

---

## Arquivos da entrega
- Código completo do sistema (esta pasta).
- `backup_locadora.sql` – gerado com o `mysqldump` da Etapa 3.
- `sql/01_complemento_lab.sql`, `sql/02_teste_backup_restore.sql`, `sql/03_teste_privilegios.sql`,
  `sql/04_corrigir_acesso.sql` (renomeação da tabela + ajuste dos usuários do SGBD).
- Este `LEIAME.md`.
