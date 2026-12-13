# Plano do Projecto - SIGEC

**Projecto:** 07 - Sistema de Gestão de Energia Comunitária e Consumo Inteligente
**Disciplina:** Engenharia e Análise de Software II
**Instituição:** Instituto Superior Politécnico Metropolitano de Angola
**Versão:** 1.0
**Data:** 13 de Dezembro de 2026
**Prazo do relatório:** 18 de Dezembro de 2026, 23h59
**Defesa:** semana final, com entrega da pen drive no dia da defesa
**Estado:** F1 concluída, MVP e testes já implementados (F5 e F6)

---

## 1. Sumário executivo

O SIGEC é uma aplicação Web para gerir a energia de uma instalação solar partilhada por
uma pequena comunidade. A instituição cede a instalação; a comunidade consome e reparte
custos. Hoje as leituras são anotadas à mão, os consumos calculados em folhas de cálculo
e as anomalias descobertas tarde.

O projecto propõe substituir esse processo por um sistema com autenticação por perfis,
registo de leituras, cálculo verificável de consumos (incluindo troca de contador),
alertas de anomalia, períodos de facturação simulada, tarifas, manutenção e relatórios.
O MVP cobre quatro fluxos essenciais e as cinco regras de negócio do enunciado.

A estratégia de execução foi inverter a ordem clássica: o ambiente e o MVP foram
construídos cedo (F0, F5 e F6 concluídas), libertando o tempo final para os artefactos de
análise, modelação e relatório (F1 a F4 e F7), que é onde está o maior risco de prazo.

---

## 2. Contexto e problema

Uma pequena comunidade é abastecida por uma instalação solar partilhada. As leituras dos
contadores são manuais ou simuladas e não existe facturação de um operador real. O
processo actual tem quatro fragilidades:

1. **Erros de sequência:** leituras registadas fora de ordem ou com valores incoerentes.
2. **Cálculo manual:** consumos obtidos em folhas de cálculo, difíceis de auditar.
3. **Anomalias tardias:** consumos excessivos, leituras negativas e falhas de produção
   detectados depois de afectarem a repartição de custos.
4. **Troca de contador:** quando um contador é substituído, o consumo do período fica
   ambíguo e pode originar valores negativos.

O sistema deve tornar o cálculo reprodutível, separar períodos abertos de fechados e
registar quem alterou o quê.

---

## 3. Objetivos

### 3.1 Objectivo geral

Disponibilizar uma aplicação Web cliente-servidor que registe leituras, calcule consumos
de forma verificável, detecte anomalias e produza demonstrativos simulados para a
instalação solar comunitária.

### 3.2 Objectivos específicos

| ID | Objectivo | Critério de verificação |
| --- | --- | --- |
| OE-01 | Implementar os 4 fluxos essenciais do MVP | Demonstração de ponta a ponta com dados demo |
| OE-02 | Implementar as regras RN-01 a RN-05 | Testes T-01 a T-10 em `docs/05-testes.md` |
| OE-03 | Garantir o cenário de aceitação 6.7 | UC-03 = 250 kWh (130 + 120), sem negativo |
| OE-04 | Separar períodos abertos e fechados | Fecho bloqueado com anomalias; tarifa congelada |
| OE-05 | Documentar requisitos, modelos e testes | `docs/01-plano.md` a `docs/05-testes.md` |
| OE-06 | Entregar relatório PDF até 18/12/2026 23h59 | Submissão confirmada por e-mail |
| OE-07 | Preparar defesa e alteração supervisionada | Ensaio cronometrado abaixo de 10 minutos |

---

## 4. Âmbito

### 4.1 Dentro do âmbito

- Autenticação com sessão e quatro perfis: administrador, técnico, gestor e consumidor.
- Cadastro de unidades consumidoras, contadores e equipamentos.
- Registo de leituras com validação temporal e numérica.
- Cálculo de consumo por diferença entre leituras válidas.
- Substituição de contador com leitura final do antigo e inicial do novo.
- Correcção auditada de leituras, preservando valor anterior e motivo.
- Limites de consumo e alertas de anomalia.
- Períodos de facturação simulada com ciclo aberto, em revisão e fechado.
- Tarifas por kWh com vigência e congelamento no fecho.
- Produção solar diária simulada e registro de indisponibilidades.
- Manutenções preventivas e correctivas com custos.
- Relatórios por período, histórico, exportação CSV e impressão.
- Auditoria das operações críticas.

