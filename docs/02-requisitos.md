# Especificação de Requisitos — SIGEC

**Projecto:** 07 — Sistema de Gestão de Energia Comunitária e Consumo Inteligente
**Disciplina:** Engenharia e Análise de Software II
**Instituição:** Instituto Superior Politécnico Metropolitano de Angola
**Versão:** 1.0
**Data:** 13 de Dezembro de 2026
**Fase:** F2 — Levantamento e especificação de requisitos (M2)
**Fontes:** `docs/enunciado-extraido.md`, `docs/01-plano.md`, `database/01-schema.sql`, `src/` e `docs/05-testes.md`

---

## 1. Convenções

### 1.1 Identificadores estáveis

| Prefixo | Significado | Exemplo |
| --- | --- | --- |
| `RF-xx` | Requisito funcional | `RF-03` |
| `RNF-xx` | Requisito não funcional | `RNF-02` |
| `RN-xx` | Regra de negócio | `RN-05` |
| `UC-xx` | Caso de uso | `UC-11` |
| `US-xx` | História de utilizador | `US-03` |
| `CA-xx.y` | Critério de aceitação | `CA-04.2` |
| `T-xx` | Teste executado | `T-03` |
| `EX-xx` | Situação excepcional do enunciado | `EX-01` |

Os identificadores são estáveis: não são reutilizados nem renumerados. A numeração
`RF-01` a `RF-08`, `RN-01` a `RN-05` e `EX-01`/`EX-02` vem do enunciado; `RF-09` a
`RF-12` e `RN-06` a `RN-11` são extensões justificadas pela equipa.

### 1.2 Prioridades

| Prioridade | Critério |
| --- | --- |
| **Essencial** | Sem isto o MVP não cumpre o enunciado nem o cenário 6.7. |
| **Importante** | Necessário para o sistema ser útil no dia a dia, mas não bloqueia o MVP. |
| **Desejável** | Acrescenta valor e já está implementado; pode ser reduzido em caso de prazo. |

### 1.3 Rastreabilidade

Cada regra de negócio tem pelo menos um requisito, um caso de uso, uma entidade do
modelo e uma evidência de teste. A matriz da secção 8 é a fonte única para o relatório.
Quando não existe teste automatizado, a evidência é indicada como manual ou planeada,
sem a apresentar como executada.

---

## 2. Actores e casos de uso

### 2.1 Actores

| Código | Actor | Descrição |
| --- | --- | --- |
| `ADM` | Administrador da instalação | Gere cadastro, limites, utilizadores e auditoria. |
| `TEC` | Técnico | Regista leituras, substituições, produção e manutenções. |
| `GES` | Gestor financeiro | Define tarifas, gere períodos e fecha o ciclo simulado. |
| `CON` | Utilizador da unidade consumidora | Consulta consumo, alertas e demonstrativos da sua unidade. |
| `SIS` | Sistema | Executa cálculos, validações e geração automática de alertas. |

### 2.2 Catálogo de casos de uso

| UC | Nome | Actores | RF | Fluxo MVP |
| --- | --- | --- | --- | --- |
| `UC-01` | Autenticar e terminar sessão | ADM, TEC, GES, CON | RF-09 | — |
| `UC-02` | Consultar dashboard | ADM, TEC, GES, CON | RF-08, RF-09 | — |
| `UC-03` | Gerir unidades e contadores | ADM, TEC (consulta) | RF-01 | — |
| `UC-04` | Substituir contador | ADM, TEC | RF-01, RF-10 | F-B |
| `UC-05` | Registar leitura e calcular consumo | ADM, TEC | RF-02, RF-03 | F-A |
| `UC-06` | Corrigir leitura anómala | ADM, TEC | RF-02, RF-11 | F-C |
| `UC-07` | Definir limites e consultar alertas | ADM (define), todos (consultam) | RF-04 | F-C |
| `UC-08` | Gerir equipamentos e manutenções | ADM, TEC | RF-01, RF-06 | — |
| `UC-09` | Registar produção e indisponibilidades | ADM, TEC | RF-05 | — |
| `UC-10` | Gerir períodos e tarifas | GES, ADM | RF-07 | F-D |
| `UC-11` | Fechar período e gerar demonstrativos | GES, ADM | RF-03, RF-07 | F-D |
| `UC-12` | Consultar relatórios e exportar CSV | Todos, com restrição por unidade | RF-08 | F-D |
| `UC-13` | Consultar auditoria | ADM | RF-11 | — |
| `UC-14` | Gerir perfil e palavra-passe | Todos | RF-12 | — |

### 2.3 Casos de uso do MVP

Os quatro fluxos essenciais do enunciado (6.8) correspondem a `UC-05`, `UC-04`,
`UC-06`/`UC-07` e `UC-11`.

#### UC-04 — Substituir contador

| Campo | Descrição |
| --- | --- |
| **Actores** | Técnico ou administrador |
| **Pré-condições** | Contador antigo activo, associado a uma unidade; período de substituição não fechado. |
| **Pós-condições** | Contador antigo `substituido` com data de remoção; novo contador `ativo` com `contador_anterior_id`; leitura final do antigo registada; leitura inicial do novo registada. |
| **Fluxo principal** | 1. Seleccionar contador antigo e data. 2. Indicar leitura final e número de série do novo. 3. Indicar leitura inicial do novo. 4. Sistema valida RN-02 e RN-05. 5. Sistema grava a cadeia numa transacção. 6. Sistema mostra o consumo dos dois troços. |
| **Fluxos alternativos** | Leitura final inferior à última leitura: rejeitar (RN-02). Data anterior à última leitura: rejeitar. Período fechado: rejeitar. Série duplicada: rejeitar. |
| **Regras** | RN-02, RN-05, RN-08 |

