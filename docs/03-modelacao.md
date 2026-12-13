# SIGEC — Modelação UML e base de dados (F3)

> **Versão:** 1.0 · **Data:** 13/12/2026 · **Marco:** M3
> **Entradas:** `docs/02-requisitos.md` (F2), `database/01-schema.sql` (F0)
> **Ferramenta:** draw.io (diagramas editáveis em `docs/diagramas/`)

## 1. Objectivo e âmbito

Esta fase produz o modelo que liga os requisitos às tabelas reais. O código já
estava adiantado em F5/F6, pelo que o modelo foi reconstruído a partir de duas
fontes que se controlam mutuamente:

1. a especificação de F2 (RF, RNF, RN, UC e histórias);
2. o esquema físico executado (`database/01-schema.sql`) e os serviços que o usam.

Os diagramas não descrevem comportamento inventado: cada decisão, guarda e
transição foi confirmada no código (`LeituraService`, `ContadorService`,
`PeriodoService`, `ManutencaoService`, `Auth`). Quando o código e a especificação
divergem, a divergência é registada na secção 11 em vez de ser escondida.

O âmbito cobre os 14 casos de uso de F2, as 13 tabelas do esquema e os quatro
fluxos com regras próprias: registar leitura, substituir contador, corrigir
leitura anómala e fechar período.

## 2. Inventário dos diagramas

| Nº | Diagrama | Ficheiro | Elementos | Âmbito |
| --- | --- | --- | --- | --- |
| 1 | Casos de uso | `01-casos-de-uso.drawio` | 6 actores, 14 UC, generalização | UC-01…UC-14 |
| 2 | Classes | `02-classes.drawio` | 13 classes, 12 relações | Modelo conceptual |
| 3 | Sequência — registar leitura | `03-seq-registar-leitura.drawio` | 4 participantes, 7 mensagens | UC-05 |
| 4 | Sequência — substituir contador | `04-seq-substituir-contador.drawio` | 5 participantes, 7 mensagens | UC-04, cenário 6.7 |
| 5 | Sequência — corrigir leitura | `05-seq-corrigir-leitura.drawio` | 4 participantes, 8 mensagens | UC-06 |
| 6 | Sequência — fechar período | `06-seq-fechar-periodo.drawio` | 5 participantes, 11 mensagens | UC-11 |
| 7 | Actividades — leitura/anomalia | `07-actividades-leitura.drawio` | 18 nós (acções, decisões e fins) | UC-05, UC-06 |
| 8 | Estados — leitura | `08-estados-leitura.drawio` | 4 estados, 4 transições | RN-01, RN-02, RN-04 |
| 9 | Estados — período | `09-estados-periodo.drawio` | 3 estados, 3 transições | RN-03, RN-08, RN-11 |
| 10 | Modelo lógico/físico | `10-modelo-dados.drawio` | 13 tabelas, 12 relações | `01-schema.sql` |

Cada `.drawio` tem um PNG com o mesmo nome e o sufixo `.drawio.png`, exportado a
1,5× com margem de 10 px. O PNG serve o relatório; o `.drawio` serve a defesa e
permite alterações.

## 3. Convenções

- Notação UML 2.5, sem estereótipos proprietários.
- Identificadores de F2: `UC-xx`, `RF-xx`, `RN-xx`, `RNF-xx` e `T-xx`.
- Nomes de classes e tabelas em português, no singular para classes e no plural
  para tabelas (`Leitura` → `leituras`).
- Cores: azul para acções e classes; verde para casos de uso e estados válidos;
  amarelo para decisões; vermelho para recusas e alertas; cinza para fronteira.
- Nas sequências, as setas cheias são chamadas e as tracejadas são respostas.
- Nas classes, os métodos representam **operações de serviço** que existem no
  código. O SIGEC não usa classes de domínio instanciáveis; usa serviços
  estáticos e PDO. Este compromisso está explicado na secção 5.3.

## 4. Diagrama de casos de uso

### 4.1 Actores

