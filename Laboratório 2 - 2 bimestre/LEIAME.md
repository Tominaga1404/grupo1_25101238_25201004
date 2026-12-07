# Laboratório – Locadora v2 (Parte 02)

**Dupla:** Amanda de Jesus Ferreira e Rafael Tominaga
**Stack:** PHP 8 + MySQL 8.0.46 (PDO), Laragon
**Banco de trabalho:** `locadora_lab` (cópia do `bd_locadora`; o original não é alterado)

> A Parte 01 (MVC, soft delete, privilégios, login) está documentada em [`LEIAME_parte01.md`](LEIAME_parte01.md).
> As respostas das perguntas estão em [`respostas.md`](respostas.md).

---

## Adaptações ao nosso esquema (lacunas do modelo)

O roteiro supõe `locacoes(..., status)`, `clientes(..., cidade)` e `carros(..., cor)`. No nosso esquema:

| Roteiro | Nosso esquema | Decisão |
|---|---|---|
| `carros`, `clientes`, `locacoes` | `veiculo`, `cliente`, `locacao` | nomes adaptados em todos os scripts |
| `carros.cor` → `cor_externa` | **não existe** | usamos outra coluna de texto: **`veiculo.status` → `veiculo.situacao`** |
| `clientes.cidade` | **lacuna** | a cidade vem da **filial** de retirada (`filial.cidade`), que o roteiro aceita no painel 4 |
| `locacoes.status` | **lacuna** | *aberta* / *concluída* é **derivado** de `data_real_devolucao` (NULL = aberta). *Cancelada* não tem como ser representada |
| `locacoes.valor` | `locacao.valor_total` | — |
| `locacoes.data_devolucao` | `data_prevista_devolucao` e `data_real_devolucao` | — |

### Correções de bugs herdados da Parte 01
Ao comparar o código com o esquema real (`SHOW CREATE TABLE`), encontramos duas colunas `NOT NULL` que o código não preenchia:
- **`locacao.id_filial_devolucao`**: cadastrar uma locação falhava com `1364 Field 'id_filial_devolucao' doesn't have a default value`. Agora, ao criar a locação, ela recebe a filial de retirada (devolução prevista no mesmo local), e é atualizada quando a devolução é registrada.
- **`cliente.telefone`**: cadastrar um cliente sem telefone falhava com `1048 Column 'telefone' cannot be null`. O telefone passou a ser obrigatório no formulário e na validação do servidor.

---

## Etapa 0 – Preparação

**1 e 2) Criar a cópia e dar os privilégios: como root, no HeidiSQL.** O root só é necessário aqui
(criar banco e conceder privilégios). Abrir `scripts/etapa0_privilegios.sql` no HeidiSQL e executar (F9).

**Backup, restauração e carga: no Cmder do Laragon, com o `admin_locadora`** (que tem todos os
privilégios no `bd_locadora` e, depois do passo anterior, no `locadora_lab`):

```bash
# 1) Cópia do banco (nunca trabalhamos no bd_locadora original)
mysqldump -u admin_locadora -psenha_admin_123 --single-transaction --no-tablespaces --result-file=locadora_backup_parte02.sql bd_locadora
mysql -u admin_locadora -psenha_admin_123 locadora_lab -e "source locadora_backup_parte02.sql"

# 5) Carga de volume (uma única vez)
mysql -u admin_locadora -psenha_admin_123 locadora_lab -e "source scripts/gerar_carga.sql"
```
O `--no-tablespaces` é necessário no MySQL 8 quando o `mysqldump` não roda como root (sem ele, o
dump pede o privilégio global `PROCESS`).

**3) Configuração:** `config/config.php` aponta `DB_NAME` para `locadora_lab` e define `MIG_USER`/`MIG_PASS` (`admin_locadora`), usados **só** pelos scripts de linha de comando. A aplicação web continua com `app_locadora`.

**4) Pastas novas** (fora de `public/`, bloqueadas no navegador por `.htaccess`): `migrations/` e `scripts/`.