#### UC-05 — Registar leitura e calcular consumo

| Campo | Descrição |
| --- | --- |
| **Actores** | Técnico ou administrador |
| **Pré-condições** | Contador activo; data dentro do período permitido. |
| **Pós-condições** | Leitura gravada como `valida` com consumo calculado, ou `anomala` sem consumo e com alerta; consumo excessivo gera alerta. |
| **Fluxo principal** | 1. Escolher contador. 2. Indicar data e valor. 3. Validar data, valor e sequência (RN-01). 4. Calcular diferença face à leitura anterior (RN-02). 5. Verificar limite (RN-09). 6. Gravar e auditar. |
| **Fluxos alternativos** | Data retroactiva sem correcção: rejeitar (T-04). Valor inferior: gravar como `anomala`, alerta alto, consumo nulo (T-05). Data futura: rejeitar. Período fechado: rejeitar (RN-08). |
| **Regras** | RN-01, RN-02, RN-08, RN-09 |

#### UC-06 — Corrigir leitura anómala

| Campo | Descrição |
| --- | --- |
| **Actores** | Técnico ou administrador |
| **Pré-condições** | Leitura existente e não corrigida; período não fechado; motivo indicado. |
| **Pós-condições** | Original marcada `corrigida`; nova leitura `valida` com `corrigida_de_id` e motivo; alertas associados resolvidos; consumo da leitura seguinte recalculado. |
| **Fluxo principal** | 1. Abrir leitura anómala. 2. Introduzir valor corrigido e motivo. 3. Validar coerência com leitura anterior e seguinte. 4. Gravar nova leitura e preservar a original. 5. Resolver alerta e auditar. |
| **Fluxos alternativos** | Valor ainda inferior à leitura anterior: rejeitar. Valor superior à leitura seguinte: rejeitar. Motivo vazio: rejeitar (RN-04). Período fechado: rejeitar. |
| **Regras** | RN-01, RN-02, RN-04, RN-08 |

#### UC-11 — Fechar período e gerar demonstrativos

| Campo | Descrição |
| --- | --- |
| **Actores** | Gestor financeiro ou administrador |
| **Pré-condições** | Período em `em_revisao`; zero leituras anómalas no intervalo; tarifa vigente no fim do período. |
| **Pós-condições** | Período `fechado` com `tarifa_id`, `preco_kwh_aplicado`, `fechado_em` e `fechado_por`; um demonstrativo por unidade com leituras; valores congelados. |
| **Fluxo principal** | 1. Pré-visualizar consumos. 2. Passar a `em_revisao`. 3. Fechar. 4. Sistema valida anomalias e tarifa. 5. Sistema calcula e grava demonstrativos. 6. Sistema apresenta o resumo. |
| **Fluxos alternativos** | Período não está em revisão: rejeitar. Anomalias por resolver: rejeitar com contagem. Sem tarifa vigente: rejeitar. Sem leituras válidas: rejeitar. |
| **Regras** | RN-03, RN-07, RN-08, RN-11 |

---

## 3. Requisitos funcionais

### 3.1 Resumo

| RF | Nome | Prioridade | UC | RN | Estado |
| --- | --- | --- | --- | --- | --- |
| `RF-01` | Cadastrar e gerir unidades, contadores e equipamentos | Essencial | UC-03, UC-08 | RN-06 | Implementado |
| `RF-02` | Registar leituras e validar sequência temporal e numérica | Essencial | UC-05, UC-06 | RN-01, RN-02, RN-04 | Implementado |
| `RF-03` | Calcular consumo por diferença entre leituras válidas | Essencial | UC-05, UC-11 | RN-02, RN-05 | Implementado |
| `RF-04` | Definir limites e gerar alertas de consumo anómalo | Importante | UC-07 | RN-09 | Implementado |
| `RF-05` | Registar produção simulada e indisponibilidades | Desejável | UC-09 | RN-10 | Implementado |
| `RF-06` | Gerir ocorrências de manutenção | Importante | UC-08 | — | Implementado |
| `RF-07` | Simular tarifários, períodos e demonstrativos | Importante | UC-10, UC-11 | RN-03, RN-07, RN-08, RN-11 | Implementado |
| `RF-08` | Apresentar relatórios mensais, comparações e CSV | Importante | UC-02, UC-12 | RN-03 | Implementado |
| `RF-09` | Autenticar, terminar sessão e autorizar por perfil | Essencial | UC-01, UC-02 | — | Implementado |
| `RF-10` | Substituir contador preservando a cadeia de medição | Essencial | UC-04 | RN-02, RN-05, RN-08 | Implementado |
| `RF-11` | Corrigir leituras com auditoria e consultar operações | Essencial | UC-06, UC-13 | RN-04, RN-08 | Implementado |
| `RF-12` | Gerir o perfil e alterar a palavra-passe | Desejável | UC-14 | — | Implementado |