| Actor | Tipo | Acesso | Casos de uso |
| --- | --- | --- | --- |
| Utilizador | Abstracto | Sessão válida | UC-01, UC-02, UC-12, UC-14 |
| Administrador | Humano | Total, acumula técnico e gestor | Todos |
| Técnico | Humano | Operação de campo e leituras | UC-04, UC-05, UC-06, UC-07, UC-08 (herda os do Utilizador) |
| Gestor | Humano | Facturação simulada e relatórios | UC-10, UC-11 (herda os do Utilizador) |
| Consumidor | Humano | Consulta da própria unidade | UC-01, UC-02, UC-12, UC-14 |
| Sistema | Não humano | Validação automática | UC-05, UC-06, UC-11 |

O actor `Utilizador` existe para não repetir quatro associações nos casos de uso
transversais. Os quatro perfis generalizam-no com seta de generalização. O
`Administrador` acumula as permissões de `Técnico` e `Gestor`, o que está visível
em `src/includes/header.php` e confirmado por `Auth::requireRole()` em cada página
e acção.

### 4.2 Associações principais

| UC | Actor primário | Actores secundários | RF |
| --- | --- | --- | --- |
| UC-01 Autenticar e terminar sessão | Utilizador | — | RF-09 |
| UC-02 Consultar dashboard | Utilizador | — | RF-08 |
| UC-03 Gerir unidades e contadores | Administrador | Técnico (contadores) | RF-01 |
| UC-04 Substituir contador | Técnico | Administrador | RF-01, RF-10 |
| UC-05 Registar leitura | Técnico | Administrador, Sistema | RF-02 |
| UC-06 Corrigir leitura anómala | Técnico | Administrador, Sistema | RF-11 |
| UC-07 Definir limites e resolver alertas | Administrador | Técnico | RF-04, RF-08 |
| UC-08 Gerir equipamentos e manutenções | Técnico | Administrador | RF-06 |
| UC-09 Registar produção | Administrador | Técnico | RF-05 |
| UC-10 Gerir períodos e tarifas | Gestor | Administrador | RF-07 |
| UC-11 Fechar período e gerar demonstrativos | Gestor | Administrador, Sistema | RF-07 |
| UC-12 Consultar relatórios e exportar CSV | Utilizador | — | RF-08 |
| UC-13 Consultar auditoria | Administrador | — | RF-11 |
| UC-14 Gerir perfil e palavra-passe | Utilizador | — | RF-12 |

### 4.3 Leitura do diagrama

- As associações são linhas contínuas; a participação automática do `Sistema` é
  tracejada, porque não inicia casos de uso, apenas executa validações.
- `UC-07` junta duas responsabilidades com o mesmo actor: o alerta é resolvido na
  interface, mas a **criação** de limites não tem formulário nesta versão. Os
  limites activos vêm do `02-seed.sql` e podem ser consultados em `leituras.php`.
  A lacuna está registada na secção 11.
- O `Consumidor` não aparece ligado a UC-03, UC-05 ou UC-10: o isolamento por
  unidade é imposto nas consultas (`unidade_id` da sessão) e não apenas no menu.

## 5. Diagrama de classes

### 5.1 Classes e tabelas

| Classe | Tabela | Papel no domínio |
| --- | --- | --- |
| Unidade | `unidades` | Casa ou espaço comunitário que consome energia. |
| Utilizador | `utilizadores` | Conta com perfil e, no consumidor, unidade associada. |
| Tarifa | `tarifas` | Preço por kWh com intervalo de vigência. |
| Período | `periodos` | Intervalo de facturação simulada; guarda a tarifa congelada. |
| Contador | `contadores` | Equipamento de medição; guarda a cadeia de substituição. |
| Leitura | `leituras` | Valor medido, consumo calculado, estado e correcção. |
| Demonstrativo | `demonstrativos` | Snapshot de consumo e valor no fecho do período. |
| Equipamento | `equipamentos` | Painel, inversor, bateria ou outro activo. |
| Manutenção | `manutencoes` | Ocorrência preventiva ou correctiva. |
| Produção | `producoes` | Energia gerada por dia, com indisponibilidade. |
| LimiteConsumo | `limites_consumo` | Limite global (`unidade_id` nulo) ou por unidade. |
| Alerta | `alertas` | Sinal automático de anomalia, excesso ou falha. |
| Auditoria | `auditoria` | Registo append-only das acções sensíveis. |

