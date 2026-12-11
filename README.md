# Potiguar Energy API

API para centralizar dados de empreendimentos de geração de energia, com foco inicial no Rio Grande do Norte, facilitando consultas e preparando uma fonte consistente para análises e visualizações.

O projeto importa dados públicos do SIGA/ANEEL, relaciona os empreendimentos a municípios do IBGE e os disponibiliza por uma API REST versionada. A ideia é que essa base possa apoiar integrações com painéis analíticos.

## O que o projeto oferece

- Importação paginada de empreendimentos da API CKAN de dados abertos da ANEEL.
- Importação de municípios do IBGE e associação às usinas quando os nomes são compatíveis.
- Persistência centralizada dos dados em banco relacional.
- Histórico de alterações relevantes de fase, potência e data de entrada em operação.
- API REST de consulta, com filtros e paginação.
- Documentação interativa dos endpoints com Swagger UI.

## Tecnologias

- PHP 8.3+
- Laravel 13
- PostgreSQL 19
- API pública CKAN da ANEEL e API de localidades do IBGE
- L5-Swagger / OpenAPI

## Começando

### Requisitos

- PHP 8.3 ou superior
- Composer
- Node.js e npm

### Instalação

Na raiz do repositório, execute:

```bash
composer setup
```

Esse comando instala as dependências, cria o arquivo `.env` a partir do exemplo, gera a chave da aplicação, executa as migrations, instala as dependências JavaScript e compila os assets.

Para iniciar a aplicação em desenvolvimento:

```bash
composer dev
```

