# SIGEC — Sistema de Gestão de Energia Comunitária

Aplicação web para gestão de uma instalação solar partilhada: unidades consumidoras,
contadores (incluindo substituição), leituras, cálculo de consumos, alertas de anomalia,
períodos de facturação simulada, tarifas, equipamentos, manutenções e produção diária.

Projecto académico da disciplina **Engenharia e Análise de Software II** (Projecto 07).
Todos os dados são fictícios.

## Stack

- **PHP 8.3** (Apache) — servidor e lógica de negócio
- **HTML5 + CSS3** — interface responsiva, sem frameworks externos
- **JavaScript** — interacções de interface (menu, filtros, confirmações, datas)
- **MySQL 8.0** — persistência

## Arranque rápido

Pré-requisitos: Docker Desktop (ou Docker Engine + Compose).

```bash
docker compose up -d --build
```

- Aplicação: <http://localhost:8080>
- MySQL: `localhost:3307` (utilizador `sigec`, palavra-passe `sigec`)

Na primeira execução, o contentor `db` importa automaticamente:

1. `database/01-schema.sql` — esquema completo (tabelas, chaves, restrições)
2. `database/02-seed.sql` — dados de demonstração

### Credenciais de demonstração

| Perfil | E-mail | Palavra-passe |
| --- | --- | --- |
| Administrador | `admin@sigec.ao` | `Admin@123` |
| Técnico | `tecnico@sigec.ao` | `Tecnico@123` |
| Gestor financeiro | `gestor@sigec.ao` | `Gestor@123` |
| Consumidor (UC-01) | `consumidor@sigec.ao` | `Consumidor@123` |

## Comandos úteis

```bash
# Estado dos serviços
docker compose ps

# Logs
docker compose logs -f app
docker compose logs -f db

# Parar
docker compose down

# Reset total da base de dados (apaga o volume e reimporta o seed)
docker compose down -v
docker compose up -d --build

# Consola MySQL
docker compose exec db mysql -u sigec -psigec sigec

# Versão de PHP e extensões
docker compose exec app php -v
docker compose exec app php -m
```

## Recarregamento imediato

O serviço `app` monta `./src` em `/var/www/html` (bind mount) e o OPcache está desligado
em desenvolvimento (`docker/php.ini`). Qualquer alteração a ficheiros PHP/CSS/JS é
reflectida ao recarregar o browser, **sem rebuild**.

Apenas alterações ao `Dockerfile`, `docker/php.ini` ou `docker-compose.yml` exigem:

```bash
docker compose up -d --build
```

## Funcionalidades

### Fluxos essenciais do MVP

1. **Registar leitura e calcular consumo** — diferença face à última leitura válida do
   contador; validação de data (RN-01) e bloqueio de consumo negativo (RN-02).
2. **Substituir contador** — leitura final do antigo + leitura inicial do novo, mantendo a
   cadeia (RN-05); o consumo do período soma os dois troços.
3. **Detectar e corrigir anomalia** — alerta automático, cálculo bloqueado e correcção
   auditada com motivo, preservando o valor anterior (RN-04).
4. **Fechar período e gerar demonstrativo** — ciclo `aberto → em_revisão → fechado`,
   bloqueio com anomalias e snapshot da tarifa (RN-03).

### Módulos

| Módulo | Descrição | Perfis |
| --- | --- | --- |
| Dashboard | Indicadores do período, últimas leituras e alertas | Todos |
| Leituras | Registo, histórico, filtros e correcção auditada | Admin, técnico |
| Contadores | Cadastro, substituição e cadeia de medição | Admin, técnico |
| Unidades | Cadastro de unidades consumidoras | Admin |
| Períodos | Criação, pré-visualização, revisão e fecho | Admin, gestor |
| Tarifas | Preço por kWh e vigência | Admin, gestor |
| Alertas | Anomalias, consumo excessivo, produção e manutenção | Todos (consumidor vê a sua unidade) |
| Equipamentos | Painéis, inversores, baterias e outros | Admin, técnico |
| Manutenções | Preventivas/correctivas, custos e estados | Admin, técnico |
| Produção | Produção solar diária e indisponibilidades | Admin, técnico |
| Relatórios | Consumo por período, histórico, CSV e impressão | Todos (consumidor limitado à sua unidade) |
| Auditoria | Registo imutável das operações | Admin |
| Perfil | Dados da conta e alteração de palavra-passe | Todos |

## Validação

A suite de testes funcional e os testes negativos estão documentados em
[`docs/05-testes.md`](docs/05-testes.md), com os resultados obtidos sobre a base demo.

Resumo:

- 4 perfis autenticam e só acedem às páginas permitidas.
- Cenário 6.7 confirmado: **UC-03 = 250 kWh** (130 + 120), sem consumo negativo.
- Leitura retroactiva rejeitada (RN-01) e leitura inferior gera anomalia (RN-02).
- Correcção auditada preserva o valor anterior (RN-04) e resolve o alerta.
- Fecho bloqueado com anomalias e tarifa congelada no fecho (RN-03).