### 3.2 Detalhe dos requisitos funcionais

#### RF-01 — Cadastrar e gerir unidades, contadores e equipamentos

**Descrição:** o administrador cria e actualiza unidades consumidoras, contadores e
equipamentos; o técnico consulta contadores e gere equipamentos. Cada contador pertence
a uma unidade e a uma janela temporal.

**Critérios de aceitação**

- `CA-01.1` Uma unidade tem código único e designação não vazia.
- `CA-01.2` Não é possível criar um segundo contador `ativo` na mesma unidade; a mensagem indica a operação «Substituir contador» (RN-06).
- `CA-01.3` O número de série do contador é único e não excede 60 caracteres.
- `CA-01.4` A data de instalação não pode ser futura e a leitura inicial não pode ser negativa.
- `CA-01.5` Um equipamento tem tipo (`painel`, `inversor`, `bateria`, `outro`) e estado (`operacional`, `avariado`, `manutencao`, `inativo`).

**Evidência:** `src/actions/unidade_salvar.php`, `src/actions/contador_criar.php`,
`src/actions/equipamento_salvar.php`, `src/app/Services/ContadorService.php`, T-09.

#### RF-02 — Registar leituras e validar sequência

**Descrição:** o técnico registra uma leitura com data, valor e observação. O sistema
valida data, valor e ordem cronológica antes de gravar.

**Critérios de aceitação**

- `CA-02.1` A data não pode ser futura nem anterior à instalação do contador.
- `CA-02.2` A data não pode ser anterior à última leitura do contador; a mensagem referencia RN-01 (T-04).
- `CA-02.3` O valor não pode ser negativo.
- `CA-02.4` Uma leitura inferior à anterior é gravada como `anomala` e gera alerta `consumo_negativo` de severidade alta (T-05).
- `CA-02.5` Não é possível inserir leituras em período fechado.
- `CA-02.6` Uma correcção exige valor coerente e motivo não vazio (T-06).

**Evidência:** `src/app/Services/LeituraService.php`, `src/actions/leitura_salvar.php`,
`src/actions/leitura_corrigir.php`, T-02, T-04, T-05, T-06.

#### RF-03 — Calcular consumo por diferença entre leituras válidas

**Descrição:** o consumo de um contador num intervalo é a diferença entre a última
leitura válida do intervalo e a base (leitura anterior ao início ou leitura inicial do
contador). O consumo da unidade soma os troços de todos os contadores que estiveram
activos no período.

**Formalização**

Para cada contador `c` activo no período `P`:

```text
C_c(P) = L_c(fim) - B_c(início)
B_c(início) = última leitura válida antes de P, ou leitura_inicial de c
C_u(P) = Σ max(0, C_c(P)) para todos os c da unidade u
```

`max(0, ·)` implementa RN-02: um troço negativo nunca reduz o total nem gera crédito;
é sinalizado como anomalia e o fecho é bloqueado enquanto não for corrigido.

**Critérios de aceitação**

- `CA-03.1` A pré-visualização do período mostra base, leitura final, troço e total por unidade.
- `CA-03.2` O cenário 6.7 devolve `(5230 − 5100) + (120 − 0) = 250 kWh` (T-03).
- `CA-03.3` Não existe consumo negativo apresentado como valor a pagar.
- `CA-03.4` O demonstrativo grava `consumo_kwh`, `preco_kwh` e `valor` com duas casas decimais.
- `CA-03.5` Os consumos são reprodutíveis: repetir a pré-visualização com os mesmos dados devolve o mesmo resultado.

**Evidência:** `src/app/Services/ConsumoService.php`, `docs/05-testes.md` §2, T-02, T-03.

#### RF-04 — Definir limites e gerar alertas

**Descrição:** o administrador define um limite global ou por unidade. Ao registar uma
leitura, o sistema compara o consumo com o limite aplicável e cria alerta se o exceder.

**Critérios de aceitação**

- `CA-04.1` O limite tem valor positivo e pode ser global (`unidade_id` nulo) ou específico.
- `CA-04.2` Um limite específico prevalece sobre o global.
- `CA-04.3` Consumo acima do limite gera alerta `consumo_excessivo` de severidade média, associado à leitura.
- `CA-04.4` Um consumo igual ou inferior ao limite não gera alerta.
- `CA-04.5` Alertas podem ser consultados por perfil e resolvidos com registo de quem resolveu.

**Evidência:** `src/alertas.php`, `src/actions/alerta_resolver.php`,
`LeituraService::verificarLimite`, T-05, T-10.

#### RF-05 — Registar produção simulada e indisponibilidades

**Descrição:** o técnico registra a energia solar produzida por dia. Um dia sem produção
exige motivo e abre alerta de falha; repor a produção resolve o alerta.

**Critérios de aceitação**

- `CA-05.1` Energia produzida não pode ser negativa; a data não pode ser futura.
- `CA-05.2` Registar indisponibilidade exige motivo e grava energia zero.
- `CA-05.3` A indisponibilidade cria alerta `falha_producao` com a data na mensagem.
- `CA-05.4` Repor produção no mesmo dia actualiza o registo e resolve o alerta (T-10).

**Evidência:** `src/app/Services/ProducaoService.php`, `src/actions/producao_salvar.php`, T-10.

#### RF-06 — Gerir ocorrências de manutenção