### 5.2 Relações e cardinalidades

| Origem | Destino | Cardinalidade | Chave estrangeira | Regra |
| --- | --- | --- | --- | --- |
| Unidade | Utilizador | 1 : 0..* | `utilizadores.unidade_id` | Consumidor fica ligado a uma unidade. |
| Unidade | Contador | 1 : 0..* | `contadores.unidade_id` | Histórico de contadores por unidade. |
| Unidade | Demonstrativo | 1 : 0..* | `demonstrativos.unidade_id` | Um snapshot por período e unidade. |
| Unidade | Alerta | 1 : 0..* | `alertas.unidade_id` | Alerta pode ser global ou por unidade. |
| Unidade | LimiteConsumo | 1 : 0..1 | `limites_consumo.unidade_id` | Limite específico; nulo representa o global. |
| Contador | Leitura | 1 : 0..* | `leituras.contador_id` | Leituras ordenadas por data. |
| Contador | Contador (auto-relação) | 1 : 0..* | `contadores.contador_anterior_id` | Cadeia de substituição; representada como atributo no diagrama. |
| Período | Leitura | 1 : 0..* | `leituras.periodo_id` | Associação temporal, pode ser nula. |
| Período | Demonstrativo | 1 : 0..* | `demonstrativos.periodo_id` | Um por unidade no fecho. |
| Tarifa | Período | 1 : 0..* | `periodos.tarifa_id` | Tarifa aplicada no fecho. |
| Utilizador | Auditoria | 1 : 0..* | `auditoria.utilizador_id` | Autor da acção. |
| Equipamento | Manutenção | 1 : 0..* | `manutencoes.equipamento_id` | Ocorrências do activo. |
| Leitura | Alerta | 0..1 : 0..* | `alertas.leitura_id` | Alerta originado por uma leitura. |

As ligações de autoria (`registado_por`, `criado_por`, `fechado_por`,
`resolvido_por`) ficam nos atributos para não duplicar oito relações no mesmo
diagrama. Constam todas do modelo físico da secção 9.

### 5.3 Operações e implementação real

| Operação no diagrama | Implementação | Regra |
| --- | --- | --- |
| `Leitura::registar()` | `LeituraService::registrar()` | RN-01, RN-02, RN-09 |
| `Leitura::corrigir()` | `LeituraService::corrigir()` | RN-04 |
| `Contador::substituir()` | `ContadorService::substituir()` | RN-05, RN-06 |
| `Periodo::fechar()` | `PeriodoService::fechar()` | RN-03, RN-11 |
| `Manutencao::concluir()` | `ManutencaoService::concluir()` | — (ciclo em F2 §7.3) |
| `Alerta::resolver()` | `alertas.php` + `alerta_resolver.php` | RN-09 |
| `Tarifa::vigente()` | `PeriodoService::tarifaVigente()` | RN-03 |
| `Unidade::listar()` / `criar()` | `unidades.php` + `unidade_salvar.php` | RF-01 |
| `Utilizador::autenticar()` | `Auth::attempt()` | RF-09 |
| `Auditoria::registar()` | `Auth::audit()` | RN-04, RNF-07 |

Os métodos são, portanto, uma vista de desenho sobre operações que já existem.
Não se criaram classes vazias só para cumprir a notação.

### 5.4 Decisões de modelação

- **Sem tabelas associativas.** Não há relação muitos-para-muitos no domínio: o
  demonstrativo é um snapshot por período e unidade, com chave única composta.
- **Demonstrativo não é vista derivada.** Repetir `consumo_kwh`, `preco_kwh` e
  `valor` é intencional: o fecho congela os números e a tarifa mesmo que a
  leitura ou a tarifa sejam alteradas depois.
- **Auditoria é append-only.** Não tem `atualizado_em` nem chave estrangeira em
  cascata; a única FK é o autor, com `ON DELETE SET NULL`.
