# SIGEC — Arquitectura e experiência de utilização (F4)

> **Versão:** 1.0 · **Data:** 13/12/2026 · **Marco:** M3
> **Entradas:** `docs/01-plano.md`, `docs/02-requisitos.md`, `docs/03-modelacao.md`, `src/`
> **Diagramas:** 11 a 14 em `docs/diagramas/`

## 1. Objectivo e âmbito

Esta fase fixa a solução em camadas e os ecrãs que a implementação já usa. A F4 foi
escrita depois de F5 e F6, pelo que descreve o sistema que existe e não uma intenção:
cada camada, permissão e mensagem foi confirmada no código em `src/`. Onde a prática
se afasta do desenho ideal, a diferença está declarada na secção 11 em vez de ser
escondida.

O âmbito cobre:

1. a arquitectura cliente-servidor em três camadas e as dependências permitidas;
2. os componentes, responsabilidades e o sítio exacto de cada regra de negócio;
3. o percurso completo de um pedido HTTP, do browser ao MySQL e de volta;
4. a implantação em dois contentores Docker e o ciclo de vida dos dados;
5. as decisões tecnológicas e os seus compromissos;
6. autenticação, sessão, CSRF, autorização, auditoria e cabeçalhos;
7. os princípios de usabilidade, navegação, responsividade e acessibilidade;
8. seis protótipos de baixa fidelidade e o percurso login → fecho de período.

**Fora de âmbito:** optimização de desempenho (F7), testes de carga, HTTPS real,
autenticação multifactor e integração com sensores físicos.

## 2. Princípios de arquitectura

| Princípio | Aplicação no SIGEC |
| --- | --- |
| Renderização no servidor | Cada URL é um script PHP que devolve HTML completo. Não há SPA, API pública nem etapa de build de frontend. |
| Regras no domínio | Cálculos, transições e recusas vivem em `src/app/Services/` e nos `CHECK` da base, nunca no JavaScript. |
| Segurança por omissão | Sessão com cookie `HttpOnly`, CSRF em todos os POST, autorização por perfil, saída escapada e SQL preparado. |
| Melhoria progressiva | O HTML e os formulários funcionam sem JavaScript; o JS apenas melhora menu, filtros, confirmações e prevenção de duplo envio. |
| Simplicidade reprodutível | Dois contentores, sem Composer, sem framework e sem CDN. `docker compose up -d --build` reconstrói o ambiente. |
| Dados fictícios | Nenhum sensor, serviço externo ou dado pessoal real; o seed é determinístico. |
| Uma fonte de verdade | O esquema em `database/01-schema.sql` define o modelo; os serviços repetem as guardas que a base não consegue exprimir sem triggers. |

## 3. Vista em camadas

![Arquitectura em camadas](diagramas/11-arquitectura-camadas.drawio.png)

### 3.1 Camadas e responsabilidades

| Camada | Ficheiros | Responsabilidade | Não faz |
| --- | --- | --- | --- |
| 1. Apresentação | `src/*.php`, `src/includes/`, `src/assets/` | Recebe o pedido, valida entrada, mostra dados, formulários, mensagens e navegação por perfil. | Não calcula consumo, não decide transições de estado, não escreve directamente em tabelas com regras. |
| 2. Aplicação | `src/bootstrap.php`, `src/app/Auth.php`, `src/app/Helpers.php`, `src/app/Services/` | Autentica, autoriza, aplica RN-01…RN-11, abre transacções, audita e devolve resultados ou excepções com mensagem de negócio. | Não emite HTML nem conhece o layout. |
| 3. Dados | `src/app/Database.php`, `src/config/database.php`, `database/*.sql` | Liga por PDO, executa SQL preparado, mantém chaves, `CHECK`, `ENUM`, índices e `ON DELETE`. | Não valida regras de apresentação nem decide o que o utilizador pode ver. |
| Infra-estrutura | `Dockerfile`, `docker-compose.yml`, `docker/php.ini` | Empacota PHP/Apache e MySQL, publica portas, isola a rede e persiste o volume. | Não contém lógica da aplicação. |

A direcção permitida é **apresentação → aplicação → dados**. Nenhuma camada inferior
faz `require` de uma superior nem emite HTML. As páginas podem executar `SELECT` de
leitura simples através de `Database` para listagens e filtros; todas as escritas
passam por uma action e, quando há regras, por um serviço.

### 3.2 Componentes