**5) Carga de volume** (`scripts/gerar_carga.sql`, gerado com IA a partir do `SHOW CREATE TABLE` e revisado pela dupla):
- 3 filiais novas → **5 cidades** (São Paulo, Campinas, Rio de Janeiro, Belo Horizonte, Curitiba);
- **10.000 clientes** `Cliente teste <n>`, CPF único de 11 dígitos (`LPAD(n, 11, '0')`, ex.: `00000004242`);
- **200.000 locações** só com clientes, veículos e filiais existentes (ids sorteados de listas numeradas, então nenhuma FK é violada);
- retirada entre 2023-01-01 e 2025-12-30, devolução prevista 1 a 7 dias depois, valor entre 100 e 499;
- ~25% abertas e ~75% concluídas (cancelada é lacuna do modelo);
- inserção em lote com **CTE recursiva**: roda em ~3 segundos.

O script não tem `DROP` de tabela nem `DELETE`. Se rodar de novo por engano, o `INSERT` de clientes falha no CPF repetido e o script **para antes de duplicar as locações**.

Conferência (resultado no nosso banco):
```
clientes  locacoes  cidades  primeira             ultima
10001     200000    5        2023-01-01 08:06:00  2025-12-30 17:59:00

status_derivado  qtd     pct
concluida        150086  75.0
aberta           49914   25.0
```
Versão do MySQL: **8.0.46** (≥ 8.0.18, então o `EXPLAIN ANALYZE` está disponível).

---

## Etapa 1 – Migrations

### Parte A – O runner (`scripts/migrate.php`)
- Só roda pela linha de comando (`PHP_SAPI !== 'cli'` → recusa o navegador com HTTP 403).
- Lê `config/config.php` e conecta com **`MIG_USER`** (`admin_locadora`).
- Lê os arquivos de `migrations/` (`NNN_descricao.sql`, seções `-- up` e `-- down`, **uma instrução por seção**).
- Controla o que já foi aplicado na tabela `schema_migrations (versao, aplicada_em)`.
- Comandos:

| Comando | O que faz |
|---|---|
| `php scripts/migrate.php up` | aplica todas as pendentes, em ordem |
| `php scripts/migrate.php up 002` | aplica as pendentes **só até a 002** |
| `php scripts/migrate.php down` | desfaz **apenas a última** aplicada |
| `php scripts/migrate.php status` | lista aplicadas `[x]` e pendentes `[ ]` |

> **Por que o alvo (`up 002`)?** Todas as migrations ficam na pasta desde o início. Um `up` simples na
> Parte A aplicaria também a 003, que **apaga a coluna `status` antes do backfill**, e os dados
> seriam perdidos. Com o alvo, cada passo do roteiro aplica só a sua migration.

### Parte B – Expandir e contrair (`veiculo.status` → `veiculo.situacao`)

Sequência executada:
```bash
php scripts/migrate.php up 001            # Parte A: baseline (SELECT 1)
php scripts/migrate.php up 002            # Passo 1: expandir (ADD COLUMN situacao NULL)
php scripts/migrate.php down              #          teste do down (a coluna some)
php scripts/migrate.php up 002            #          up de novo
php scripts/backfill_situacao.php         # Passo 2: backfill em lotes de 1000
#                                           Passo 3 e 3b: troca do código (abaixo) + teste no navegador
php scripts/migrate.php up 003            # Passo 4: contrair (DROP COLUMN status)
php scripts/migrate.php down              # pergunta 4: down logo após a 003 (dados não voltam)
php scripts/migrate.php up                # re-aplica a 003
php scripts/migrate.php status
```

**Passo 2 – Backfill** (`scripts/backfill_situacao.php`, equivale ao `backfill_cor.php` do roteiro):
`UPDATE veiculo SET situacao = status WHERE situacao IS NULL AND status IS NOT NULL LIMIT 1000` em
laço, com pausa de 0,2 s entre lotes. Não filtra `deleted_at`: os carros na lixeira também migram.
```
Lote: 5 linhas
Lote: 0 linhas
Total migrado: 5 | Pendentes: 0 | Excluídos (soft delete) migrados: 1
```
Checkpoint `SELECT COUNT(*) FROM veiculo WHERE situacao IS NULL AND status IS NOT NULL;` → **0**.

**Passo 3 – Trocar o código** (`CarroModel`, `LocacaoModel`, `CarroController`, views de carros):
1. `INSERT` e `UPDATE` gravam nas **duas** colunas (`status` e `situacao`);
2. `SELECT`, listagens, formulário e filtro "veículo disponível" leem **só `situacao`**.