**Descrição:** o técnico abre manutenções preventivas ou correctivas sobre equipamentos,
actualiza o estado e conclui com data e custo.

**Critérios de aceitação**

- `CA-06.1` A manutenção referencia um equipamento existente e tem tipo `preventiva` ou `corretiva`.
- `CA-06.2` O ciclo é `aberta → em_curso → concluida`, sem saltos.
- `CA-06.3` A conclusão regista a data do dia e um custo não negativo, quando indicado.
- `CA-06.4` Ao concluir, o equipamento é reposto como `operacional` (T-09).

**Evidência:** `src/app/Services/ManutencaoService.php`, `src/actions/manutencao_*.php`, T-09.

#### RF-07 — Simular tarifários, períodos e demonstrativos

**Descrição:** o gestor cria períodos mensais não sobrepostos, define tarifas com
vigência e fecha o período para gerar demonstrativos simulados, sem factura real.

**Critérios de aceitação**

- `CA-07.1` A referência do período é única e as datas são coerentes.
- `CA-07.2` Dois períodos não podem sobrepor-se (RN-07).
- `CA-07.3` O fecho exige estado `em_revisao`, zero anomalias e tarifa vigente (RN-11).
- `CA-07.4` O fecho grava a tarifa e o preço por kWh aplicados (RN-03).
- `CA-07.5` É gerado um demonstrativo por unidade com leituras válidas no período.
- `CA-07.6` Alterar ou criar tarifas depois do fecho não altera o período (T-07).

**Evidência:** `src/app/Services/PeriodoService.php`, `src/actions/periodo_*.php`, `src/actions/tarifa_*.php`, T-07.

#### RF-08 — Relatórios mensais, comparações e CSV

**Descrição:** o sistema apresenta relatórios por período, histórico e comparação entre
unidades, com exportação CSV e impressão. O consumidor vê apenas a sua unidade.

**Critérios de aceitação**

- `CA-08.1` O relatório lista unidade, consumo, preço e valor por período.
- `CA-08.2` O consumidor só acede aos dados da unidade associada à sua conta.
- `CA-08.3` O CSV usa `;` como separador, vírgula decimal e BOM UTF-8 para abrir no Excel (T-08).
- `CA-08.4` O CSV não expõe dados de outras unidades ao consumidor.
- `CA-08.5` O dashboard resume consumo do mês, alertas e estado dos períodos.

**Evidência:** `src/relatorios.php`, `src/actions/relatorio_csv.php`, `src/dashboard.php`, T-08.

#### RF-09 — Autenticar, terminar sessão e autorizar por perfil

**Descrição:** o acesso exige login com e-mail e palavra-passe. A sessão é regenerada no
login e cada página e acção verifica o perfil autorizado.

**Critérios de aceitação**

- `CA-09.1` Credenciais válidas criam sessão e redireccionam para o dashboard.
- `CA-09.2` Credenciais inválidas não revelam se o e-mail existe.
- `CA-09.3` Após 5 falhas consecutivas, o login bloqueia 60 segundos.
- `CA-09.4` Página sem sessão redirecciona para o login (T-01; secção 3 dos testes).
- `CA-09.5` Perfil sem permissão recebe `302` e não vê o conteúdo (T-01).
- `CA-09.6` O logout destrói a sessão e é auditado.

**Evidência:** `src/app/Auth.php`, `src/login.php`, `src/logout.php`, `src/includes/header.php`, T-01, `docs/05-testes.md` §3.

#### RF-10 — Substituir contador preservando a cadeia

**Descrição:** na substituição, o sistema encerra o contador antigo com leitura final e
cria o novo com leitura inicial, ligando-o ao anterior. O consumo do período soma os
dois troços.

**Critérios de aceitação**

- `CA-10.1` A leitura final do antigo é igual ou superior à última leitura (RN-02).
- `CA-10.2` A leitura inicial do novo é não negativa e o número de série é novo.
- `CA-10.3` O novo contador guarda `contador_anterior_id` (RN-05).
- `CA-10.4` A operação é transaccional: ou grava leitura, remoção e novo contador, ou nada.
- `CA-10.5` O cenário 6.7 fica consultável nos dois contadores e soma 250 kWh (T-03).
- `CA-10.6` A substituição é recusada em período fechado (RN-08).

**Evidência:** `src/app/Services/ContadorService.php`, `src/actions/contador_substituir.php`, T-03.

#### RF-11 — Corrigir leituras com auditoria e consultar operações

**Descrição:** uma leitura anómala é corrigida sem apagar o original. A nova leitura
referencia a anterior, guarda o motivo e o valor antigo permanece consultável. As
operações críticas ficam na auditoria.

**Critérios de aceitação**

- `CA-11.1` O motivo é obrigatório (RN-04).
- `CA-11.2` A leitura original passa a `corrigida`; a nova é `valida` com `corrigida_de_id`.
- `CA-11.3` O valor anterior e o motivo ficam visíveis no histórico.
- `CA-11.4` O alerta associado é resolvido e o consumo seguinte é recalculado (T-06).
- `CA-11.5` A auditoria registra utilizador, acção, entidade, detalhe e IP.
- `CA-11.6` Apenas o administrador consulta a página de auditoria (T-01).

**Evidência:** `LeituraService::corrigir`, `src/auditoria.php`, `Auth::audit`, T-06.