| Componente | Local | Responsabilidade |
| --- | --- | --- |
| `bootstrap.php` | `src/bootstrap.php` | Autoloader PSR-4 simples para `App\`, fuso `Africa/Luanda`, sessão, cabeçalhos de segurança e handler global de excepções. |
| Configuração | `src/config/database.php` | Lê `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` e `DB_PASSWORD` do ambiente. |
| `Database` | `src/app/Database.php` | Singleton PDO, `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, prepared statements, transacções e 10 tentativas de ligação no arranque. |
| `Auth` | `src/app/Auth.php` | `attempt`, `user`, `check`, `requireLogin`, `requireRole`, `logout` e `audit`; regenera o ID de sessão no login. |
| `Helpers` | `src/app/Helpers.php` | Escape `e()`, token e validação CSRF, flash, redirect, leitura tipada de entrada, formatação de kWh/Kz/datas e etiquetas de estado. |
| Serviços | `src/app/Services/` | Nove serviços: `Leitura`, `Contador`, `Consumo`, `Periodo`, `Tarifa`, `Producao`, `Manutencao`, `Relatorio` e `Dashboard`. |
| Páginas | 13 itens de menu em `src/`, mais `login.php`, `logout.php` e `index.php` | Ecrãs renderizados no servidor e protegidos por `requireLogin` ou `requireRole`. |
| Actions | 18 ficheiros em `src/actions/` | Recebem POST, validam CSRF, aplicam perfil, chamam serviço ou executam CRUD simples e redireccionam com flash. |
| Includes | `src/includes/header.php`, `footer.php` | Shell comum, menu filtrado por perfil, contador de alertas, topbar, mensagens e rodapé. |
| Assets | `src/assets/css/style.css` (867 linhas), `src/assets/js/app.js` (154 linhas) | Sistema visual próprio, responsividade, impressão e interacções sem dependências externas. |
| Esquema e seed | `database/01-schema.sql`, `database/02-seed.sql` | 13 tabelas, 21 chaves estrangeiras, `CHECK`, índices e dados de demonstração. |
| Contentores | `Dockerfile`, `docker-compose.yml`, `docker/php.ini` | PHP 8.3 + Apache com `pdo_mysql`, MySQL 8.0, healthcheck, rede e volume. |

### 3.3 Onde vive cada regra

| Regra | Guarda de aplicação | Guarda de dados | Onde é chamada |
| --- | --- | --- | --- |
| `RN-01` Sequência temporal | `LeituraService::registrar` compara a data com a última leitura do contador. | Nenhuma (sem trigger); a data é `DATE NOT NULL`. | `actions/leitura_salvar.php` |
| `RN-02` Consumo não negativo | `LeituraService::registrar` grava `anomala` e `consumo_kwh = NULL` quando o valor desce. | `CHECK (valor >= 0)`; o consumo nulo é decisão do serviço, sem `CHECK` próprio. | `actions/leitura_salvar.php` |
| `RN-03` Tarifa não recalcula fechados | `PeriodoService::fechar` grava `tarifa_id` e `preco_kwh_aplicado`; `ConsumoService` lê o snapshot. | `preco_kwh_aplicado DECIMAL(10,4) NULL`, preenchido no fecho. | `actions/periodo_fechar.php` |
| `RN-04` Correcção auditada | `LeituraService::corrigir` cria nova leitura com `corrigida_de_id` e motivo, e audita. | `corrigida_de_id` com FK para `leituras`; `motivo_correcao VARCHAR(255)` obrigatório no serviço. | `actions/leitura_corrigir.php` |
| `RN-05` Substituição de contador | `ContadorService::substituir` fecha o antigo e liga o novo por `contador_anterior_id`. | `CHECK (data_remocao IS NULL OR data_remocao >= data_instalacao)`. | `actions/contador_substituir.php` |
| `RN-06` Um contador activo por unidade | `ContadorService::criar` conta contadores activos antes de inserir. | Não há índice único parcial em MySQL; a guarda é só de aplicação. | `actions/contador_criar.php` |
| `RN-07` Referência única de período | `PeriodoService::criar` valida referência e sobreposição. | `UNIQUE (referencia)` e `CHECK (data_fim >= data_inicio)`. | `actions/periodo_salvar.php` |
| `RN-08` Período fechado imutável | `LeituraService`, `ContadorService` e `PeriodoService` recusam operações sobre períodos fechados. | Estado `ENUM('aberto','em_revisao','fechado')`, sem trigger. | Actions de leitura, contador e período |
| `RN-09` Alerta de consumo excessivo | `LeituraService::verificarLimite` procura limite da unidade ou global e cria alerta. | `CHECK (valor_max_kwh > 0)`; alerta com `tipo` `ENUM`. | `LeituraService::registrar` |
| `RN-10` Indisponibilidade de produção | `ProducaoService` exige motivo e abre alerta; repor resolve. | `indisponivel TINYINT(1)` e `motivo VARCHAR(255) NULL`; a obrigatoriedade é do serviço. | `actions/producao_salvar.php` |
| `RN-11` Fecho exige condições | `PeriodoService::fechar` verifica estado `em_revisao`, zero anomalias e tarifa vigente. | `preco_kwh_aplicado` e `fechado_por` preenchidos no fecho. | `actions/periodo_fechar.php` |