CRUD testado pelo navegador: listar, criar, editar, atualizar, excluir, restaurar, além de locação e devolução (que mudam a situação do carro): **14/14 OK**.

**Passo 3b – Parar de gravar na coluna antiga** (etapa que o roteiro não explicita, mas é necessária).
Testamos aplicar a 003 com o código do Passo 3 ainda gravando em `status`. Resultado: o cadastro de carros e de locações **quebrou**:
```
carros.salvar | PDOException: SQLSTATE[42S22]: Column not found: 1054 Unknown column 'status' in 'field list'
```
Por isso, **antes** de contrair, o código passa a gravar **só em `situacao`** (versão final entregue).
Com a coluna `status` ainda existente, o `INSERT` sem ela usa o `DEFAULT 'Disponível'`, então nada quebra.
CRUD testado de novo: **14/14 OK**.

**Passo 4 – Contrair** (`003_drop_status.sql`): aplicado só depois do Passo 3b funcionar.
CRUD testado **depois** do contrair: **14/14 OK**.

Estrutura final de `veiculo`:
```
id_veiculo, modelo, placa, ano, id_categoria, deleted_at, situacao
```

### `schema_migrations` ao fim da Etapa 1
```
mysql> SELECT * FROM schema_migrations;
+------------------+---------------------+
| versao           | aplicada_em         |
+------------------+---------------------+
| 001_baseline     | 2026-11-25 11:23:35 |
| 002_add_situacao | 2026-11-25 11:23:51 |
| 003_drop_status  | 2026-11-25 11:27:46 |
+------------------+---------------------+
```
(A 003 tem horário posterior porque foi desfeita com `down` para responder à pergunta 4 e aplicada de novo.)

### Checklist da Etapa 1
- [x] `schema_migrations` lista 001, 002 e 003.
- [x] `migrate.php` só roda pela linha de comando; a aplicação continua usando `app_locadora`.
- [x] Nenhum carro, inclusive os excluídos, ficou sem `situacao`.
- [x] O CRUD de carros funcionou antes e depois do contrair.
- [x] Nenhuma migration foi editada depois de aplicada.

---

## Etapa 2 – Otimização de consultas

Nomes adaptados: `locacoes` → `locacao`, `clientes` → `cliente`, `cliente_id` → `id_cliente`.
Todas as consultas estão em `scripts/etapa2_explain.sql`, rodado **antes** e **depois** dos índices
(o script começa com `ANALYZE TABLE` para as estimativas de `rows` ficarem atualizadas).

### Parte A – Diagnóstico
Índices que já existiam (`SHOW INDEX`):
- `locacao`: `PRIMARY (id_locacao)` e os índices criados automaticamente pelas **chaves estrangeiras**:
  `fk_locacao_cliente (id_cliente)`, `fk_locacao_veiculo (id_veiculo)`, `fk_locacao_filial_retirada`, `fk_locacao_filial_devolucao`.
  **Não** havia índice em `data_retirada`.
- `cliente`: `PRIMARY (id_cliente)` e os `UNIQUE` **`cpf`** e `cnh` (da Parte 01). Não havia índice em `nome`.

### Parte B – Índices por migration
| Migration | up | down |
|---|---|---|
| `004_idx_locacao_data.sql` | `CREATE INDEX idx_loc_data ON locacao (data_retirada)` | `DROP INDEX idx_loc_data ON locacao` |
| `005_idx_cliente_nome.sql` | `CREATE INDEX idx_cli_nome ON cliente (nome)` | `DROP INDEX idx_cli_nome ON cliente` |
| `006_idx_locacao_cliente_data.sql` | `CREATE INDEX idx_loc_cliente_data ON locacao (id_cliente, data_retirada)` | `DROP INDEX idx_loc_cliente_data ON locacao` |

A **`007_idx_clientes_cpf` não foi necessária**: `cliente.cpf` já tem índice (`UNIQUE`) desde a Parte 01.
Por isso o modelo estrela começa na **007**, como o roteiro prevê.

### Registro