- **Estados em ENUM.** Os estados são finitos e conhecidos; o `ENUM` impede
  valores fora do ciclo e é mais simples do que uma tabela de domínio.

## 6. Diagramas de sequência

### 6.1 UC-05 — Registar leitura

**Pré-condições:** sessão de Administrador ou Técnico; contador activo; período
não fechado.
**Pós-condições:** leitura `valida` com consumo, ou `anomala` com alerta alto.

| Passo | Mensagem | Regra |
| --- | --- | --- |
| 1 | Técnico preenche contador, data e valor | — |
| 2 | Interface chama `LeituraService::registrar()` | — |
| 3 | Serviço lê contador e última leitura | RN-01 |
| 4 | Base de consumo devolvida | `leitura_inicial` se não houver anterior |
| 5 | Serviço grava leitura e, se aplicável, alerta | RN-02, RN-09 |
| 6 | Serviço devolve consumo ou anomalia | — |
| 7 | Interface confirma ao técnico | — |

**Alternativas:** data anterior à última leitura é recusada (RN-01); valor
inferior à base é gravado como `anomala` com consumo nulo e alerta `alta`
(RN-02); consumo acima do limite gera alerta `media` sem bloquear a leitura
(RN-09); período fechado recusa a operação (RN-08).

### 6.2 UC-04 — Substituir contador

**Pré-condições:** contador antigo `ativo`, sem período fechado no intervalo,
leitura final e leitura inicial do novo contador indicadas.
**Pós-condições:** antigo `substituido`, novo `ativo` com `contador_anterior_id`,
leitura final do antigo e leitura inicial do novo; consumo calculado por troços.

| Passo | Mensagem | Regra |
| --- | --- | --- |
| 1 | Técnico indica contador, datas, leituras e série | — |
| 2 | Interface chama `ContadorService::substituir()` | — |
| 3 | Serviço lê contador antigo e última leitura | RN-05 |
| 4 | Serviço recebe base e valida a cadeia | RN-05, RN-06 |
| 5 | Serviço grava leitura final, marca o antigo e insere o novo | RN-05 |
| 6 | Serviço devolve cadeia e consumo dos troços | `ConsumoService::segmentoContador()` |
| 7 | Interface confirma | — |

**Invariante:** a soma dos troços é o consumo do período. No cenário 6.7,
`(5230 − 5100) + (120 − 0) = 250 kWh`, sem consumo negativo. A cadeia é
representada por `contador_anterior_id` e o histórico nunca é reescrito.

### 6.3 UC-06 — Corrigir leitura anómala

**Pré-condições:** leitura existente, período não fechado, motivo obrigatório.
**Pós-condições:** leitura original `corrigida`; nova leitura `valida` ligada por
`corrigida_de_id`; consumo da leitura seguinte recalculado; alertas resolvidos.

| Passo | Mensagem | Regra |
| --- | --- | --- |
| 1 | Técnico indica valor corrigido e motivo | RN-04 |
| 2 | Interface chama `LeituraService::corrigir()` | — |
| 3 | Serviço lê leitura, anterior e posterior | RN-04 |
| 4 | Serviço recebe contexto e valida limites | RN-04 |
| 5 | Serviço actualiza a original e insere a corrigida | RN-04 |
| 6 | Serviço resolve alertas associados | RN-09 |
| 7 | Serviço devolve histórico actualizado | — |
| 8 | Interface confirma | — |

**Recusas:** motivo vazio; valor negativo; valor inferior à leitura anterior;
valor superior à leitura seguinte; período fechado. O valor antigo permanece na
linha `corrigida` e o motivo fica na nova linha e na auditoria.

### 6.4 UC-11 — Fechar período

**Pré-condições:** período `em_revisao`, sem leituras `anomala`, tarifa vigente.
**Pós-condições:** período `fechado` com tarifa congelada; um demonstrativo por
unidade; totais calculados a partir dos troços.