A tabela mostra a divisão propositada: a base garante forma e coerência imediata; o
serviço garante regras que dependem de outras linhas ou de momentos do ciclo. As
regras sem guarda de dados (RN-01, RN-06 e RN-08) são a dívida declarada em F3 e
voltam na secção 11.

### 3.4 Dívida de arquitectura assumida

| Decisão | Efeito | Porque foi aceite |
| --- | --- | --- |
| Sem router ou front controller | Cada página e action é um ficheiro de entrada. | O enunciado privilegia clareza e o número de ecrãs é pequeno. |
| CRUD simples fora dos serviços | `unidade_salvar`, `equipamento_salvar`, `alerta_resolver` e `perfil_senha` escrevem directamente. | Não têm regras além da validação de entrada; mover tudo criaria serviços de uma linha. |
| Sem contentor de injecção de dependências | Serviços estáticos chamam `Database`. | Reduz cerimónia num projecto individual; limita testes unitários com duplos. |
| Sem ORM nem migrações | SQL explícito e scripts de init. | Torna o modelo visível e reproduzível; mudanças futuras exigem recriar o volume. |

## 4. Fluxo de um pedido HTTP

### 4.1 Leitura de página (GET)

Pedido típico: `GET /dashboard.php` com sessão válida.

1. O Apache entrega `dashboard.php` ao PHP 8.3; não há reescrita para um front controller.
2. `bootstrap.php` registra o autoloader e carrega `Helpers.php`.
3. A configuração da base é lida do ambiente e `Database::init()` guarda-a.
4. A sessão é iniciada com `SIGECSESSID`; os cabeçalhos `nosniff`, `SAMEORIGIN` e
   `Referrer-Policy` são enviados.
5. A página chama `Auth::requireLogin()`; sem sessão, recebe flash e `302` para
   `login.php`. Com sessão, `Auth::user()` faz um `SELECT` com `JOIN` à unidade.
6. A página pede os dados ao `DashboardService` (ou a outro serviço) e monta o modelo
   de vista.
7. `includes/header.php` filtra os 13 itens do menu pelo perfil, conta alertas não
   resolvidos e desenha a topbar.
8. O HTML é devolvido; `app.js` melhora menu, filtros e confirmações. Nenhuma consulta
   é feita pelo browser.

### 4.2 Escrita (POST)

Pedido típico: `POST /actions/leitura_salvar.php`.

| Passo | Onde | Se falhar |
| --- | --- | --- |
| 1. Método e CSRF | `csrf_check()` | `419` e mensagem para recarregar. |
| 2. Perfil | `Auth::requireRole(['administrador','tecnico'])` | Flash de erro e `302` para o dashboard. |
| 3. Entrada | `input_int`, `input`, `input_float`, `data_valida` | Serviço lança `RuntimeException` com a regra violada. |
| 4. Regras | `LeituraService::registrar` valida data futura, período fechado, RN-01 e RN-02. | Transacção não abre ou é revertida. |
| 5. Transacção | `beginTransaction` + `INSERT leitura` + alerta/limite + `Auth::audit` + `commit`. | `rollBack` e mensagem de erro. |
| 6. Resultado | Flash de sucesso, aviso (anomalia) ou erro. | O utilizador mantém-se em `leituras.php`. |
| 7. Redireccionamento | `302` para `leituras.php` (padrão POST-Redirect-GET). | Evita reenvio ao actualizar a página. |

O serviço devolve um array com `id`, `anomala`, `consumo` e `mensagem`; a action não
calcula nada. A auditoria inclui contador, data, valor, estado e consumo, e nunca
interrompe o fluxo se falhar (é registada em log).

### 4.3 Códigos e respostas

| Código | Quando | Corpo |
| --- | --- | --- |
| `200` | Página renderizada. | HTML completo. |
| `302` | Login, logout, sucesso de POST, falta de permissão. | `Location` + flash na sessão. |
| `419` | POST sem token CSRF válido. | Texto simples a pedir recarregamento. |
| `500` | Excepção não tratada. | Página de erro com detalhe apenas se `APP_DEBUG != 0`. |

Não existe página `404` personalizada; o Apache devolve a resposta padrão. É uma
lacuna cosmética, não funcional.

## 5. Implantação

![Diagrama de implantação](diagramas/12-implantacao.drawio.png)

### 5.1 Topologia

| Elemento | Imagem / origem | Porta no host | Armazenamento | Rede |
| --- | --- | --- | --- | --- |
| `app` | `php:8.3-apache` + `pdo_mysql`, `mysqli`, `bcmath` | `8080 → 80` | `./src` montado em `/var/www/html` | `sigec_net` |
| `db` | `mysql:8.0` | `3307 → 3306` | volume nomeado `sigec_db_data` em `/var/lib/mysql` | `sigec_net` |
| Browser | Máquina do utilizador | — | — | Acesso apenas a `localhost:8080` |