#### RF-12 — Gerir o perfil e alterar a palavra-passe

**Descrição:** qualquer utilizador autenticado consulta os seus dados e altera a
palavra-passe, confirmando a actual.

**Critérios de aceitação**

- `CA-12.1` A alteração exige a palavra-passe actual correcta.
- `CA-12.2` A nova palavra-passe tem pelo menos 8 caracteres.
- `CA-12.3` A nova palavra-passe é gravada com `password_hash` (bcrypt), nunca em texto simples.
- `CA-12.4` A alteração é auditada e a sessão continua válida.

**Evidência:** `src/perfil.php`, `src/actions/perfil_senha.php`, verificação manual.

---

## 4. Requisitos não funcionais

| RNF | Categoria | Requisito mensurável | Verificação | Estado |
| --- | --- | --- | --- | --- |
| `RNF-01` | Desempenho | Com os dados demo (4 unidades, 14 leituras), qualquer página responde em ≤ 2 s e o p95 das consultas SQL é ≤ 300 ms em ambiente local. | `curl -w '%{time_total}'` em todas as páginas; `EXPLAIN` nas consultas de relatório. | A medir em F7 |
| `RNF-02` | Segurança de autenticação | 100% das palavras-passe em bcrypt; sessão com `HttpOnly` e `SameSite=Lax`; regeneração de ID no login; bloqueio de 5 tentativas durante 60 s. | Inspecção de `Auth.php`, `bootstrap.php` e `login.php`; T-01. | Implementado |
| `RNF-03` | Segurança de dados | 100% das consultas com prepared statements; 100% dos POST com token CSRF; toda a saída HTML escapada; matriz de acesso de F1 aplicada em cada página. | Revisão de código, T-01 e POST sem token (secção 3 de `docs/05-testes.md`). | Implementado |
| `RNF-04` | Integridade | Todas as relações com chave estrangeira; `CHECK` em valores e datas; operações multi-tabela em transacção; zero registos órfãos; períodos fechados imutáveis. | `SHOW CREATE TABLE`, consultas de órfãos, T-03, T-07. | Implementado |
| `RNF-05` | Usabilidade | Interface em português de Angola, sem dependências externas, utilizável entre 320 px e 1440 px sem scroll horizontal; erros de negócio indicam a regra violada quando aplicável (RN-01, RN-02, RN-04). | Inspecção em 360×640, 768×1024 e 1440×900; revisão de mensagens. | Implementado |
| `RNF-06` | Portabilidade e reprodutibilidade | Instalação limpa com `docker compose up -d --build` em ≤ 3 min, com `app` e `db` saudáveis e seed automático. | Cronometrar `down -v` + `up` numa máquina limpa em 17/12. | Implementado, tempo a confirmar |
| `RNF-07` | Manutenibilidade | Arquitectura em 3 camadas; regras de negócio isoladas em `src/app/Services/`; zero erros de sintaxe; zero `Warning`/`Deprecated` nas páginas; sem framework externo. | `php -l` em todos os ficheiros, greps de warnings e suite T-01…T-10. | Implementado |
| `RNF-08` | Privacidade e dados fictícios | 100% dos dados, tarifas e utilizadores são fictícios; nenhuma chamada a serviços externos ou sensores; `.env` fora do Git. | Inspecção do repositório e do seed; `git check-ignore .env`. | Implementado |

### 4.1 Justificação dos valores

- **2 s / 300 ms** são folgados para o volume demo e suficientes para provar que o
  cálculo não é exponencial.
- **bcrypt** é o algoritmo usado por `password_hash` com `PASSWORD_BCRYPT`, sem custo
  personalizado, adequado a uma demonstração local.
- **320 px** cobre telemóveis correntes; **1440 px** cobre portáteis e monitores da sala.
- **3 min** é o limite para uma instalação Docker aceitável numa máquina de laboratório.

---

## 5. Regras de negócio

### 5.1 Regras do enunciado

#### RN-01 — Sequência temporal das leituras

Uma leitura não pode ter data anterior à leitura precedente do mesmo contador sem
correcção auditada.

```text
Para leituras i-1 e i do contador c, com i-1 anterior a i:
d_i ≥ d_{i-1}
```

Numa correcção, a data mantém-se e o valor tem de respeitar a leitura anterior e a
seguinte:

```text
v_anterior ≤ v_corrigido ≤ v_seguinte
```

**Implementação:** `LeituraService::registrar` e `LeituraService::corrigir`.
**Teste:** T-04 (rejeição de data retroactiva), T-06 (correcção coerente).

#### RN-02 — Consumo negativo é anomalia

Um consumo negativo é tratado como anomalia, nunca como crédito automático.

```text
Se v_i < v_{i-1}:
  estado_i = anomala
  C_i = null
  alerta(consumo_negativo, alta)
```

**Implementação:** `LeituraService::registrar`, `ConsumoService::consumoUnidadePeriodo`
(soma apenas troços não negativos e sinaliza `negativo`).
**Teste:** T-05.

#### RN-03 — Tarifa não recalcula períodos fechados

Uma alteração de tarifa não recalcula períodos já fechados.

```text
Se P.estado = fechado:
  P.preco_kwh_aplicado = preço da tarifa vigente no fim de P
  P.preco_kwh_aplicado é imutável
```