| Passo | Mensagem | Regra |
| --- | --- | --- |
| 1 | Gestor pede o fecho | — |
| 2 | Interface chama `PeriodoService::fechar()` | — |
| 3 | Serviço conta anomalias e procura tarifa | RN-03, RN-11 |
| 4 | Serviço recebe contagem e tarifa | — |
| 5 | Serviço chama `ConsumoService::previewPeriodo()` | RN-05 |
| 6 | Consumo lê leituras e troços | RN-11 |
| 7 | Consumo devolve consumos por unidade | — |
| 8 | Serviço recebe linhas do demonstrativo | — |
| 9 | Serviço insere demonstrativos e fecha o período | RN-03 |
| 10 | Serviço devolve resumo | — |
| 11 | Interface mostra demonstrativos | — |

**Recusas:** período fora de `em_revisao`; anomalias por corrigir; ausência de
tarifa vigente. O fecho é transaccional: ou grava todos os demonstrativos e o
estado, ou não altera nada.

## 7. Diagrama de actividades

O fluxo cobre UC-05 e o ramo de correcção de UC-06. Tem quatro decisões:

| Decisão | Ramo «Sim» | Ramo «Não» | Regra |
| --- | --- | --- | --- |
| Período fechado? | Rejeita e termina | Continua | RN-08 |
| Data e valor válidos? | Continua | Rejeita e termina | RN-01 |
| Valor inferior ao anterior? | Grava anómala, alerta alto e propõe correcção | Calcula consumo | RN-02 |
| Acima do limite aplicável? | Cria alerta `consumo_excessivo` e grava | Grava sem alerta | RN-09 |

Os três ramos de rejeição têm nó final próprio para não sugerir que o fluxo
continua depois de uma recusa. As acções em vermelho são as que produzem alerta
ou recusa; a gravação válida fica em azul. A correcção com motivo (RN-04) aparece
como acção `n4`, imediatamente depois da gravação da anomalia.

## 8. Diagramas de estado

### 8.1 Leitura

| Origem | Evento | Destino | Guarda | Efeito |
| --- | --- | --- | --- | --- |
| (início) | Registo | `registada` | Data e valor válidos | Consumo calculado |
| `registada` | Validação | `valida` | Consumo ≥ 0 e dentro do limite | Fica disponível para facturação |
| `registada` | Validação | `anomala` | Valor < base | Consumo nulo e alerta alto |
| `anomala` | Correcção | `corrigida` | Motivo preenchido | Nova leitura `valida` |
| `valida` | Correcção | `corrigida` | Motivo preenchido | Nova leitura `valida` |
| `corrigida` | — | (final) | — | Linha histórica preservada |

Uma leitura `anomala` **não** transita directamente para `valida`: a correcção
fecha a original e cria outra. Isto garante que o valor recusado continua
auditável.

### 8.2 Período

| Origem | Evento | Destino | Guarda | Efeito |
| --- | --- | --- | --- | --- |
| (início) | Criação | `aberto` | Datas válidas e sem sobreposição | Aceita leituras |
| `aberto` | Enviar para revisão | `em_revisao` | — | Pré-visualização |
| `em_revisao` | Reabrir | `aberto` | — | Volta a aceitar leituras |
| `em_revisao` | Fechar | `fechado` | Sem anomalias e com tarifa | Congela tarifa e gera demonstrativos |
| `fechado` | — | (final) | — | Imutável na aplicação |

`PeriodoService::alterarEstado()` só permite `aberto ⇄ em_revisao`. O fecho tem
caminho próprio porque grava mais do que o estado: tarifa, preço aplicado, autor,
data e demonstrativos.

### 8.3 Outros objectos

Não têm diagrama próprio porque o ciclo é linear e já está em F2 §7.3:

- **Contador:** `ativo → substituido`, com `data_remocao` e sucessor.
- **Manutenção:** `aberta → em_curso → concluida`, com datas e custo.
- **Alerta:** `resolvido = 0 → resolvido = 1`, com autor e data.

### 8.4 Invariantes do modelo