O browser nunca fala directamente com o MySQL. A porta `3307` existe só para
inspecção local e não faz parte do percurso da aplicação. As credenciais da base são
passadas por ambiente e o ficheiro `.env` está fora do Git; `.env.example` documenta
as chaves.

### 5.2 Arranque e ciclo de vida

1. `docker compose up -d --build` constrói a imagem da aplicação e cria os contentores.
2. O MySQL arranca primeiro; o healthcheck `mysqladmin ping` corre a cada 5 s, com
   20 s de carência e 30 tentativas.
3. Quando `db` está saudável, `app` arranca e monta `./src`. Alterações a PHP, CSS ou
   JS aparecem no browser sem rebuild.
4. Na primeira criação do volume, o MySQL executa por ordem `01-schema.sql` e
   `02-seed.sql`. Em arranques seguintes os scripts **não** voltam a correr.
5. `docker compose down` pára e remove contentores, mas preserva o volume.
6. `docker compose down -v` apaga o volume; o arranque seguinte recria esquema e seed.

O `php.ini` de desenvolvimento mostra erros, desliga OPcache e fixa
`date.timezone = Africa/Luanda`, para que datas e horas coincidam com a UI.

### 5.3 Configuração

| Variável | Default | Usada por | Nota |
| --- | --- | --- | --- |
| `APP_PORT` | `8080` | `docker-compose.yml` | Porta pública da aplicação. |
| `APP_DEBUG` | `1` | `bootstrap.php` | `1` mostra detalhe de excepção; produção deve usar `0`. |
| `DB_HOST` | `db` | `config/database.php` | Nome do serviço na rede Docker. |
| `DB_PORT` | `3306` | `config/database.php` | Porta interna do MySQL. |
| `DB_DATABASE` | `sigec` | aplicação e MySQL | Base criada no primeiro arranque. |
| `DB_USERNAME` / `DB_PASSWORD` | `sigec` / `sigec` | aplicação e MySQL | Credenciais de demonstração. |
| `MYSQL_ROOT_PASSWORD` | `root` | MySQL | Apenas para administração local. |
| `DB_PORT_HOST` | `3307` | `docker-compose.yml` | Evita colisão com MySQL instalado no host. |

### 5.4 Limites do ambiente local

- Não há TLS: o cookie `Secure` só é activado se `HTTPS` estiver presente, o que não
  acontece em `http://localhost:8080`.
- `APP_DEBUG=1` e `display_errors=On` são adequados à demonstração, não a produção.
- A porta `3307` exposta permite inspecção, mas também acesso directo à base por
  qualquer processo local.
- O volume guarda o estado; apagá-lo é a única forma de aplicar alterações ao esquema.
- O seed cria palavras-passe de demonstração conhecidas; não devem ser reutilizadas.

## 6. Decisões tecnológicas

| Decisão | Alternativas | Justificação | Compromisso |
| --- | --- | --- | --- |
| PHP 8.3 + Apache | Node, Python, Laravel | Linguagem do percurso, deployment simples e tipos modernos (`strict_types`). | Sem routing, ORM ou ecossistema de pacotes. |
| MySQL 8.0 | SQLite, PostgreSQL | Motor relacional com `CHECK`, `ENUM`, `utf8mb4` e ferramentas conhecidas. | Sem índices parciais; algumas regras ficam na aplicação. |
| PDO com prepared statements | `mysqli`, ORM | SQL explícito, parâmetros nomeados e protecção contra injecção. | Mais verboso; sem abstração de dialecto. |
| Sem Composer nem framework | Laravel, Symfony | Elimina rede e build; todo o código é legível e auditável. | Autoloader, validação e segurança são manuais. |
| Serviços estáticos | Contentor DI, injecção | Menos cerimónia para um projecto individual. | Testes unitários com duplos ficam limitados. |
| HTML renderizado no servidor | SPA React/Vue | Formulários funcionam sem JS, com menos superfície e sem API pública. | Interacções ricas exigem recarregar a página. |
| JavaScript puro | jQuery, Alpine | 154 linhas cobrem menu, filtros, confirmações e duplo envio. | Sem estado reactivo nem componentes reutilizáveis. |
| CSS próprio com variáveis | Bootstrap, Tailwind | Controlo total do idioma visual e zero CDN. | Mais CSS para manter. |
| Docker Compose com 2 serviços | MAMP/XAMPP, Kubernetes | Reproduz ambiente e isolamento com um comando. | Exige Docker e cuidados com o volume. |
| draw.io para diagramas | PlantUML, Mermaid | Editáveis, exportam PNG e não exigem servidor. | Exportação manual pelo CLI local. |