| Consulta | `type` antes | `key` antes | `rows` antes | `type` depois | `key` depois | `rows` depois |
|---|---|---|---|---|---|---|
| Q1 faixa de datas | `ALL` | `NULL` | 190.464 | **`range`** | **`idx_loc_data`** | **5.536** |
| Q2 `DATE_FORMAT(...)` | `ALL` | `NULL` | 190.464 | `ALL` | `NULL` | 199.756 |
| Q3 `nome LIKE '%123'` | `ALL` | `NULL` | 10.051 | `ALL` | `NULL` | 9.797 |
| Q4 cliente + data | `ref` | `fk_locacao_cliente` | 23 | **`range`** | **`idx_loc_cliente_data`** | **11** |

> `type` e `key` se repetem a cada execução. Os `rows` são **estimativas** do otimizador e variam um
> pouco com a carga (os dados são sorteados), mas a ordem de grandeza não muda.

**Tempo real da Q1** (`EXPLAIN ANALYZE`): antes **204 ms** (*Table scan*, 200.000 linhas lidas) | depois **27,5 ms** (*Index range scan on locacao using idx_loc_data*, 5.536 linhas).

### Parte C – Índices que o MySQL ignora (reescritas confirmadas no EXPLAIN)
| Consulta | Plano | |
|---|---|---|
| Q2 `DATE_FORMAT(data_retirada,'%Y-%m') = '2025-06'` | `ALL`, `key = NULL`, ~200 mil linhas, **172 ms** | função na coluna: o índice é ignorado |
| → reescrita como faixa (= Q1) | `range`, `idx_loc_data`, 5.536 linhas, **27,5 ms** | |
| Q3 `nome LIKE '%123'` | `ALL`, `key = NULL`, 9.797 linhas | `%` no início: o índice é ignorado |
| → `nome LIKE 'Cliente teste 123%'` | `range`, `idx_cli_nome`, **11 linhas** | prefixo usa o índice |
| Q5 `cpf = 4242` | `ALL`, `key = NULL` (o `cpf` aparece só em `possible_keys`), 9.797 linhas | conversão implícita de texto para número |
| → `cpf = '00000004242'` | **`const`**, `cpf`, **1 linha** | |

Respostas das perguntas da Etapa 2: ver [`respostas.md`](respostas.md).

> Os números desta etapa e da Etapa 3 são do nosso banco `locadora_lab` (MySQL 8.0.46). Três testes que
> alteram ou apagam dados foram feitos numa **cópia de teste** do banco, com a mesma versão do MySQL, para não
> mexer no `locadora_lab`: o custo do índice no INSERT, a locação fora da `dim_tempo` no ETL e o `NOT NULL` da Etapa 1.

### Checklist da Etapa 2
- [x] Existe uma migration para cada índice criado, com `down` que o remove.
- [x] A tabela de registro está preenchida, com `type`, `key` e `rows` antes e depois.
- [x] Pelo menos um caso de índice ignorado foi reescrito e confirmado no `EXPLAIN` (Q2, Q3 e Q5).

---

## Etapa 3 – Modelo dimensional e painéis

### Parte A – Modelo estrela

**Grão:** *uma linha da fato representa **uma locação**, identificada pelo `id_locacao` do sistema, na data de retirada.*

```
                    dim_tempo
                   (sk_tempo AAAAMMDD, data, ano, mes,
                    nome_mes, ano_mes, dia_semana)
                          |
 dim_carro ---------- fato_locacao ---------- dim_cliente
 (sk_carro, id_origem,  (id_locacao PK,        (sk_cliente, id_origem,
  placa, modelo,         sk_tempo, sk_carro,     nome)
  categoria, ativo)      sk_cliente, sk_filial,
                         status, dias, valor)
                          |
                    dim_filial
                   (sk_filial, id_origem, nome_filial, cidade, estado)
```

**Medidas:**
| Medida | Tipo | Por quê |
|---|---|---|
| `valor` (valor da locação) | **aditiva** | pode ser somada em qualquer dimensão (por mês, carro, cidade...) |
| contagem de locações (`COUNT(*)`, 1 por linha) | **aditiva** | cada linha vale 1 em qualquer recorte |
| `dias` (duração da locação) | **aditiva** | a soma de dias alugados faz sentido em qualquer recorte (ex.: dias de uso por carro) |
| ticket médio (`AVG(valor)`), média de dias | **não aditiva** | média não se soma: precisa ser recalculada a partir de soma ÷ contagem |
| participação % (painel 4) | **não aditiva** | percentual depende do total do recorte |