**Implementação:** `PeriodoService::fechar` grava `tarifa_id` e `preco_kwh_aplicado`;
`ConsumoService` usa o snapshot para períodos fechados.
**Teste:** T-07.

#### RN-04 — Correcção auditada

As correcções de leituras mantêm o valor anterior e o motivo.

```text
Leitura original: estado = corrigida
Nova leitura: estado = valida, corrigida_de_id = original, motivo ≠ vazio
```

O valor anterior permanece na linha original; nada é apagado.
**Implementação:** `LeituraService::corrigir`, tabela `auditoria`.
**Teste:** T-06.

#### RN-05 — Substituição de contador

Na substituição de contador regista-se a leitura final do antigo e a inicial do novo.

```text
L_final(antigo) ≥ última leitura do antigo
L_inicial(novo) ≥ 0
novo.contador_anterior_id = antigo.id
C_período = max(0, L_final(antigo) − B(antigo)) + max(0, L_final(novo) − L_inicial(novo))
```

**Implementação:** `ContadorService::substituir`.
**Teste:** T-03, cenário 6.7.

### 5.2 Regras derivadas

| RN | Regra | Fundamento | Implementação | Teste |
| --- | --- | --- | --- | --- |
| `RN-06` | Cada unidade tem no máximo um contador `ativo`. | Evita leituras concorrentes na mesma unidade. | `ContadorService::criar` | Manual |
| `RN-07` | Períodos têm referência única e intervalos não sobrepostos. | Garante uma única facturação por intervalo. | `PeriodoService::criar` | Manual |
| `RN-08` | Período `fechado` é imutável: sem leituras, correcções, substituições ou reabertura. | Preserva o demonstrativo entregue. | `LeituraService`, `ContadorService`, `PeriodoService` | T-07 |
| `RN-09` | Consumo acima do limite aplicável gera alerta `consumo_excessivo` (média). | Detecção precoce de excesso. | `LeituraService::verificarLimite` | Manual |
| `RN-10` | Indisponibilidade de produção exige motivo e abre alerta; repor resolve. | Rastreia falhas da instalação. | `ProducaoService` | T-10 |
| `RN-11` | Fecho exige estado `em_revisao`, zero anomalias e tarifa vigente. | Impede fechar dados incompletos. | `PeriodoService::fechar` | T-07 |

### 5.3 Situações excepcionais

| EX | Situação | Comportamento |
| --- | --- | --- |
| `EX-01` | Contador substituído com nova leitura inicial. | Soma dos dois troços; sem consumo negativo (T-03). |
| `EX-02` | Leitura inferior à anterior. | Estado `anomala`, alerta alto, cálculo bloqueado, correcção auditada (T-05, T-06). |

---

## 6. Histórias de utilizador

| US | História | RF | Critérios de aceitação |
| --- | --- | --- | --- |
| `US-01` | Como administrador, quero cadastrar unidades e contadores para representar a comunidade. | RF-01 | CA-01.1 a CA-01.5 |
| `US-02` | Como técnico, quero registar leituras para manter o histórico de consumo actualizado. | RF-02 | CA-02.1, CA-02.3, CA-02.5 |
| `US-03` | Como técnico, quero que o sistema recuse datas incoerentes para evitar erros de sequência. | RF-02, RN-01 | CA-02.2, T-04 |
| `US-04` | Como técnico, quero substituir um contador sem perder o consumo do período. | RF-10, RN-05 | CA-10.1 a CA-10.6, T-03 |
| `US-05` | Como técnico, quero corrigir uma leitura anómala mantendo o valor anterior e o motivo. | RF-11, RN-04 | CA-11.1 a CA-11.4, T-06 |
| `US-06` | Como administrador, quero definir limites para ser alertado sobre consumos excessivos. | RF-04, RN-09 | CA-04.1 a CA-04.5 |
| `US-07` | Como gestor, quero criar períodos e tarifas para simular a repartição de custos. | RF-07 | CA-07.1, CA-07.2 |
| `US-08` | Como gestor, quero fechar um período e obter demonstrativos sem facturas fiscais. | RF-07, RN-03, RN-11 | CA-07.3 a CA-07.6, T-07 |
| `US-09` | Como consumidor, quero consultar o meu consumo, alertas e demonstrativos. | RF-08 | CA-08.1 a CA-08.4, T-08 |
| `US-10` | Como técnico, quero registar a produção solar e as indisponibilidades. | RF-05, RN-10 | CA-05.1 a CA-05.4, T-10 |
| `US-11` | Como técnico, quero gerir manutenções e custos dos equipamentos. | RF-06 | CA-06.1 a CA-06.4, T-09 |
| `US-12` | Como utilizador, quero autenticar-me e alterar a minha palavra-passe com segurança. | RF-09, RF-12 | CA-09.1 a CA-09.6, CA-12.1 a CA-12.4 |

---

## 7. Modelo conceptual e dicionário de dados

### 7.1 Entidades e relações

```text
Unidade 1 ── N Contador 1 ── N Leitura
Unidade 1 ── N Utilizador (consumidor)
Contador 1 ── N Contador (contador_anterior_id)
Período 1 ── N Leitura
Período 1 ── N Demonstrativo
Tarifa  1 ── N Período
Unidade 1 ── N Demonstrativo
Unidade 1 ── N Alerta
Equipamento 1 ── N Manutenção
Unidade 1 ── N LimiteConsumo (opcional)
Utilizador 1 ── N Auditoria
```