1. Um contador `ativo` por unidade (verificado em `ContadorService::criar()`).
2. Nenhuma leitura com data anterior à última do mesmo contador (RN-01).
3. Nenhum consumo negativo persistido (RN-02).
4. Nenhuma alteração a leitura, contador ou período `fechado` (RN-03, RN-08).
5. Um demonstrativo por (`periodo_id`, `unidade_id`), garantido por chave única.
6. Toda a acção sensível deixa rasto em `auditoria` (RN-04, RNF-07).

## 9. Modelo lógico e físico

### 9.1 Tabelas e chaves

| Tabela | Propósito | PK | Chaves únicas | Chaves estrangeiras |
| --- | --- | --- | --- | --- |
| `unidades` | Unidade consumidora | `id` | `codigo` | — |
| `utilizadores` | Contas e perfis | `id` | `email` | `unidade_id → unidades` |
| `tarifas` | Preço por kWh com vigência | `id` | — | `criado_por → utilizadores` |
| `periodos` | Facturação simulada | `id` | `referencia` | `tarifa_id`, `fechado_por` |
| `contadores` | Medição e cadeia | `id` | `numero_serie` | `unidade_id`, `contador_anterior_id` |
| `leituras` | Valores e consumo | `id` | — | `contador_id`, `periodo_id`, `corrigida_de_id`, `registado_por` |
| `demonstrativos` | Snapshot do fecho | `id` | (`periodo_id`, `unidade_id`) | `periodo_id`, `unidade_id` |
| `equipamentos` | Activos técnicos | `id` | `numero_serie` | — |
| `manutencoes` | Ocorrências | `id` | — | `equipamento_id`, `registado_por` |
| `producoes` | Produção diária | `id` | `data` | `registado_por` |
| `limites_consumo` | Limite global ou por unidade | `id` | `unidade_id` | `unidade_id` |
| `alertas` | Sinais automáticos | `id` | — | `unidade_id`, `contador_id`, `leitura_id`, `resolvido_por` |
| `auditoria` | Registo de acções | `id` | — | `utilizador_id` |

Nota: em MySQL, uma chave única sobre coluna anulável aceita vários `NULL`. Isso
permite mais do que um limite global em `limites_consumo`, apesar de o domínio
assumir um. A aplicação só lê o primeiro; a unicidade global não é imposta pela
base. É uma limitação consciente, registada na secção 11.

### 9.2 Restrições e índices

| Tabela | CHECK | Índices |
| --- | --- | --- |
| `tarifas` | `preco_kwh ≥ 0`; `vigencia_fim ≥ vigencia_inicio` | (`vigencia_inicio`, `vigencia_fim`) |
| `periodos` | `data_fim ≥ data_inicio` | (`data_inicio`, `data_fim`), `estado` |
| `contadores` | `leitura_inicial ≥ 0`; `data_remocao ≥ data_instalacao` | `unidade_id`, `estado` |
| `leituras` | `valor ≥ 0` | (`contador_id`, `data_leitura`), `periodo_id`, `estado` |
| `demonstrativos` | `consumo_kwh ≥ 0`; `valor ≥ 0` | `unidade_id` |
| `manutencoes` | `custo ≥ 0`; `data_fim ≥ data_inicio` | `equipamento_id`, `estado` |
| `producoes` | `energia_kwh ≥ 0` | `data` (único) |
| `limites_consumo` | `valor_max_kwh > 0` | `unidade_id` (único) |
| `utilizadores` | — | `email` (único), `perfil` |
| `alertas` | — | `resolvido`, `unidade_id`, `leitura_id` |
| `auditoria` | — | (`entidade`, `entidade_id`), `criado_em` |
| `equipamentos` | — | `tipo` |
| `unidades` | — | `codigo` (único) |

Os `ENUM` funcionam como restrição de domínio: estados de período, leitura,
contador, manutenção, alerta, perfil e tipo de equipamento.

### 9.3 Políticas de integridade referencial