Não há medida **semiaditiva** neste fato (seria o caso de um saldo ou estoque, como "carros alugados no fim do dia",
que se soma entre carros mas não ao longo do tempo).

**Dimensões e atributos:**
- `dim_tempo`: `data`, `ano`, `mes`, `nome_mes`, `ano_mes`, `dia_semana` (hierarquia ano → mês → dia).
- `dim_carro`: `placa`, `modelo`, `categoria` (atributo a mais, vindo de `categoria`), `ativo`.
- `dim_cliente`: `nome` (sem `cidade`: lacuna do nosso modelo).
- `dim_filial` (**dimensão a mais**, adaptação ao nosso esquema): `nome_filial`, `cidade`, `estado` (hierarquia estado → cidade → filial).

**Decisões de modelagem:**
| Questão | Decisão |
|---|---|
| Locações **canceladas** entram no faturamento? | **Não.** Cancelada não gera receita. No nosso esquema não existe cancelamento (lacuna), mas as consultas já filtram `status <> 'cancelada'` para quando existir. |
| Locação **aberta** entra no faturamento? | **Não** no faturamento (receita **realizada** = só `concluida`); o valor dela é "a receber". Ela **conta** como locação nos painéis de volume (1, 2 e 4). |
| Carros **excluídos** (soft delete) continuam na dimensão? | **Sim**, com `ativo = 0`. Eles têm locações no histórico; se saíssem da dimensão, essas locações sumiriam do fato (o `JOIN` do ETL as descartaria) e os totais ficariam errados. |
| Locação **aberta**, sem devolução, tem quantos dias? | Os **dias contratados**: da retirada até a **devolução prevista** (mínimo 1). Concluída: da retirada até a devolução **real** (mínimo 1). |
| `status` | O nosso esquema não tem: o ETL **deriva** `aberta` (sem `data_real_devolucao`) ou `concluida`. |
| Cidade | O cliente não tem cidade (lacuna): usamos a cidade da **filial de retirada**, que o roteiro aceita no painel 4. |

**Uma única fato atende aos cinco painéis?** Sim: os cinco medem o mesmo processo (locação) no mesmo grão.
Justificativa completa em [`respostas.md`](respostas.md).

### Parte B – Esquema dimensional por migrations
| Migration | up | down |
|---|---|---|
| `007_dim_tempo.sql` | `CREATE TABLE dim_tempo (...)` | `DROP TABLE dim_tempo` |
| `008_dim_carro.sql` | `CREATE TABLE dim_carro (...)` | `DROP TABLE dim_carro` |
| `009_dim_cliente.sql` | `CREATE TABLE dim_cliente (...)` | `DROP TABLE dim_cliente` |
| `010_dim_filial.sql` | `CREATE TABLE dim_filial (...)` | `DROP TABLE dim_filial` |
| `011_fato_locacao.sql` | `CREATE TABLE fato_locacao (...)` com `FOREIGN KEY` para cada dimensão | `DROP TABLE fato_locacao` |

Numeração: começa na 007 porque a `007_idx_clientes_cpf` não foi necessária. Fizemos uma migration a mais
(`010_dim_filial`), porque é na filial que está a cidade.

### Parte C – ETL (`scripts/etl_dw.sql`)
**Dimensões antes do fato.** As dimensões são "upsert" pela chave natural (`id_origem`) e o fato é recarregado
inteiro. Duas melhorias em relação ao modelo do roteiro:
1. `ON DUPLICATE KEY UPDATE` com **alias da linha nova** (`AS src`), em vez de `VALUES()`, que está obsoleto no MySQL 8.0.20+.
2. O `DELETE` + `INSERT` do fato ficam **dentro de uma transação**. Testamos uma locação fora da `dim_tempo`
   (ano 2030): o `INSERT` falha na FK e, **sem** a transação, o fato fica **vazio**; **com** ela, o fato antigo é preservado.

Conferência (o total do fato bate com `locacao`):
```
locacoes_oltp  linhas_fato  dias_dim_tempo  carros  clientes  filiais
200000         200000       2922            5       10001     5
```
Rodando o ETL **duas vezes**, o resultado é o mesmo (sem duplicar nada).

### Parte D – Consultas e fichas dos painéis (`scripts/paineis.sql`)