O servidor Laravel fica disponível, por padrão, em `http://localhost:8000`. A página inicial redireciona para a documentação Swagger em [`/api/documentation`](http://localhost:8000/api/documentation).

Se preferir iniciar apenas o servidor HTTP:

```bash
php artisan serve
```

### Configuração das fontes

Os valores padrão do acesso ao CKAN estão em `config/siga.php`. Se necessário, podem ser sobrescritos no `.env`:

| Variável           | Finalidade                                   |
| ------------------ | -------------------------------------------- |
| `SIGA_BASE_URL`    | URL base da API CKAN                         |
| `SIGA_RESOURCE_ID` | Identificador do recurso de empreendimentos  |
| `SIGA_TIMEOUT`     | Tempo limite das requisições                 |
| `SIGA_RETRIES`     | Número de tentativas em caso de falha        |
| `SIGA_RETRY_MS`    | Intervalo entre tentativas, em milissegundos |
| `SIGA_PAGE_SIZE`   | Quantidade de registros buscados por página  |
| `SIGA_WRITE_CHUNK` | Quantidade de registros gravados por lote    |

O banco de dados é configurado pelas variáveis usuais do Laravel. O `.env.example` usa SQLite por padrão.

## Importação de dados

Os comandos abaixo usam `RN` como UF padrão. Recomenda-se carregar os municípios antes das usinas para que os vínculos possam ser resolvidos durante a importação:

```bash
php artisan municipios:importar --uf=RN
php artisan siga:importar --uf=RN
```

`municipios:importar` carrega os municípios do IBGE e tenta resolver vínculos de usinas que ainda estejam sem município associado. Para carregar municípios sem tentar esses vínculos:

```bash
php artisan municipios:importar --uf=RN --sem-vincular
```

`siga:importar` consulta o CKAN e grava as usinas no banco. O comando evita repetir uma importação do mesmo conjunto de dados; para forçar uma nova execução:

```bash
php artisan siga:importar --uf=RN --force
```

Também estão disponíveis as opções `--page-size` para controlar o tamanho das páginas consultadas e `--max` para limitar a quantidade importada, útil em execuções de teste. Consulte `php artisan help siga:importar` e `php artisan help municipios:importar` para ver todas as opções.

As importações ficam registradas no banco. O identificador CEG é usado para atualizar registros existentes em vez de duplicá-los. Snapshots são criados quando mudam a fase, as potências ou a data de entrada em operação.

## API

Todos os endpoints da API estão sob o prefixo `/api/v1`. Atualmente, as rotas de usinas são somente de leitura e não exigem autenticação.

### Listar usinas

```http
GET /api/v1/usinas
```

Parâmetros opcionais:

| Parâmetro      | Descrição                                    |
| -------------- | -------------------------------------------- |
| `search`       | Busca parcial pelo nome da usina ou pelo CEG |
| `uf`           | Sigla da unidade federativa, com duas letras |
| `tipo_geracao` | Tipo de geração, por exemplo `EOL` ou `UFV`  |
| `fase`         | Fase da usina, por exemplo `Operação`        |
| `municipio_id` | ID de um município associado à usina         |
| `per_page`     | Itens por página, de 1 a 100 (padrão: 15)    |
| `page`         | Número da página (padrão: 1)                 |

Exemplo:

```http
GET /api/v1/usinas?search=eolica&uf=RN&tipo_geracao=EOL&per_page=20&page=1
```

A resposta contém `data` com os resultados e `links` e `meta` com as informações de paginação. Os resultados são ordenados pelo nome e pelo CEG.

### Consultar uma usina

```http
GET /api/v1/usinas/{ceg}
```

Exemplo:

```http
GET /api/v1/usinas/EOL.CV.RN.028787-3.1
```

O campo `data` contém a usina. As duas rotas incluem os municípios associados; cada município também informa o nome e a UF conforme recebidos na relação com a usina. `municipios_raw` preserva o texto original da fonte.

### Consultas por município

#### Listar municípios

```http
GET /api/v1/municipios?uf=RN&search=acari&per_page=20
```

Busca municípios por nome ou código IBGE, filtra opcionalmente pela UF e retorna resultados paginados.

#### Usinas de um município

```http
GET /api/v1/municipios/2400109/usinas
```

O código IBGE identifica o município. A resposta contém uma lista paginada de usinas associadas, incluindo os municípios vinculados a cada usina.

#### Indicadores de um município

```http
GET /api/v1/municipios/2400109/indicadores
```

Retorna a quantidade de usinas associadas e as somas de potência outorgada, fiscalizada e garantia física, em kW. Uma usina associada a vários municípios pode aparecer nos indicadores de cada um deles; por isso, os totais municipais não devem ser somados entre si.

### Localização para mapas

```http
GET /api/v1/indicadores/mapa?uf=RN&tipo_geracao=EOL
```

Retorna apenas usinas com latitude e longitude preenchidas. Os filtros opcionais são `uf`, `tipo_geracao`, `fase` e `municipio_id`. Cada item inclui CEG, nome, UF, tipo, fase, potências e coordenadas.

### Histórico e evolução

```http
GET /api/v1/usinas/{ceg}/historico
```

Retorna os snapshots registrados para uma usina, em ordem decrescente. Um snapshot é criado apenas quando mudam a fase, as potências ou a data de entrada em operação.

Para comparar alterações agregadas:

```http
GET /api/v1/indicadores/evolucao?metrica=potencia_outorgada_kw&de=2026-01-01&ate=2026-12-31&uf=RN
```

O parâmetro `metrica` é obrigatório e aceita `potencia_outorgada_kw`, `potencia_fiscalizada_kw` ou `garantia_fisica_kw`. O resultado agrupa variações entre snapshots consecutivos por data do conjunto, com quantidade de alterações, variação total e potência nova dos registros alterados.

Essa série representa **eventos de alteração**, não o total completo do parque em cada data. Como os snapshots são criados somente quando há mudanças, não é adequado somar os totais dessa rota para obter capacidade instalada em um período.

### Respostas e validação

- `200 OK`: consulta realizada com sucesso.
- `404 Not Found`: CEG não encontrado na consulta individual.
- `404 Not Found`: código IBGE não encontrado nas consultas por município.
- `422 Unprocessable Entity`: um ou mais parâmetros de filtro são inválidos.

A documentação interativa, incluindo parâmetros, respostas e schemas, está disponível em [`/api/documentation`](http://localhost:8000/api/documentation). O contrato OpenAPI gerado também fica em `storage/api-docs/api-docs.json`.

### Indicadores para painéis

#### Resumo

```http
GET /api/v1/indicadores/resumo?uf=RN
```

Retorna a quantidade de usinas e as somas de potência outorgada, fiscalizada e garantia física. Também informa quantas usinas têm cada valor preenchido. Os filtros opcionais são `uf`, `tipo_geracao`, `fase` e `municipio_id`.

#### Agrupamentos de capacidade

```http
GET /api/v1/indicadores/capacidade?agrupar_por=tipo_geracao&uf=RN
```

O parâmetro obrigatório `agrupar_por` aceita `uf`, `tipo_geracao`, `fase`, `origem_combustivel`, `fonte_combustivel`, `tipo_outorga`, `geracao_qualificada` ou `municipio`. Os demais filtros são iguais aos do resumo. Cada grupo inclui quantidade de usinas e as três somas de potência, em kW.

No agrupamento por município, uma usina vinculada a mais de um município tem sua potência integral contabilizada em cada um. Portanto, os totais desse agrupamento não devem ser somados entre municípios. Usinas sem município resolvido aparecem em um grupo com `grupo: null`.

## Modelo de dados

- **`usinas`**: dados atuais importados do SIGA.
- **`municipios`**: municípios e códigos do IBGE.
- **`usina_municipio`**: associação entre usinas e municípios, preservando o nome bruto recebido da fonte.
- **`importacoes`**: resultado e metadados de cada execução de importação.
- **`usina_snapshots`**: histórico de alterações relevantes nas usinas.

## Testes e verificações

Executar a suíte de testes:

```bash
php artisan test
```

Verificações de estilo e tipos:

```bash
composer lint:check
composer types:check
```

Gerar novamente a documentação OpenAPI:

```bash
composer swagger:generate
```

## Próximos usos

A API foi estruturada para servir como fonte única de consulta aos dados consolidados. Isso permite que consumidores como o Power BI consultem os endpoints atuais e deixa espaço para que um frontend analítico seja desenvolvido depois, sem depender diretamente dos serviços de origem.
