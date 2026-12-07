# Respostas – Laboratório Locadora v2 (Parte 02)

**Dupla:** Amanda de Jesus Ferreira e Rafael Tominaga

> Adaptação ao nosso esquema: não existe `carros.cor`. Usamos outra coluna de texto da tabela
> `veiculo`, como o roteiro permite: **`status` → `situacao`** (valores *Disponível*, *Alugado*,
> *Em Manutenção*). O nome novo também evita confusão com o "status da locação" usado nas Etapas 2 e 3.

---

## Etapa 1 – Migrations

### 1. Privilégio
**Por que o runner usa `MIG_USER` e não `app_locadora`?**

Migration é **mudança de esquema** (DDL: `ALTER`, `CREATE`, `DROP`). O `app_locadora` foi criado na
Parte 01 com o mínimo necessário para a aplicação funcionar: `SELECT, INSERT, UPDATE`. Se a aplicação
pudesse alterar a estrutura, uma falha nela (ex.: SQL Injection) permitiria apagar colunas ou tabelas.
Por isso a aplicação conecta com `app_locadora` e só os scripts de linha de comando (runner, backfill,
ETL) usam o usuário administrativo `admin_locadora`, guardado em `MIG_USER`/`MIG_PASS` no `config.php`.
O `migrate.php` ainda recusa ser aberto pelo navegador (`PHP_SAPI !== 'cli'` → HTTP 403).

Teste com `app_locadora` no cliente `mysql`:
```
mysql> ALTER TABLE veiculo ADD COLUMN x INT;
ERROR 1142 (42000): ALTER command denied to user 'app_locadora'@'localhost' for table 'veiculo'
```

### 2. NOT NULL
**O que aconteceria com o código antigo se `situacao` fosse `NOT NULL` sem valor padrão?**

Fizemos o teste numa tabela de demonstração:
- O `ALTER TABLE ... ADD COLUMN situacao VARCHAR(30) NOT NULL` **funciona**, mas as linhas que já
  existiam recebem o valor implícito `''` (texto vazio), um dado "inventado" e errado.
- Logo em seguida, o **código antigo**, que ainda não conhece a coluna nova e faz
  `INSERT INTO veiculo (modelo, placa, ano, status, id_categoria) ...`, passa a falhar:
  ```
  ERROR 1364 (HY000): Field 'situacao' doesn't have a default value
  ```
  Ou seja: **o cadastro de carros quebraria no momento do deploy da migration**, antes de o código
  novo existir. É exatamente o que o padrão *expandir e contrair* evita: a coluna nasce `NULL`
  (convive com o código antigo), é preenchida pelo backfill e só depois, se necessário, vira
  `NOT NULL` numa migration própria.

### 3. Soft delete
**Por que o backfill não filtra `deleted_at IS NULL`? O que o usuário veria ao restaurar um carro que ficou de fora?**

Carro com `deleted_at` preenchido **não foi apagado**: ele está na lixeira e pode ser restaurado
(`UPDATE veiculo SET deleted_at = NULL`). Se o backfill ignorasse os excluídos, eles ficariam com
`situacao = NULL`. Depois do *contrair* (a coluna `status` some), essa informação estaria perdida para
sempre. Ao restaurar o carro, o usuário veria a **situação em branco** na listagem e no formulário de
edição, e o carro **não apareceria para locação** (a tela de nova locação filtra
`situacao = 'Disponível'`).

No nosso banco, o carro 5 (o carro de teste do XSS, que está na lixeira) foi migrado:
```
Total migrado: 5 | Pendentes: 0 | Excluídos (soft delete) migrados: 1
```

### 4. Irreversível
**Rodando `down` logo após a 003: a coluna volta, mas os dados voltam?**

**Não.** O `down` da 003 é `ALTER TABLE veiculo ADD COLUMN status VARCHAR(30) NULL`: ele recria a
**estrutura**, mas a coluna volta **vazia**. Resultado real:

```
id_veiculo  modelo           status  situacao
1           Fiat Mobi        NULL    Disponível
2           Renault Kwid     NULL    Disponível
...
```

O `DROP COLUMN` apagou os valores, e nenhuma migration consegue "lembrar" dados que não existem mais.
O `down` também não devolve a definição original (`NOT NULL DEFAULT 'Disponível'`). Para recuperar os
dados, usaríamos o **backup** (Parte 01, Etapa 3): o `locadora_backup_parte02.sql` gerado na Etapa 0
(ou um `mysqldump` feito imediatamente antes de aplicar a 003). Restauraríamos a tabela `veiculo`
numa base auxiliar e copiaríamos a coluna de volta com um `UPDATE ... JOIN`. Por isso o contrair é o
passo que **só se faz com backup** e só depois de o código novo estar funcionando. (Em seguida rodamos
`up` de novo para deixar a 003 aplicada.)

**E se descobríssemos que `situacao` deveria ter 40 caracteres?**

Não se edita a 002. Ela **já foi aplicada**: está registrada em `schema_migrations` neste banco (e
estaria em qualquer outro ambiente). O runner nunca a executaria de novo, então a alteração não teria
efeito aqui, e o arquivo deixaria de descrever o que realmente foi feito nos bancos (o histórico mentiria,
e um banco novo ficaria diferente dos antigos). Cria-se uma **migration nova**, com o próximo número:

```sql
-- 004_situacao_40.sql   (na prática ela entraria antes dos índices da Etapa 2)
-- up
ALTER TABLE veiculo MODIFY COLUMN situacao VARCHAR(40) NULL;

-- down
ALTER TABLE veiculo MODIFY COLUMN situacao VARCHAR(30) NULL;
```

(Não aplicamos essa migration: ela é só a resposta. O `down` dela só é seguro se nenhum valor tiver
passado de 30 caracteres.)

---

## Etapa 2 – Otimização de consultas

> Nomes adaptados: `locacoes` → `locacao`, `clientes` → `cliente`, `cliente_id` → `id_cliente`.
> Registro completo (antes e depois) no `LEIAME.md`.

### 1. Qual consulta teve o maior ganho e como percebemos no plano?
A **Q1** (faixa de datas em `locacao`). No plano:
- **`type`**: de `ALL` (leitura da tabela inteira) para `range` (leitura de um trecho do índice);
- **`key`**: de `NULL` (nenhum índice) para `idx_loc_data`;
- **`rows`**: de **190.464** linhas estimadas para **5.536**, cerca de 34 vezes menos, e 5.536 é exatamente a quantidade de locações de junho/2025;
- **`Extra`**: de `Using where` (filtra linha a linha depois de ler) para `Using index condition`.

O `EXPLAIN ANALYZE` confirmou: a Q1 caiu de **204 ms** (*Table scan on locacao*, 200.000 linhas lidas)
para **27,5 ms** (*Index range scan on locacao using idx_loc_data*), cerca de 7 vezes mais rápida.

A Q4 também melhorou (de `ref` no índice da FK, com 23 linhas estimadas, para `range` no índice composto
`idx_loc_cliente_data`, que filtra cliente **e** data no próprio índice: `Using index condition`, 11 linhas), mas ela já usava um índice antes, então o ganho foi menor.

### 2. Um caso em que o índice existia e não foi usado
**Q2**: `WHERE DATE_FORMAT(data_retirada, '%Y-%m') = '2025-06'`. Mesmo com `idx_loc_data` criado, o plano
continuou `type = ALL`, `key = NULL`, ~200 mil linhas (e 172 ms no `EXPLAIN ANALYZE`, contra 27,5 ms da Q1).
O índice guarda os **valores da coluna** ordenados; ao aplicar uma função na coluna, o MySQL precisaria calcular
`DATE_FORMAT` para **cada linha** antes de comparar, e a ordem do índice não serve mais. A correção é reescrever
como faixa (que é exatamente a Q1): `data_retirada >= '2025-06-01' AND data_retirada < '2025-07-01'`.