#### Painel 1 – Modelos de carro mais alugados
```sql
SELECT c.modelo, c.categoria, COUNT(*) AS locacoes
  FROM fato_locacao f
  JOIN dim_carro c ON c.sk_carro = f.sk_carro
 WHERE f.status <> 'cancelada'
 GROUP BY c.modelo, c.categoria
 ORDER BY locacoes DESC
 LIMIT 5;
```
```
PAINEL: Modelos de carro mais alugados
Pergunta de negócio:   Quais modelos são mais procurados (onde investir na frota)?
Indicador (medida):    quantidade de locações (COUNT(*))
Dimensões usadas:      dim_carro
O que vai no GROUP BY: c.modelo, c.categoria
O que vai no WHERE:    f.status <> 'cancelada'
Gráfico sugerido:      barras horizontais ordenadas (ranking)
Operação OLAP:         (x) roll up   (do nível locação para o nível modelo)
```
Resultado: carro de teste da Parte 01 (na lixeira, `ativo = 0`) 40.258 · Chevrolet Onix 40.257 · Fiat Mobi 39.985 · Renault Kwid 39.768 · Jeep Compass 39.732.
*(A carga sorteou os veículos de forma uniforme, por isso os modelos ficaram próximos. O carro de teste aparece
porque carros excluídos continuam no histórico.)*

#### Painel 2 – Locações por mês
```sql
SELECT t.ano_mes,
       COUNT(*) AS locacoes,
       SUM(CASE WHEN f.status = 'concluida' THEN f.valor END) AS faturamento
  FROM fato_locacao f
  JOIN dim_tempo t ON t.sk_tempo = f.sk_tempo
 WHERE f.status <> 'cancelada'
 GROUP BY t.ano_mes
 ORDER BY t.ano_mes;
```
```
PAINEL: Locações por mês
Pergunta de negócio:   Como o volume de locações (e o faturamento) evolui mês a mês?
Indicador (medida):    COUNT(*) e SUM(valor) das concluídas
Dimensões usadas:      dim_tempo
O que vai no GROUP BY: t.ano_mes
O que vai no WHERE:    f.status <> 'cancelada'
Gráfico sugerido:      linha (série temporal), 36 pontos de 2023-01 a 2025-12
Operação OLAP:         (x) roll up   (dia -> mês)
```
Resultado: entre 5.104 e 5.750 locações por mês (ex.: 2025-06 = 5.536 locações e R$ 1.257.380,00 faturados).

#### Painel 3 – Faturamento (total e ticket médio)
```sql
SELECT t.ano, COUNT(*) AS locacoes_concluidas,
       SUM(f.valor) AS faturamento, ROUND(AVG(f.valor),2) AS ticket_medio
  FROM fato_locacao f
  JOIN dim_tempo t ON t.sk_tempo = f.sk_tempo
 WHERE f.status = 'concluida'
 GROUP BY t.ano
 ORDER BY t.ano;
-- total geral: a mesma consulta sem JOIN e sem GROUP BY
```
```
PAINEL: Faturamento (total e ticket médio)
Pergunta de negócio:   Quanto a locadora faturou e qual o valor médio de cada locação?
Indicador (medida):    SUM(valor) (aditiva) e AVG(valor) (não aditiva)
Dimensões usadas:      dim_tempo (por ano); nenhuma no total geral
O que vai no GROUP BY: t.ano (no total geral, nada)
O que vai no WHERE:    f.status = 'concluida'  (receita realizada)
Gráfico sugerido:      cartões de KPI (total e ticket) + colunas por ano
Operação OLAP:         (x) roll up   (ano -> total)
```
| ano | concluídas | faturamento | ticket médio |
|---|---|---|---|
| 2023 | 49.740 | R$ 14.928.590,00 | R$ 300,13 |
| 2024 | 50.143 | R$ 15.007.396,00 | R$ 299,29 |
| 2025 | 50.203 | R$ 15.061.710,00 | R$ 300,02 |
| **Total** | **150.086** | **R$ 44.997.696,00** | **R$ 299,81** |