### 7.2 Dicionário de dados

| Tabela | Entidade | Campos principais | Restrições relevantes |
| --- | --- | --- | --- |
| `unidades` | Unidade | `id`, `codigo`, `designacao`, `morada`, `ativo` | `codigo` único |
| `utilizadores` | Utilizador | `id`, `nome`, `email`, `senha_hash`, `perfil`, `unidade_id`, `ativo` | `email` único; `perfil` ENUM de 4 valores; FK para unidade |
| `contadores` | Contador | `id`, `unidade_id`, `numero_serie`, `leitura_inicial`, `data_instalacao`, `data_remocao`, `estado`, `contador_anterior_id` | `numero_serie` único; `leitura_inicial ≥ 0`; `data_remocao ≥ data_instalacao`; FKs |
| `leituras` | Leitura | `id`, `contador_id`, `periodo_id`, `data_leitura`, `valor`, `estado`, `consumo_kwh`, `motivo_correcao`, `corrigida_de_id`, `registado_por` | `valor ≥ 0`; `estado` ENUM; FKs; índice por contador e data |
| `periodos` | Período | `id`, `referencia`, `data_inicio`, `data_fim`, `estado`, `tarifa_id`, `preco_kwh_aplicado`, `fechado_em`, `fechado_por` | `referencia` única; `data_fim ≥ data_inicio`; FK tarifa e fechado_por |
| `tarifas` | Tarifa | `id`, `nome`, `preco_kwh`, `vigencia_inicio`, `vigencia_fim` | `preco_kwh ≥ 0`; `vigencia_fim ≥ vigencia_inicio` |
| `demonstrativos` | Demonstrativo | `id`, `periodo_id`, `unidade_id`, `consumo_kwh`, `preco_kwh`, `valor` | `consumo_kwh ≥ 0`; `valor ≥ 0`; FKs; único por período e unidade |
| `alertas` | Alerta | `id`, `unidade_id`, `contador_id`, `leitura_id`, `tipo`, `severidade`, `mensagem`, `resolvido`, `resolvido_por` | ENUM de tipo e severidade; FKs |
| `limites_consumo` | Limite de consumo | `id`, `unidade_id`, `valor_max_kwh`, `ativo` | `valor_max_kwh > 0`; unidade nula significa global |
| `equipamentos` | Equipamento | `id`, `designacao`, `tipo`, `numero_serie`, `estado`, `instalado_em`, `notas` | `numero_serie` único; ENUM de tipo e estado |
| `manutencoes` | Manutenção | `id`, `equipamento_id`, `tipo`, `estado`, `data_inicio`, `data_fim`, `custo`, `descricao` | `tipo`/`estado` ENUM; `custo ≥ 0`; `data_fim ≥ data_inicio` |
| `producoes` | Produção | `id`, `data`, `energia_kwh`, `fonte`, `indisponivel`, `motivo` | `energia_kwh ≥ 0`; `data` única |
| `auditoria` | Auditoria | `id`, `utilizador_id`, `acao`, `entidade`, `entidade_id`, `detalhe`, `ip`, `criado_em` | FK utilizador; registo apenas de inserção |

### 7.3 Ciclos de vida

**Leitura**

```text
registada ──► valida
     │
     ├──────► anomala ──► corrigida (linha original)
     │                        │
     └────────────────────────┴──► nova leitura valida (corrigida_de_id)
```

- `valida`: consumo calculado e aceite.
- `anomala`: valor inferior à base; sem consumo; alerta aberto.
- `corrigida`: linha histórica preservada após correcção.
- Uma leitura corrigida nunca é apagada nem reutilizada.

**Período**

```text
aberto ⇄ em_revisao ──► fechado
```

- `aberto`: recebe leituras e substituições.
- `em_revisao`: pré-visualização e verificação; ainda pode voltar a `aberto`.
- `fechado`: imutável; tarifa congelada; demonstrativos emitidos.

**Contador:** `ativo → substituido` (com `data_remocao` e sucessor).
**Manutenção:** `aberta → em_curso → concluida`.
**Alerta:** `resolvido = 0 → resolvido = 1` com `resolvido_em` e `resolvido_por`.

---

## 8. Matriz de rastreabilidade

| RF | RN | UC | Entidades / tabelas | Teste ou evidência | Estado |
| --- | --- | --- | --- | --- | --- |
| RF-01 | RN-06 | UC-03, UC-08 | Unidade, Contador, Equipamento | T-09 (equipamentos); unidades/contadores por verificação manual | Coberto parcialmente |
| RF-02 | RN-01, RN-02, RN-04 | UC-05, UC-06 | Leitura, Contador, Alerta | T-02, T-04, T-05, T-06 | Coberto |
| RF-03 | RN-02, RN-05 | UC-05, UC-11 | Leitura, Contador, Demonstrativo | T-02, T-03; cenário 6.7 | Coberto |
| RF-04 | RN-09 | UC-07 | LimiteConsumo, Alerta | T-05 e T-10 provam o fluxo de alertas; limite sem teste dedicado | Coberto parcialmente |
| RF-05 | RN-10 | UC-09 | Produção, Alerta | T-10 | Coberto |
| RF-06 | — | UC-08 | Equipamento, Manutenção | T-09 | Coberto |
| RF-07 | RN-03, RN-07, RN-08, RN-11 | UC-10, UC-11 | Período, Tarifa, Demonstrativo | T-07 | Coberto |
| RF-08 | RN-03 | UC-02, UC-12 | Demonstrativo, Período, Unidade | T-08; dashboard | Coberto |
| RF-09 | — | UC-01, UC-02 | Utilizador, Auditoria | T-01; secção 3 dos testes | Coberto |
| RF-10 | RN-02, RN-05, RN-08 | UC-04 | Contador, Leitura | T-03; cenário 6.7 | Coberto |
| RF-11 | RN-04, RN-08 | UC-06, UC-13 | Leitura, Alerta, Auditoria | T-06; T-01 (restrição) | Coberto |
| RF-12 | — | UC-14 | Utilizador, Auditoria | Verificação manual | Coberto |