Outros dois casos que confirmamos:
- **Q3** `nome LIKE '%123'`: o índice `idx_cli_nome` existe, mas continua `ALL`. O índice é ordenado pelo
  **começo** do texto; com `%` no início, não há por onde começar a busca. Reescrita como prefixo,
  `nome LIKE 'Cliente teste 123%'`, virou `range` em `idx_cli_nome` com **11 linhas**.
- **Q5** `cpf = 4242`: `cpf` é `CHAR(11)` e já tem índice (`UNIQUE`). Comparando com número, o MySQL converte
  **cada cpf da tabela** para número (`'00000004242'` vira 4242), então o índice é ignorado: `type = ALL`,
  9.797 linhas, com o índice `cpf` aparecendo só em `possible_keys`. Com o tipo certo,
  `cpf = '00000004242'`, vira `const`: **1 linha**.

**Relação com a Parte 01:** a busca de carros usa `modelo LIKE :busca` com `'%' . $busca . '%'`. O prepared
statement deixa a busca **segura** (impede SQL Injection), mas não a deixa **rápida**: o `%` no início tem o
mesmo efeito da Q3, e nenhum índice comum em `modelo` seria usado. Segurança e desempenho são problemas
diferentes. Para busca "contém" em texto, o caminho seria um índice `FULLTEXT` ou um mecanismo de busca próprio.

### 3. Seletividade
Um índice vale a pena quando o filtro devolve **poucas linhas** em relação à tabela.
- **Índice só em `status`** (~2% canceladas, 25% abertas, 73% concluídas): vale para `status = 'cancelada'`
  (~4 mil de 200 mil linhas, muito seletivo). Para `status = 'concluida'` (73%) não vale: ler o índice e depois
  buscar 146 mil linhas uma a uma custa mais que ler a tabela em sequência, e o otimizador escolhe o `ALL`.
  Para "abertas" (25%) é limítrofe. *(No nosso esquema o status é derivado de `data_real_devolucao`, então o
  equivalente seria um índice nessa coluna, útil para `IS NULL` = abertas.)*
- **Índice só em `veiculo.deleted_at`**: a listagem usa `deleted_at IS NULL`, que é a **grande maioria** dos
  carros (só os da lixeira têm data). O índice praticamente não filtra nada e seria ignorado na listagem. Ajudaria
  só na **lixeira** (`deleted_at IS NOT NULL`), que é rara. Com 5 carros, nenhum índice faz diferença: a tabela
  inteira cabe numa página.

### 4. Custo
Cada índice é uma estrutura a mais (uma árvore B+) que o banco precisa **manter sincronizada** com a tabela:
- **INSERT**: cada linha nova é gravada na tabela **e** em cada índice. Medimos (numa cópia de teste do banco,
  mesma versão do MySQL): inserir as 200 mil locações numa cópia da tabela levou **2,5 s sem** os índices `idx_loc_data` e `idx_loc_cliente_data` e **4,4 s com**
  eles (+76%).
- **UPDATE**: só custa a mais quando altera uma coluna indexada (o índice precisa reposicionar a entrada).
- **DELETE**: remove a entrada de cada índice.
- Além disso, índices ocupam **disco e memória** (buffer pool). Índice redundante só traz custo: o
  `idx_loc_cliente_data (id_cliente, data_retirada)` já cobre buscas só por `id_cliente`, então o
  `fk_locacao_cliente` ficou redundante (o InnoDB o mantém porque a FK precisa de um índice).