#### Painel 4 – Cidade com mais locações (pela filial de retirada)
```sql
SELECT fl.cidade, fl.estado, COUNT(*) AS locacoes,
       ROUND(100 * COUNT(*) / SUM(COUNT(*)) OVER (), 1) AS participacao_pct
  FROM fato_locacao f
  JOIN dim_filial fl ON fl.sk_filial = f.sk_filial
 WHERE f.status <> 'cancelada'
 GROUP BY fl.cidade, fl.estado
 ORDER BY locacoes DESC
 LIMIT 5;
```
```
PAINEL: Cidade com mais locações
Pergunta de negócio:   Em quais cidades a locadora mais opera e qual a participação de cada uma?
Indicador (medida):    COUNT(*) e participação % (não aditiva)
Dimensões usadas:      dim_filial (cidade da filial de retirada)
O que vai no GROUP BY: fl.cidade, fl.estado
O que vai no WHERE:    f.status <> 'cancelada'
Gráfico sugerido:      barras (ranking) ou rosca/pizza (participação)
Operação OLAP:         (x) roll up   (filial -> cidade)
```
Resultado: Curitiba 40.256 (20,1%) · Rio de Janeiro 40.016 (20,0%) · São Paulo 39.985 (20,0%) · Belo Horizonte 39.880 (19,9%) · Campinas 39.863 (19,9%).

#### Painel 5 (livre) – Faturamento por categoria de carro em cada ano
```sql
SELECT c.categoria,
       SUM(CASE WHEN t.ano = 2023 THEN f.valor ELSE 0 END) AS fat_2023,
       SUM(CASE WHEN t.ano = 2024 THEN f.valor ELSE 0 END) AS fat_2024,
       SUM(CASE WHEN t.ano = 2025 THEN f.valor ELSE 0 END) AS fat_2025,
       SUM(f.valor) AS fat_total
  FROM fato_locacao f
  JOIN dim_carro c ON c.sk_carro = f.sk_carro
  JOIN dim_tempo t ON t.sk_tempo = f.sk_tempo
 WHERE f.status = 'concluida'
 GROUP BY c.categoria
 ORDER BY fat_total DESC;
```
```
PAINEL: Faturamento por categoria × ano
Pergunta de negócio:   Qual categoria de carro (Econômico, Intermediário, SUV) gera mais receita, e isso muda de um ano para outro?
Indicador (medida):    SUM(valor) das concluídas
Dimensões usadas:      dim_carro (categoria) e dim_tempo (ano)
O que vai no GROUP BY: c.categoria (os anos viram colunas com CASE)
O que vai no WHERE:    f.status = 'concluida'
Gráfico sugerido:      colunas agrupadas (uma cor por ano) ou tabela dinâmica
Operação OLAP:         (x) pivot   (anos das linhas para as colunas)
```
| categoria | 2023 | 2024 | 2025 | total |
|---|---|---|---|---|
| Econômico | 8.977.896,00 | 8.992.568,00 | 9.027.816,00 | 26.998.280,00 |
| Intermediário | 2.982.588,00 | 3.036.685,00 | 3.012.327,00 | 9.031.600,00 |
| SUV | 2.968.106,00 | 2.978.143,00 | 3.021.567,00 | 8.967.816,00 |

(Econômico lidera porque 3 dos 5 veículos da frota são dessa categoria.)

#### EXPLAIN de uma consulta de painel (volta à Etapa 2)
**Painel 2, todos os meses:**
```
table  type    key      rows    Extra
f      ALL     NULL     220083  Using where; Using temporary; Using filesort
t      eq_ref  PRIMARY  1
```
A fato é lida **inteira** (`ALL`) e o índice da FK `fk_fato_tempo` aparece só em `possible_keys`. Está
**correto**: para somar todos os meses, é preciso ler todas as linhas, e um índice não economizaria nada. A
`dim_tempo` é acessada pela chave primária (`eq_ref`, 1 linha por locação).

**Painel 2 recortado em um mês (slice, `t.ano_mes = '2025-06'`):**
```
table  type  key            rows  Extra
t      ALL   NULL           2922  Using where
f      ref   fk_fato_tempo  195
```
Agora a fato **usa o índice criado pela chave estrangeira** (`fk_fato_tempo`, `ref`, ~195 linhas por dia):
o MySQL encontra os 30 dias de junho na `dim_tempo` e busca só as locações desses dias.

### Checklist da Etapa 3
- [x] O grão da fato está escrito em uma frase.
- [x] As migrations do esquema dimensional têm `up` e `down` (007 a 011).
- [x] O ETL carrega as dimensões antes da fato e o total da fato bate com `locacao` (200.000 = 200.000).
- [x] Todo atributo do `SELECT` sem agregação está no `GROUP BY`.
- [x] Rankings usam `ORDER BY ... DESC` e `LIMIT` (painéis 1 e 4).
- [x] Decisões sobre canceladas e carros excluídos estão registradas acima.
- [x] Cada painel tem sua ficha e sua consulta executada.