## 7. Segurança

### 7.1 Autenticação e sessão

- As palavras-passe são guardadas com `password_hash` (bcrypt por omissão em PHP 8.3)
  e verificadas com `password_verify`; o seed contém hashes, não texto simples.
- `Auth::attempt` só aceita utilizadores `ativo = 1`, regenera o ID de sessão com
  `session_regenerate_id(true)` e actualiza `ultimo_acesso`.
- O login bloqueia 5 tentativas falhadas durante 60 s, contadas na sessão. O bloqueio
  é por browser, não por conta.
- O logout limpa `$_SESSION`, destrói a sessão e expira o cookie com os mesmos
  atributos de caminho, domínio e `SameSite`.
- `Auth::user` revalida o utilizador em cada pedido; se ficou inactivo, termina a sessão.
- A auditoria registra `login` e `logout`.

| Atributo do cookie | Valor | Efeito |
| --- | --- | --- |
| Nome | `SIGECSESSID` | Evita colisão com outras aplicações PHP. |
| `lifetime` | `0` | Cookie de sessão, morre ao fechar o browser. |
| `path` | `/` | Disponível em todas as páginas. |
| `secure` | só com HTTPS | Em localhost não é enviado, porque o ambiente é HTTP. |
| `httponly` | `true` | JavaScript não lê o cookie. |
| `samesite` | `Lax` | Mitiga CSRF em navegação cross-site. |

### 7.2 CSRF

`csrf_token()` gera 32 bytes aleatórios na sessão; `csrf_field()` injecta o valor
oculto em cada formulário; `csrf_check()` compara com `hash_equals` e responde `419`
quando não coincide. O token é único por sessão e não roda a cada POST. GET e HEAD
estão isentos porque não alteram estado.

### 7.3 Autorização

| Área | Administrador | Técnico | Gestor | Consumidor | Guarda |
| --- | --- | --- | --- | --- | --- |
| Dashboard | Sim | Sim | Sim | Sim (própria unidade) | `requireLogin` + filtro |
| Unidades | Sim | Não | Não | Não | `requireRole(['administrador'])` |
| Contadores | Sim | Sim | Não | Não | `requireRole(['administrador','tecnico'])` |
| Leituras e correcções | Sim | Sim | Não | Não | `requireRole(['administrador','tecnico'])` |
| Equipamentos e manutenções | Sim | Sim | Não | Não | `requireRole(['administrador','tecnico'])` |
| Produção | Sim | Sim | Não | Não | `requireRole(['administrador','tecnico'])` |
| Períodos | Sim | Não | Sim | Não | `requireRole(['administrador','gestor'])` |
| Tarifas | Sim | Não | Sim | Não | `requireRole(['administrador','gestor'])` |
| Alertas | Sim | Sim | Sim | Sim (própria unidade) | `requireLogin` + filtro |
| Relatórios e CSV | Sim | Sim | Sim | Sim (própria unidade) | `requireLogin` + filtro |
| Auditoria | Sim | Não | Não | Não | `requireRole(['administrador'])` |
| Perfil | Sim | Sim | Sim | Sim | `requireLogin` |

A matriz é aplicada em cada página e em cada action, não apenas no menu. O menu
esconde itens sem permissão, mas um URL directo continua a ser recusado. As páginas
de leitura filtram os dados pelo `unidade_id` do consumidor; as actions de escrita
repetem o perfil exigido. A verificação com sessões reais confirmou `302` para
consumidor e técnico em `periodos.php` e `200` para gestor.

### 7.4 Dados e auditoria

- Todo o SQL usa parâmetros nomeados; não há interpolação de entrada do utilizador.
- Toda a saída passa por `e()` ou por funções de formatação que escapam (`fmt_data`).
- As operações multi-tabela (leitura + alerta, substituição de contador, fecho de
  período, tarifa, produção, manutenção) abrem transacção e revertem em excepção.
- A base reforça forma e coerência com 21 chaves estrangeiras, `CHECK` e `ENUM`.
- `Auth::audit` registra login/logout, leituras, contadores, períodos, tarifas,
  produção, manutenções, unidades, equipamentos, resolução de alertas, alteração de
  palavra-passe e exportação CSV, com autor, entidade, detalhe e IP.

### 7.5 Cabeçalhos e tratamento de erros

`bootstrap.php` envia `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`
e `Referrer-Policy: strict-origin-when-cross-origin`. O handler global registra a
excepção em `error_log` e devolve uma página legível; o detalhe técnico só aparece com
`APP_DEBUG` activo.

### 7.6 Lacunas de segurança declaradas