### 4.2 Fora do âmbito

- Leitura automática por sensores reais ou telemetria.
- Emissão de facturas fiscais certificadas.
- Integração com operadores de rede, pagamentos ou bancos.
- Aplicação móvel nativa.
- Notificações por SMS, e-mail ou push.
- Multi-instalação e multi-empresa.
- Previsão de produção com modelos meteorológicos reais.

### 4.3 Pressupostos

| ID | Pressuposto | Estado |
| --- | --- | --- |
| P-01 | As leituras são manuais ou simuladas, sem sensores. | Confirmado no enunciado |
| P-02 | Todos os dados, tarifas e consumos são fictícios. | Confirmado no enunciado |
| P-03 | Existe uma instalação solar partilhada e quatro unidades consumidoras demo. | Assumido para demonstração |
| P-04 | Cada unidade tem no máximo um contador activo por vez. | Assumido |
| P-05 | Os períodos são mensais e não se sobrepõem. | Assumido |
| P-06 | A moeda é o kwanza (Kz) e o preço é por kWh. | Assumido |
| P-07 | Uma tarifa vigente no fim do período é a aplicada ao fecho. | Assumido |
| P-08 | O consumidor só consulta a unidade associada à sua conta. | Assumido |
| P-09 | A instalação e a defesa decorrem em ambiente local com Docker. | Assumido |

Os pressupostos P-03 a P-09 devem ser declarados no relatório como decisões da equipa,
não como requisitos explícitos do enunciado.

---

## 5. Actores e stakeholders

### 5.1 Actores do sistema

| Actor | Descrição | Necessidades principais |
| --- | --- | --- |
| Administrador da instalação | Gere o cadastro e a configuração | Criar unidades, contadores, equipamentos e limites; consultar auditoria |
| Técnico | Opera o terreno e a manutenção | Registar leituras, substituir contadores, corrigir anomalias, registar produção e manutenções |
| Gestor financeiro | Fecha o ciclo de facturação simulada | Criar períodos, definir tarifas, fechar períodos e exportar demonstrativos |
| Utilizador da unidade consumidora | Consome e paga a parte repartida | Consultar o seu consumo, alertas, histórico e demonstrativos |

### 5.2 Stakeholders

| Stakeholder | Interesse |
| --- | --- |
| Comunidade | Repartição justa de custos e transparência nos consumos |
| Docente da disciplina | Cumprimento do enunciado, rastreabilidade e defesa individual |
| Equipa do projecto | Entregar dentro do prazo e dominar toda a solução |
| Instituição | Prova de competências de engenharia e análise de software |

### 5.3 Matriz de acesso por perfil

| Módulo | Administrador | Técnico | Gestor | Consumidor |
| --- | --- | --- | --- | --- |
| Dashboard | Sim | Sim | Sim | Sim (da sua unidade) |
| Unidades | Sim | Não | Não | Não |
| Contadores | Sim | Sim | Não | Não |
| Leituras e correcções | Sim | Sim | Não | Não |
| Equipamentos e manutenções | Sim | Sim | Não | Não |
| Produção | Sim | Sim | Não | Não |
| Períodos | Sim | Não | Sim | Não |
| Tarifas | Sim | Não | Sim | Não |
| Alertas | Sim | Sim | Sim | Sim (da sua unidade) |
| Relatórios e CSV | Sim | Sim | Sim | Sim (da sua unidade) |
| Auditoria | Sim | Não | Não | Não |
| Perfil | Sim | Sim | Sim | Sim |

---

## 6. Fronteira do sistema

```text
        +-----------------------------+
        |  Navegador (HTML/CSS/JS)    |
        +--------------+--------------+
                       | HTTP
        +--------------v--------------+
        |  Aplicação PHP 8.3/Apache   |
        |  Apresentação + Lógica      |
        +--------------+--------------+
                       | PDO
        +--------------v--------------+
        |  MySQL 8.0 (dados fictícios)|
        +-----------------------------+
```

**Dentro:** autenticação, cadastro, leituras, cálculo, alertas, períodos, tarifas,
produção simulada, manutenções, relatórios, exportação e auditoria.

**Fora:** sensores, facturação fiscal, pagamentos, operadores de rede, e-mail/SMS e
aplicações móveis nativas.

Não existem integrações externas obrigatórias. O sistema é autónomo e corre em Docker
Compose com dois serviços: `app` e `db`.

---

## 7. Solução proposta

### 7.1 Tecnologias