---

## Etapa 4 – Entrega

### Conteúdo
| Item pedido | Onde está |
|---|---|
| Código do sistema atualizado | `config/`, `controllers/`, `models/`, `views/`, `public/` |
| `scripts/` | `migrate.php`, `backfill_situacao.php` (= `backfill_cor.php` do roteiro), `gerar_carga.sql`, `etl_dw.sql`, mais `etapa0_privilegios.sql`, `etapa2_explain.sql` e `paineis.sql` |
| `migrations/` completa, com `up` e `down` | 001 a 011 |
| `schema_migrations` após aplicar tudo | abaixo |
| `respostas.md` | perguntas das Etapas 1 e 2 e as da Etapa 3 |
| `LEIAME.md` | este arquivo |

### `schema_migrations` após aplicar tudo
```
+------------------------------+---------------------+
| versao                       | aplicada_em         |
+------------------------------+---------------------+
| 001_baseline                 | 2026-11-25 11:23:35 |
| 002_add_situacao             | 2026-11-25 11:23:51 |
| 003_drop_status              | 2026-11-25 11:27:46 |
| 004_idx_locacao_data         | 2026-12-06 23:50:13 |
| 005_idx_cliente_nome         | 2026-12-06 23:50:13 |
| 006_idx_locacao_cliente_data | 2026-12-06 23:50:14 |
| 007_dim_tempo                | 2026-12-06 23:50:39 |
| 008_dim_carro                | 2026-12-06 23:50:39 |
| 009_dim_cliente              | 2026-12-06 23:50:39 |
| 010_dim_filial               | 2026-12-06 23:50:39 |
| 011_fato_locacao             | 2026-12-06 23:50:39 |
+------------------------------+---------------------+
```

### Rodar o projeto pronto em outro computador (MySQL 8.4)
Para levar o `locadora_lab` já pronto (carga, migrations e modelo estrela) para outro computador:
1. **No computador onde tudo rodou**, na pasta do projeto, gerar o backup completo (~28 MB):
   ```bash
   mysqldump -u admin_locadora -psenha_admin_123 --single-transaction --no-tablespaces --result-file=locadora_lab_completo.sql locadora_lab
   ```
2. Copiar a pasta do projeto (com o `locadora_lab_completo.sql`) para `C:\laragon\www\locadora_lab` no outro computador.
3. **No HeidiSQL do outro computador, como root**, executar `scripts/configurar_mysql84.sql` (F9). Ele cria o banco e as
   contas e resolve o `ERROR 1524: Plugin 'mysql_native_password' is not loaded` do MySQL 8.4.
4. No terminal do Laragon, **dentro da pasta do projeto**:
   ```bash
   mysql -u admin_locadora -psenha_admin_123 locadora_lab -e "source locadora_lab_completo.sql"
   php scripts/migrate.php status
   ```
   As 11 migrations devem aparecer com `[x]`. O sistema abre em `http://localhost/locadora_lab/public/`.

### Roteiro de comandos das Etapas 2 e 3
No Terminal do Laragon, na pasta do projeto:
```bash
# Etapa 2 - ANTES dos índices
mysql -t -u admin_locadora -psenha_admin_123 locadora_lab -e "source scripts/etapa2_explain.sql"

# índices (com teste do down)
php scripts/migrate.php up 004
php scripts/migrate.php down
php scripts/migrate.php up 006

# Etapa 2 - DEPOIS dos índices
mysql -t -u admin_locadora -psenha_admin_123 locadora_lab -e "source scripts/etapa2_explain.sql"

# Etapa 3 - esquema dimensional, ETL e painéis
php scripts/migrate.php up
mysql -t -u admin_locadora -psenha_admin_123 locadora_lab -e "source scripts/etl_dw.sql"
mysql -t -u admin_locadora -psenha_admin_123 locadora_lab -e "source scripts/paineis.sql"

# Entrega
mysql -t -u admin_locadora -psenha_admin_123 locadora_lab -e "SELECT * FROM schema_migrations"
```