| Lacuna | Impacto | Mitigação prevista |
| --- | --- | --- |
| Sem HTTPS local | Credenciais viajam em claro na rede local. | Demonstração em `localhost`; produção exige proxy TLS. |
| Sem `Content-Security-Policy` | Reduz defesa em profundidade contra XSS. | CSP compatível com os estilos e scripts locais em F7. |
| Sem `Strict-Transport-Security` | Não aplicável em HTTP local. | Activado apenas com TLS. |
| Bloqueio de login por sessão | Um atacante pode rodar cookies e continuar a tentar. | Limitar por conta/IP numa versão futura. |
| Sem segundo factor | Conta comprometida dá acesso total ao perfil. | Fora do âmbito do enunciado. |
| MySQL exposto em `3307` | Acesso directo com credenciais de demonstração. | Remover a publicação de porta em produção. |
| Credenciais default no Compose | Facilita cópia acidental para produção. | `.env` obrigatório e segredos fora do repositório. |

## 8. Experiência de utilização

### 8.1 Princípios

| Princípio | Como aparece na interface |
| --- | --- |
| Linguagem de tarefa | Títulos como "Registar leitura", "Substituir contador" e "Fechar período", não nomes de tabelas. |
| Feedback imediato | Flash de sucesso, aviso ou erro após cada POST; badges de estado e contador de alertas no menu. |
| Erro acção-dependente | A mensagem indica a regra: "RN-01: a data … é anterior à última leitura". |
| Prevenção antes da correcção | Campos com defaults, limites e ajuda contextual; botão desactivado durante submissão. |
| Confirmação do irreversível | `data-confirm` em fecho de período, substituição e resolução de alertas. |
| Estados vazios úteis | "Nenhum registo corresponde ao filtro" e "Sem registos" explicam o que falta. |
| Âmbito visível | O consumidor vê apenas a sua unidade e o subtítulo di-lo. |
| Consistência | Cartões, tabelas, KPI, badges e botões repetem a mesma gramática visual. |
| Offline por desenho | Sem fontes, ícones ou scripts remotos; a demonstração não depende de Internet. |

### 8.2 Navegação

![Mapa de navegação](diagramas/13-mapa-navegacao.drawio.png)

| Perfil | Itens visíveis no menu |
| --- | --- |
| Administrador | Dashboard, Leituras, Contadores, Unidades, Períodos, Tarifas, Alertas, Equipamentos, Manutenção, Produção, Relatórios, Auditoria, Perfil. |
| Técnico | Dashboard, Leituras, Contadores, Alertas, Equipamentos, Manutenção, Produção, Relatórios, Perfil. |
| Gestor | Dashboard, Períodos, Tarifas, Alertas, Relatórios, Perfil. |
| Consumidor | Dashboard, Alertas, Relatórios, Perfil. |

O login é a única entrada; depois do login o dashboard é a âncora. Há atalhos
cruzados: Leituras → Contadores e Alertas; Períodos → Tarifas e Relatórios;
Relatórios → CSV do período. O utilizador nunca precisa de escrever um URL.

### 8.3 Responsividade e impressão

| Largura | Comportamento |
| --- | --- |
| > 1180 px | Quatro KPI por linha, layout com barra lateral fixa e duas colunas. |
| ≤ 1180 px | Grelhas de 4 passam a 2; layouts com sidebar passam a uma coluna. |
| ≤ 980 px | Barra lateral sai do ecrã e abre por botão; o conteúdo ocupa a largura toda. |
| ≤ 700 px | Todas as grelhas passam a uma coluna; subtítulo e chips da topbar escondem-se; KPI reduz. |
| Impressão | Menu, topbar, botões e acções desaparecem; cartões ficam sem sombra. |

O intervalo de 320 px a 1440 px está coberto por CSS sem scroll horizontal, como
exige `RNF-05`.

### 8.4 Acessibilidade

Implementado:

- `lang="pt"`, `meta viewport`, títulos hierárquicos e tabelas com cabeçalhos;
- `label for` em todos os campos e `aria-label` no menu e no botão de menu;
- `aria-expanded` e `aria-controls` no botão que abre a barra lateral;
- fecho do menu com `Escape` e ligação que fecha ao navegar em ecrã pequeno;
- foco visível em inputs e botões, contraste alto entre texto e fundo;
- mensagens de erro em texto, não apenas por cor.

Não verificado: leitura com leitor de ecrã, auditoria automática de contraste e
navegação completa apenas por teclado. Ficam como verificação manual em F7.

### 8.5 Tokens visuais