| Política | Chaves estrangeiras | Efeito | Justificação |
| --- | --- | --- | --- |
| `RESTRICT` | `contadores.unidade_id`, `leituras.contador_id`, `demonstrativos.unidade_id` | Impede apagar a origem | Preserva histórico de medição e facturação |
| `CASCADE` | `demonstrativos.periodo_id`, `manutencoes.equipamento_id`, `limites_consumo.unidade_id`, `alertas.unidade_id` | Apaga dependentes | Dependência forte e descartável |
| `SET NULL` | `utilizadores.unidade_id`, autores (`criado_por`, `registado_por`, `fechado_por`, `resolvido_por`), `periodos.tarifa_id`, `contadores.contador_anterior_id`, `leituras.periodo_id`, `leituras.corrigida_de_id`, `alertas.contador_id`, `alertas.leitura_id`, `auditoria.utilizador_id` | Mantém a linha e anula a referência | O registo sobrevive à eliminação da referência |

As 21 chaves estrangeiras estão declaradas em `database/01-schema.sql`; o
diagrama 10 mostra as 12 relações principais e omite as de autoria para
legibilidade.

### 9.4 Domínios e precisão

| Domínio | Tipo | Justificação |
| --- | --- | --- |
| Energia | `DECIMAL(12,2)` | Duas casas chegam para kWh e evitam erro binário. |
| Preço | `DECIMAL(10,4)` | Quatro casas preservam tarifas fracionadas. |
| Valor | `DECIMAL(14,2)` | Suporta totais agregados sem perder cêntimos. |
| Datas | `DATE` | Leitura e vigência são diárias. |
| Instantes | `DATETIME` | Registo, fecho e auditoria. |
| Booleanos | `TINYINT(1)` | Convenção MySQL, mapeada para `bool` no PHP. |
| Texto | `utf8mb4` | Acentuação portuguesa e símbolos. |

### 9.5 Normalização

O esquema está na 3.ª forma normal, com uma desnormalização controlada:

- **1NF:** todos os atributos são atómicos; não há listas em colunas.
- **2NF:** as chaves são simples ou compostas apenas em `demonstrativos`, cujos
  atributos dependem da chave completa.
- **3NF:** não há dependências transitivas; `preco_kwh_aplicado` e
  `consumo_kwh` são valores históricos, não deriváveis com segurança.
- **Desnormalização:** `demonstrativos` repete consumo, preço e valor para
  congelar o fecho (RN-03). É uma decisão de negócio, não um descuido.

### 9.6 O cenário 6.7 no modelo

O cenário do enunciado é representável sem tabelas novas:

1. `contadores` guarda `M-003A` (`leitura_inicial = 4900`) e `M-003B`
   (`leitura_inicial = 0`), ligados por `contador_anterior_id`.
2. `leituras` guarda `5100` em 30/11, `5230` em 06/12 (fim do contador antigo) e
   `120` em 12/12 (contador novo).
3. `ConsumoService::segmentoContador()` usa `5100` como base do primeiro troço e
   `0` como base do segundo, obtendo `130` e `120`.
4. A soma `250 kWh` entra no `demonstrativo` da unidade quando o período de
   Dezembro for fechado.
5. `periodos.preco_kwh_aplicado` congela a tarifa; `demonstrativos.valor` guarda
   o produto.

Nenhuma dessas operações exige uma entidade “troço”: o troço é calculado a partir
da cadeia de contadores e das leituras, o que mantém o modelo mínimo.

## 10. Rastreabilidade F2 → F3

| Requisito ou regra | Diagrama / secção |
| --- | --- |
| RF-01, RF-10, RN-05, RN-06 | Diagramas 2, 4 e 10; secções 5.2, 6.2 e 9 |
| RF-02, RN-01, RN-02 | Diagramas 3, 7, 8 e 10; secções 6.1 e 7 |
| RF-03, RN-02, RN-08 | Diagramas 3, 7 e 8; secções 6.1 e 8.1 |
| RF-04 | Diagramas 1 e 10; secção 4.2 (UC-07) |
| RF-05, RN-10 | Diagrama 10; tabela `producoes` |
| RF-06 | Diagramas 1, 2 e 10; `manutencoes` |
| RF-07, RN-03, RN-11 | Diagramas 6, 9 e 10; secções 6.4 e 8.2 |
| RF-08, RF-09, RF-12 | Diagrama 1; secção 4 |
| RF-11, RN-04 | Diagramas 1, 3, 5, 7 e 8; secção 6.3 |
| RNF-04 | Secções 8.4 e 9.3 |
| RNF-07 | `auditoria`; secção 5.4 |
| Cenário 6.7 | Diagrama 4; secção 9.6 |