## Regras de negócio implementadas

| Regra | Implementação |
| --- | --- |
| **RN-01** | A data de uma leitura não pode ser anterior à última leitura do contador (`LeituraService::registrar`). |
| **RN-02** | Leitura inferior à anterior é registada como `anomala`, sem consumo e com alerta; nunca gera crédito. |
| **RN-03** | No fecho grava-se `tarifa_id` e `preco_kwh_aplicado`; períodos fechados são imutáveis. |
| **RN-04** | Correcção cria nova leitura ligada à original (`corrigida_de_id`), com `motivo_correcao`; tudo auditado. |
| **RN-05** | Substituição regista leitura final do antigo e inicial do novo, ligando `contador_anterior_id`. |

## Cenário de aceitação (6.7)

A base de demonstração contém o cenário de troca de contador da **UC-03**:

- Contador antigo `M-003A`, leitura inicial 4900 kWh.
- Última leitura antes de Dezembro: 5100 kWh (30/11/2026).
- Leitura final: 5230 kWh (06/12/2026) → troço de **130 kWh**.
- Contador novo `M-003B`, leitura inicial 0 kWh.
- Leitura de Dezembro: 120 kWh → troço de **120 kWh**.

**Consumo de Dezembro = 130 + 120 = 250 kWh**, sem consumo negativo.

Para verificar: entrar como administrador, abrir **Períodos → 2026-12 → Abrir**.
A linha da UC-03 mostra 250,00 kWh e os dois troços em «Troços».

A UC-04 contém uma leitura anómala (275 kWh < 300 kWh) para demonstrar o EX-02:

- O consumo fica bloqueado e é criado um alerta de severidade alta.
- O fecho do período é recusado enquanto a anomalia existir.
- A correcção (`Leituras → Corrigir`) exige motivo e resolve o alerta.

## Estrutura

```text
SIGEC/
├── docker-compose.yml          # services app e db
├── Dockerfile                  # PHP 8.3 + Apache + extensões
├── docker/php.ini              # configuração de desenvolvimento
├── .env / .env.example         # portas e credenciais
├── database/
│   ├── 01-schema.sql           # esquema MySQL
│   └── 02-seed.sql             # dados fictícios
├── docs/
│   ├── enunciado-extraido.md   # texto integral do enunciado
│   ├── 01-plano.md             # âmbito, actores, riscos e MVP
│   ├── 02-requisitos.md        # RF, RNF, RN, UC, US e rastreabilidade
│   ├── 03-modelacao.md         # UML, modelo lógico/físico e rastreabilidade
│   ├── 04-arquitectura.md      # camadas, implantação, segurança e UX
│   ├── diagramas/              # fontes .drawio + PNG exportados
│   ├── cronograma.md           # plano por fases com checkpoints
│   └── 05-testes.md            # testes executados e evidências
└── src/
    ├── bootstrap.php           # autoload, sessão, BD e erros
    ├── app/
    │   ├── Database.php        # PDO singleton e helpers
    │   ├── Auth.php            # login, perfis e auditoria
    │   ├── Helpers.php         # escaping, CSRF, formatação
    │   └── Services/           # regras de negócio
    ├── config/database.php     # configuração via variáveis de ambiente
    ├── includes/               # header e footer partilhados
    ├── assets/css|js/          # interface
    ├── actions/                # endpoints POST e exportações
    └── *.php                   # páginas (login, dashboard, módulos)
```

## Segurança aplicada

- PDO com **prepared statements** em todas as consultas (`ATTR_EMULATE_PREPARES = false`).
- **Escaping** de toda a saída HTML (`e()` / `htmlspecialchars`).
- **CSRF** em todos os formulários POST (`csrf_field()` + `csrf_check()`).
- Sessão com cookie `HttpOnly`, `SameSite=Lax` e regeneração de ID no login.
- **Autorização por perfil** (`Auth::requireRole`) em cada módulo e acção.
- *Rate limiting* simples no login (5 tentativas → 60 s de bloqueio).
- **Auditoria** de operações críticas com utilizador, entidade, detalhe e IP.
- Cabeçalhos `X-Content-Type-Options`, `X-Frame-Options` e `Referrer-Policy`.

## Notas

- O ambiente é de **desenvolvimento**: `APP_DEBUG=1` mostra detalhes de erro e o OPcache
  está desligado. Para produção, definir `APP_DEBUG=0`, activar OPcache e alterar as
  credenciais em `.env`.
- A base de dados só é inicializada quando o volume `sigec_db_data` está vazio.
  Use `docker compose down -v` para voltar ao estado inicial.
- Os dados, tarifas e consumos são **fictícios**, destinados exclusivamente à demonstração
  académica.