### 8.1 Cobertura das regras de negócio

| RN | RF | UC | Teste |
| --- | --- | --- | --- |
| RN-01 | RF-02 | UC-05 | T-04 |
| RN-02 | RF-02, RF-03, RF-10 | UC-04, UC-05 | T-05, T-03 |
| RN-03 | RF-07 | UC-11 | T-07 |
| RN-04 | RF-02, RF-11 | UC-06 | T-06 |
| RN-05 | RF-01, RF-03, RF-10 | UC-04 | T-03 |
| RN-06 | RF-01 | UC-03 | Manual |
| RN-07 | RF-07 | UC-10 | Manual |
| RN-08 | RF-07, RF-10, RF-11 | UC-04, UC-11 | T-07 |
| RN-09 | RF-04 | UC-05, UC-07 | Manual |
| RN-10 | RF-05 | UC-09 | T-10 |
| RN-11 | RF-07 | UC-11 | T-07 |

### 8.2 Lacunas assumidas

- `RNF-01` (desempenho) ainda não tem medição formal; será medido em F7 com `curl -w`.
- `RNF-06` tem instalação validada, mas o tempo de arranque numa máquina limpa só será
  cronometrado em 17/12.
- `RF-12` é validado manualmente; não justifica um teste automatizado nesta fase.
- `RF-04` tem o fluxo de alertas coberto por T-05 e T-10, mas a comparação com o limite
  de consumo ainda não tem teste dedicado; será verificada manualmente.
- `RF-01` tem os equipamentos cobertos por T-09; a criação de unidades e contadores foi
  validada por inspecção manual e será incluída na demonstração.

Nenhuma lacuna é apresentada como resolvida. A matriz será actualizada quando cada
medição for executada.

---

## 9. Pressupostos e decisões

Herdados de `docs/01-plano.md` (P-01 a P-09), com impacto directo nos requisitos:

| Pressuposto | Impacto |
| --- | --- |
| P-01 Leituras manuais ou simuladas | Não há RF de integração com sensores. |
| P-02 Dados e tarifas fictícios | RNF-08; sem factura fiscal. |
| P-04 Um contador activo por unidade | RN-06 e CA-01.2. |
| P-05 Períodos mensais não sobrepostos | RN-07 e CA-07.2. |
| P-07 Tarifa vigente no fim do período | RN-03 e CA-07.4. |
| P-08 Consumidor restrito à sua unidade | CA-08.2 e CA-08.4. |

**Decisões de especificação**

1. `RF-09` a `RF-12` foram acrescentados porque o enunciado exige autenticação,
   substituição de contador e correcção auditada como funcionalidades de primeira linha,
   não apenas como detalhe de `RF-01`/`RF-02`.
2. O consumo é sempre calculado no servidor; o cliente nunca envia o consumo.
3. O fecho grava um snapshot da tarifa; não existe recálculo retroactivo.
4. A correcção não altera a linha original; cria uma nova leitura encadeada.
5. A auditoria é apenas de inserção, sem edição nem remoção pela aplicação.

---

## 10. Definição de pronto (F2)

- [x] 12 requisitos funcionais priorizados, dentro do limite de 8 a 12.
- [x] 8 requisitos não funcionais mensuráveis, acima do mínimo de 5.
- [x] RN-01 a RN-05 formalizadas e RN-06 a RN-11 derivadas.
- [x] 14 casos de uso identificados; 4 fluxos do MVP descritos.
- [x] 12 histórias de utilizador com critérios de aceitação.
- [x] Matriz RF ↔ RN ↔ UC ↔ entidade ↔ teste.
- [x] Dicionário de dados e ciclos de vida de leitura e período.
- [x] Lacunas de evidência declaradas sem as apresentar como concluídas.

**Check de fase:** qualquer regra do enunciado tem requisito, caso de uso, entidade e
teste na matriz; não existe RF sem critério de aceitação.

---

## 11. Próximos passos

1. **F3 — Modelação UML:** usar o catálogo de UC e as entidades desta especificação para
   produzir casos de uso, classes, sequência, actividades e estados, além do modelo
   lógico/físico.
2. **F4 — Arquitectura e UX:** mapear cada RF para o ecrã e a camada correspondente.
3. **F7 — Relatório:** copiar a matriz da secção 8 e a formalização de RN-05 para
   responder à questão de análise com o caso numérico de 250 kWh.

A F2 fica concluída com este documento. O marco M2 só passa a `[x]` depois da
demonstração em aula e da validação do docente.