## 11. Decisões, lacunas e compromissos

1. **Modelo reconstruído depois do código.** F5 e F6 foram executadas antes de
   F3 por causa do calendário. O risco de o desenho “seguir” o código em vez dos
   requisitos foi mitigado com a verificação cruzada das duas fontes. Onde o
   código é mais restritivo do que F2, o diagrama segue o código e a diferença
   fica aqui.
2. **Sem camada de classes de domínio.** O SIGEC usa serviços estáticos e PDO.
   O diagrama de classes representa entidades persistidas e as operações dos
   serviços; não promete uma arquitectura orientada a objectos que o código não
   tem. F4 descreve a arquitectura real.
3. **Limites de consumo sem CRUD.** `UC-07` cobre a resolução de alertas, mas a
   criação de limites é feita por seed. O modelo suporta o CRUD; a interface não
   o expõe. A lacuna é de âmbito, não de dados.
4. **Limite global sem unicidade.** A chave única de `limites_consumo` é sobre
   `unidade_id`, anulável. Vários `NULL` são aceites. A aplicação assume um
   global; uma evolução deve usar um índice funcional ou uma coluna `ambito`.
5. **Sem triggers.** As regras de negócio estão nos serviços e nos `CHECK`, não
   em triggers. Isto mantém o comportamento testável em PHP (T-01…T-10) e evita
   lógica escondida na base.
6. **Diagramas sem cores semânticas obrigatórias.** As cores ajudam a leitura,
   mas nenhuma conclusão depende delas; o texto de cada secção é a fonte
   normativa.

## 12. Validação e definição de pronto

| Critério de F3 | Evidência | Estado |
| --- | --- | --- |
| Diagrama de casos de uso com actores e UC-01…UC-14 | `01-casos-de-uso.drawio` | Cumprido |
| Diagrama de classes com as 13 entidades | `02-classes.drawio` | Cumprido |
| Quatro diagramas de sequência pedidos | `03`…`06` | Cumprido |
| Diagrama de actividades do fluxo de leitura/anomalia | `07-actividades-leitura.drawio` | Cumprido |
| Diagramas de estados da Leitura e do Período | `08`, `09` | Cumprido |
| Modelo lógico e físico da base | `10-modelo-dados.drawio`, secção 9 | Cumprido |
| Chaves, restrições e integridade validados | Secções 9.1 a 9.3 | Cumprido |
| 13 tabelas do SQL representadas | Verificação automática | Cumprido |
| Cenário 6.7 representável sem entidades novas | Secção 9.6 | Cumprido |

Verificações executadas:

- os 10 ficheiros `.drawio` são XML bem formado e têm uma página cada;
- todas as arestas de sequência, estado e actividade apontam para vértices
  existentes (nenhuma referência órfã);
- as tabelas do diagrama 10 correspondem uma a uma às `CREATE TABLE` do esquema;
- os PNG foram exportados pelo draw.io 26.x e abrem sem margens cortadas.

O marco **M3** só fecha com a demonstração e a validação do docente, tal como M1
e M2. O artefacto está pronto.

## 13. Próximos passos

**F4 — Arquitectura e experiência de utilização (M3).** Produzir
`docs/04-arquitectura.md` com:

1. arquitectura em camadas (`public` → `src/app/Services` → PDO → MySQL);
2. fluxo de um pedido HTTP e o papel do `bootstrap.php`;
3. contentores Docker, volumes e arranque;
4. decisões de segurança (sessão, `password_hash`, CSRF, escape, perfis);
5. mapa de navegação e protótipos das páginas principais;
6. riscos técnicos e alternativas descartadas.

A modelação desta fase é a entrada directa de F4: os diagramas 3 a 6 mostram os
pontos onde a arquitectura tem de garantir transacção, autorização e auditoria.