| Camada | Tecnologia | Justificação |
| --- | --- | --- |
| Apresentação | HTML5, CSS3 e JavaScript | Interface responsiva sem dependências externas; funciona em qualquer navegador |
| Lógica | PHP 8.3 | Requisito do enunciado; tipagem estrita, PDO e bom suporte em Apache |
| Dados | MySQL 8.0 | Requisito do enunciado; chaves estrangeiras, `CHECK`, `ENUM` e transacções |
| Execução | Docker Compose | Ambiente reprodutível com dois serviços e recarregamento imediato |

### 7.2 Arquitectura em camadas

- **Apresentação:** páginas em `src/`, includes partilhados e assets.
- **Lógica:** serviços em `src/app/Services/` (consumo, leituras, contadores, períodos,
  tarifas, produção, manutenções, relatórios e dashboard).
- **Dados:** `App\Database` com PDO, prepared statements e transacções.
- **Segurança transversal:** `App\Auth`, CSRF, escaping, perfis e auditoria.

### 7.3 Módulos implementados

Dashboard, leituras, contadores, unidades, períodos, tarifas, alertas, equipamentos,
manutenções, produção, relatórios, auditoria e perfil.

---

## 8. MVP

### 8.1 Fluxos essenciais

| Fluxo | Descrição | Regras |
| --- | --- | --- |
| F-A | Registar leitura e calcular consumo | RN-01, RN-02 |
| F-B | Substituir contador somando dois troços | RN-05 |
| F-C | Detectar e corrigir leitura anómala | RN-02, RN-04 |
| F-D | Fechar período e gerar demonstrativo | RN-03 |

### 8.2 Backlog priorizado

| Prioridade | Requisitos | Estado |
| --- | --- | --- |
| Essencial | RF-01, RF-02, RF-03, autenticação | Implementado |
| Importante | RF-04, RF-06, RF-07, RF-08 | Implementado |
| Desejável | RF-05 | Implementado |
| Futuro | Sensores, facturação fiscal, notificações | Fora do âmbito |

### 8.3 Critério de aceitação do MVP

1. Os quatro fluxos executam de ponta a ponta com os dados demo.
2. RN-01 a RN-05 estão implementadas e demonstráveis.
3. O cenário 6.7 devolve 250 kWh (130 + 120), sem consumo negativo.
4. Os testes negativos provam o bloqueio de datas inválidas e consumos negativos.
5. O fecho de período recusa anomalias e congela a tarifa aplicada.

---

## 9. Organização da equipa

| Papel | Responsabilidades | Artefactos |
| --- | --- | --- |
| Gestão de projecto | Cronograma, riscos, comunicação e entrega | `docs/cronograma.md`, relatório |
| Análise e requisitos | Actores, RF/RNF, RN, histórias e rastreabilidade | `docs/01-plano.md`, `docs/02-requisitos.md` |
| Modelação e dados | UML, modelo lógico e físico, dicionário de dados | `docs/03-modelacao.md`, SQL |
| Desenvolvimento | Arquitectura, implementação e revisão de código | `src/`, `README.md` |
| Qualidade e testes | Plano de testes, execução e evidências | `docs/05-testes.md` |
| Relatório e defesa | Redacção, PDF, pen drive e ensaio | Relatório final |

> Os nomes dos membros devem ser atribuídos na primeira reunião. Cada papel tem um
> responsável principal, mas todos devem conseguir explicar e executar qualquer parte.

**Cadência:** reunião curta diária de 15 minutos, revisão cruzada antes de cada commit
relevante e congelação de funcionalidades em 17/12/2026.

---

## 10. Cronograma e marcos

O detalhe por tarefa está em `docs/cronograma.md`. Resumo:

| Fase | Marco | Estado | Data alvo |
| --- | --- | --- | --- |
| F0 Fundação técnica | - | Concluída | 12/12/2026 |
| F1 Planeamento e análise | M1 | Concluída (demonstração em aula pendente) | 13/12/2026 |
| F2 Requisitos | M2 | Próxima | 14/12/2026 |
| F3 Modelação UML e dados | M3 | Pendente | 15/12/2026 |
| F4 Arquitectura e UX | M3 | Pendente | 15/12/2026 |
| F5 Implementação do MVP | M4 | Concluída | 13/12/2026 |
| F6 Testes | M4 | Concluída | 13/12/2026 |
| F7 Relatório e entrega | - | Pendente | 18/12/2026 23h59 |
| F8 Defesa | M5 | Pendente | Semana final |