| Token | Valor | Uso |
| --- | --- | --- |
| `--brand` | `#0f766e` | Acções principais, links e identidade. |
| `--ink` | `#0f172a` | Texto principal e barras de topo. |
| `--bg` | `#f1f5f9` | Fundo da aplicação. |
| `--card` | `#ffffff` | Superfícies e formulários. |
| `--muted` | `#64748b` | Texto secundário e ajuda. |
| `--danger` | `#dc2626` | Erros e acções destrutivas. |
| `--warning` | `#b45309` | Anomalias e avisos. |
| `--success` | `#15803d` | Confirmações. |
| `--radius` | `16px` | Cartões e painéis. |
| `--font` | `"Segoe UI", system-ui, …` | Tipografia local, sem download. |

### 8.6 Microcopy

- "Período fechado. Não é possível inserir leituras." diz o que falhou e porquê.
- "Leitura registada como ANÓMALA. O consumo não foi calculado e o período fica
  bloqueado até à correcção." transforma um erro técnico numa tarefa.
- "Sem registos. Nenhuma produção lançada neste mês." distingue vazio de falha.
- "Dados fictícios · Projecto académico" aparece no rodapé da barra lateral.

## 9. Protótipos

![Protótipos de baixa fidelidade](diagramas/14-wireframes.drawio.png)

Os seis ecrãs usam a estrutura real: barra lateral, topbar, cartões, tabelas e botões.
A fidelidade é baixa de propósito: interessa a hierarquia e o percurso, não a cor
final. Os valores vêm do seed: o dashboard mostra Dezembro aberto com uma anomalia
e uma falha de produção; os relatórios mostram Novembro, que já está fechado.

### 9.1 Ecrãs

| Ecrã | Objectivo | Elementos principais | Regras visíveis |
| --- | --- | --- | --- |
| Login | Entrar com conta activa. | Marca, e-mail, palavra-passe, botão, erro de tentativa. | Bloqueio de 60 s após 5 falhas; a mensagem conta as tentativas. |
| Dashboard | Perceber o estado da instalação num relance. | Quatro KPI, gráfico de consumo, últimas leituras, alertas. | Consumidor vê só a sua unidade. |
| Leituras | Registar e corrigir leituras. | Formulário, filtros, histórico, acção "Corrigir". | RN-01, RN-02 e RN-04. |
| Contadores | Gerir e substituir contadores. | Tabela com estado, formulário de substituição. | RN-05 e RN-08. |
| Períodos | Levar um período de aberto a fechado. | Stepper, cartão do período, pré-visualização, botão de fecho. | RN-11 e imutabilidade do fechado. |
| Relatórios | Comparar consumo e exportar. | Selector de período, KPI, gráfico, tabela, botão CSV. | Âmbito por perfil e unidade. |

### 9.2 Percurso login → fecho de período

1. O utilizador abre `http://localhost:8080` e é levado ao **login**.
2. Introduz `admin@sigec.ao` e a palavra-passe; o servidor valida o hash e regenera
   a sessão.
3. Chega ao **dashboard**: 405 kWh no período, 370 kWh no último fechado, produção de
   139,5 kWh e 3 alertas abertos (um deles uma anomalia de consumo).
4. O menu mostra os 13 itens do administrador, incluindo **Leituras** e **Períodos**.
5. Clica em **Períodos** e vê Dezembro de 2026 no estado `aberto`, com uma anomalia e
   sem tarifa aplicada. O botão de fecho ainda não está disponível.
6. A pré-visualização mostra 405 kWh: 85 + 70 + 250 + 0 kWh. A unidade UC-04 aparece
   com 0 kWh e a marca de anomalia, porque a leitura de 08/12 (275 kWh) é inferior à
   anterior (300 kWh).
7. Em **Leituras**, o administrador encontra a leitura #14 como `anómala`, escolhe
   **Corrigir**, introduz 320 kWh e o motivo. A correcção exige um motivo (RN-04).
8. O serviço mantém a leitura antiga como `corrigida`, cria a substituta válida,
   recalcula o consumo de UC-04 para 20 kWh e resolve o alerta. O total passa a
   425 kWh; a anomalia desaparece do período.
9. De volta a **Períodos**, o administrador usa **Colocar em revisão**; o estado passa
   a `em_revisão`.
10. Com zero anomalias e a tarifa vigente de 60 Kz/kWh, usa **Fechar período** e
    confirma. O serviço grava tarifa, preço, autor e data, e cria os demonstrativos
    das quatro unidades: 425 kWh e 25 500 Kz.
11. O período passa a `fechado`; novas leituras, correcções e substituições ficam
    recusadas pela guarda de RN-08.
12. Em **Relatórios**, Novembro e Dezembro aparecem no histórico; o **CSV** do período
    respeita o mesmo âmbito e perfil.

Este percurso cumpre o check da fase: um elemento externo consegue seguir a interface
sem explicação e a arquitectura diz onde cada regra é aplicada (secção 3.3).

### 9.3 O que os protótipos não mostram