**Por que `app_locadora` não cria índice:** criar índice é mudança de esquema e exige o privilégio `INDEX`
(ou `ALTER`). O `app_locadora` só tem `SELECT, INSERT, UPDATE`:
```
mysql> CREATE INDEX idx_x ON locacao (valor_total);
ERROR 1142 (42000): INDEX command denied to user 'app_locadora'@'localhost' for table 'locacao'
```
Por isso os índices entram como **migrations**, aplicadas pelo runner com o `admin_locadora`.

---

## Etapa 3 – Modelo dimensional

### Uma única tabela fato atende aos cinco painéis?
**Sim.** Os cinco painéis fazem perguntas sobre o **mesmo fato de negócio** (a locação), no **mesmo grão**
(uma linha por locação), com medidas que podem ser somadas ou contadas a partir desse grão:

| Painel | Medida (da fato) | Dimensão |
|---|---|---|
| 1 Modelos mais alugados | `COUNT(*)` | `dim_carro` |
| 2 Locações por mês | `COUNT(*)`, `SUM(valor)` | `dim_tempo` |
| 3 Faturamento e ticket médio | `SUM(valor)`, `AVG(valor)` | `dim_tempo` (ou nenhuma, no total) |
| 4 Cidade com mais locações | `COUNT(*)` | `dim_filial` |
| 5 Faturamento por categoria × ano | `SUM(valor)` | `dim_carro` + `dim_tempo` |

Uma segunda fato só seria necessária para um processo com **outro grão**, por exemplo
**manutenções** (uma linha por manutenção, medida `custo`) ou um **retrato diário da frota** (uma linha por
carro por dia, para medir taxa de ocupação). Nenhum dos cinco painéis pede isso.

### O que acontece se o ETL rodar duas vezes?
Testamos (na cópia de teste): o resultado é **o mesmo** (200.000 linhas no fato, 5 carros, 10.001 clientes, 5 filiais, 2.922 dias).
- `dim_tempo`: `INSERT IGNORE` ignora os dias que já existem.
- `dim_carro`, `dim_cliente`, `dim_filial`: `INSERT ... ON DUPLICATE KEY UPDATE` pela chave natural
  (`id_origem UNIQUE`): a linha que já existe é **atualizada** (ex.: um carro que foi para a lixeira passa a
  `ativo = 0`), sem duplicar, e a chave substituta (`sk_`) continua a mesma.
- `fato_locacao`: é **recarga completa** (`DELETE` + `INSERT`), então nunca duplica.

Efeito colateral: cada `ON DUPLICATE KEY UPDATE` reserva um valor de `AUTO_INCREMENT`, então podem aparecer
"buracos" nas próximas chaves `sk_`. Isso não é problema, porque chave substituta não tem significado.

### E se uma locação for de uma data fora do intervalo da `dim_tempo`?
Testamos numa cópia de teste do banco, com uma locação de 2030 (a `dim_tempo` vai de 2020 a 2027). O `sk_tempo` 20300310 não existe na
dimensão, então a `FOREIGN KEY` do fato recusa a linha:
```
ERROR 1452 (23000): Cannot add or update a child row: a foreign key constraint fails
(`locadora_lab`.`fato_locacao`, CONSTRAINT `fk_fato_tempo` FOREIGN KEY (`sk_tempo`) REFERENCES `dim_tempo` (`sk_tempo`))
```
Como o `INSERT ... SELECT` é uma instrução só, **nenhuma** locação é carregada: não é só a de 2030 que falta.
E aqui apareceu um problema do ETL do roteiro: o `DELETE FROM fato_locacao` já tinha rodado, então o fato
ficaria **vazio** (testamos: 0 linhas) e todos os painéis zerariam. No nosso `etl_dw.sql`, o `DELETE` e o
`INSERT` estão dentro de **uma transação** (`START TRANSACTION ... COMMIT`): com o erro, nada é confirmado e
o fato antigo continua lá (testamos: 200.000 linhas preservadas). A correção definitiva é **ampliar a
`dim_tempo`** (ou gerá-la a partir de `MIN`/`MAX` das datas de `locacao`) antes de carregar o fato.