**Caminho crítico actual:** F1, F2, F3 e F7. O código já está adiantado; a entrega
depende agora da documentação e da rastreabilidade.

---

## 11. Riscos e mitigação

| ID | Risco | Probabilidade | Impacto | Mitigação | Responsável |
| --- | --- | --- | --- | --- | --- |
| R-01 | Documentação atrasar e comprometer o PDF | Alta | Alto | Bloquear 14/12 e 15/12 para F2 e F3; relatório desde cedo | Gestão |
| R-02 | Ambiente Docker falhar noutra máquina | Média | Alto | Testar instalação limpa em 17/12; README com reset | Desenvolvimento |
| R-03 | Cálculo com troca de contador incorrecto | Média | Alto | Caso 6.7 com números fixos e teste automatizado/manual | Qualidade |
| R-04 | Anomalias não bloquearem o fecho | Baixa | Alto | Teste negativo T-05 antes da entrega | Qualidade |
| R-05 | Alteração de tarifa recalcular período fechado | Baixa | Alto | Snapshot no fecho e teste T-07 | Desenvolvimento |
| R-06 | Perda de trabalho ou histórico | Baixa | Alto | Commits frequentes, repositório Git e cópia na pen drive | Todos |
| R-07 | Falta de rastreabilidade no relatório | Média | Alto | Matriz RF/RN/UC/teste actualizada em cada fase | Análise |
| R-08 | Dependência de um único membro | Média | Alto | Revisão cruzada e ensaio individual da defesa | Todos |
| R-09 | Declaração de IA incompleta | Baixa | Médio | Registar ferramenta, finalidade e verificação no relatório | Relatório |

---

## 12. Decisões tecnológicas

| Critério | PHP + MySQL | Java + Oracle | Decisão |
| --- | --- | --- | --- |
| Requisito do enunciado | Permitido | Permitido | Empate |
| Curva de aprendizagem da equipa | Menor | Maior | PHP |
| Ambiente local | Docker simples, imagens leves | Mais configuração e licenças | PHP |
| Persistência relacional | MySQL com integridade e transacções | Oracle robusto, mas pesado | MySQL |
| Tempo até ao MVP | Curto | Longo | PHP |
| Adequação ao domínio | Suficiente para CRUD e cálculos | Sobredimensionado | PHP |

**Decisão:** PHP 8.3 + MySQL 8.0, com PDO e prepared statements. A escolha privilegia
prazo, simplicidade de instalação e cumprimento dos requisitos técnicos mínimos.

Consequências: sem ORM, para manter o SQL explícito e auditável; camada de serviços
própria; Docker Compose para reprodutibilidade.

---

## 13. Critérios de sucesso e evidências

| Critério | Evidência |
| --- | --- |
| MVP funcional | `src/` e demonstração dos quatro fluxos |
| Regras de negócio | `docs/05-testes.md` e serviços em `src/app/Services/` |
| Cenário 6.7 | UC-03 = 250 kWh na pré-visualização e no demonstrativo |
| Testes negativos | T-04 e T-05 documentados |
| Rastreabilidade | Matriz em `docs/02-requisitos.md` |
| Relatório | PDF submetido até 18/12/2026 23h59 |
| Defesa | Demonstração e alteração supervisionada abaixo de 10 minutos |

---

## 14. Gestão de mudanças

- Alterações ao âmbito depois de 15/12/2026 só entram se não comprometerem o relatório.
- Funcionalidades novas ficam congeladas a 17/12/2026.
- Cada mudança relevante é registada em `docs/cronograma.md`, secção de bloqueios e
  decisões, com data e justificação.
- A numeração RF, RNF, RN, UC e T é estável e nunca é reutilizada.

---

## 15. Próximos passos

1. **F2 - Requisitos:** produzir `docs/02-requisitos.md` com 8 a 12 RF priorizados,
   5 RNF mensuráveis, histórias de utilizador, critérios de aceitação e matriz de
   rastreabilidade.
2. **F3 - Modelação:** produzir `docs/03-modelacao.md` com casos de uso, classes,
   sequência, actividades, estados e modelo de dados.
3. **F4 - Arquitectura e UX:** produzir `docs/04-arquitectura.md` com camadas,
   implantação e protótipos.
4. **F7 - Relatório:** consolidar os artefactos e responder à questão de análise.

A F1 fica concluída com este documento. O marco M1 só passa a `[x]` depois da
demonstração em aula e da validação do docente.