- O estado de erro completo de cada formulário (apenas o login tem exemplo).
- A versão móvel com a barra lateral fechada.
- O estado vazio de cada tabela.
- A página de perfil e a alteração de palavra-passe.
- A auditoria, que é uma tabela densa e pouco visual.

Estes casos existem na aplicação e estão descritos nas secções 8 e 11; não foram
desenhados para não repetir o mesmo padrão seis vezes.

## 10. Riscos técnicos

| Risco | Probabilidade | Impacto | Mitigação |
| --- | --- | --- | --- |
| `docker compose down -v` apaga os dados | Média | Alto | Documentar no README; repetir `up` recria esquema e seed. |
| Alterar o esquema sem migração | Média | Alto | Alterações exigem `down -v`; migrações ficam como trabalho futuro. |
| `APP_DEBUG=1` em demonstração pública | Baixa | Médio | Definir `APP_DEBUG=0` fora de localhost. |
| Porta `8080` ou `3307` ocupada | Média | Médio | Variáveis `APP_PORT` e `DB_PORT_HOST` no `.env`. |
| Contentor `db` lento no primeiro arranque | Média | Médio | Healthcheck com 30 tentativas e `depends_on: service_healthy`. |
| Regras sem trigger (RN-01, RN-06, RN-08) | Média | Médio | Serviços centralizam a guarda; F3 declara a lacuna. |
| Saída nova sem `e()` | Baixa | Alto | Revisão de código e convenção de escape em toda a saída. |
| Dependência do draw.io local para exportar PNG | Baixa | Baixo | Fontes `.drawio` versionadas; PNG só para o relatório. |
| Consumidor sem unidade associada | Baixa | Baixo | Dashboard e relatórios tratam `unidade_id` nulo como âmbito vazio. |
| Fuso horário inconsistente | Baixa | Médio | PHP e MySQL fixados em `Africa/Luanda`. |

## 11. Rastreabilidade

| Fonte | Elemento | Onde aparece em F4 |
| --- | --- | --- |
| F1 §5.3 | Matriz de acesso por perfil | §7.3 e diagrama 13 |
| F2 `RF-09` | Autenticar, terminar sessão e autorizar | §7.1 e §7.3 |
| F2 `RNF-02` | Bcrypt, cookie, regeneração e bloqueio | §7.1 |
| F2 `RNF-03` | Prepared statements, CSRF, escape e matriz | §7.2 a §7.4 |
| F2 `RNF-04` | FKs, `CHECK`, transacções e imutabilidade | §3.3 e §7.4 |
| F2 `RNF-05` | Português, sem dependências, 320–1440 px | §8.1, §8.3 e §8.5 |
| F2 `RNF-06` | Instalação Docker reprodutível | §5.1 e §5.2 |
| F2 `RNF-07` | Três camadas e regras em serviços | §3.1 a §3.3 |
| F2 `RNF-08` | Dados fictícios e `.env` fora do Git | §2, §5.3 e §8.6 |
| F3 §3 | 14 casos de uso e 6 actores | §8.2 e diagrama 13 |
| F3 §8 | Estados da leitura e do período | §9.1 e §9.2 |
| F3 §9 | Modelo físico de 13 tabelas | §3.3, §5.1 e diagrama 12 |

## 12. Lacunas, decisões e definição de pronto

### 12.1 Lacunas declaradas

1. Não há router: cada página é um ficheiro; URLs e permissões são repetidos.
2. Quatro CRUD simples escrevem fora dos serviços (ver §3.4).
3. RN-01, RN-06 e RN-08 não têm trigger nem índice parcial; dependem do serviço.
4. O bloqueio de login é por sessão, não por conta.
5. Não há CSP, HSTS nem TLS no ambiente local.
6. A acessibilidade não foi validada com leitor de ecrã.
7. A página `404` é a do Apache.
8. O esquema não tem migrações versionadas.

### 12.2 Definição de pronto (F4)

- [x] Arquitectura em três camadas documentada e ligada ao código.
- [x] Componentes, responsabilidades e dependências descritos.
- [x] Diagrama de implantação browser → Apache/PHP → MySQL.
- [x] Seis protótipos: login, dashboard, leituras, contadores, períodos e relatórios.
- [x] Princípios de usabilidade, feedback, estados vazios e responsividade.
- [x] Escolhas tecnológicas justificadas com alternativas e compromissos.
- [x] Matriz de acesso verificada em páginas e actions.
- [x] Percurso login → fecho de período demonstrável só com os protótipos.

### 12.3 Próxima fase

Com F5 e F6 já concluídas, a próxima fase é **F7 — Relatório e entrega**: compor o
PDF com o enunciado, o plano, os requisitos, a modelação, esta arquitectura, os
testes, a matriz de rastreabilidade e a declaração de uso de IA, e submeter até
18/12/2026 às 23h59. A defesa (F8) usa o percurso da secção 9.2 como guião.
