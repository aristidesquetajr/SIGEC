# Enunciado do Projecto Final — SIGEC

> **Fonte:** `tmp/Enunciado_Projecto_07_SIGEC.pdf`
> **Extracção:** texto integral do PDF (5 páginas), convertido para Markdown sem alteração de conteúdo.
> **Data da extracção:** 12 de Dezembro de 2026.

---

## INSTITUTO SUPERIOR POLITÉCNICO METROPOLITANO DE ANGOLA

**Departamento de Ciências Tecnológicas e Engenharias**
**Coordenação do Curso de LCC**

## ENUNCIADO DO PROJECTO FINAL

**ENGENHARIA E ANÁLISE DE SOFTWARE II**

### Projecto 07 — SIGEC

**Sistema de Gestão de Energia Comunitária e Consumo Inteligente (leituras, facturação e alertas)**

---

## 1. Contexto

Uma pequena comunidade é abastecida por uma instalação solar partilhada. As leituras de contadores são anotadas manualmente, os consumos calculados em folhas de cálculo e as anomalias — leituras erradas, consumos excessivos, falhas de equipamento — detectadas tarde.

A comunidade pretende registar consumos, repartir custos de forma justa e gerir a manutenção, sem depender de sensores ou da facturação de um operador real. As medições podem ser manuais ou simuladas.

## 2. Problema

A comunidade pretende implementar uma aplicação Web de registo de leituras, cálculo de consumos, alertas, simulação tarifária e manutenção da instalação energética partilhada.

Em concreto, a solução deve:

- Validar a sequência temporal e numérica das leituras.
- Calcular consumos de forma verificável, incluindo troca de contador.
- Detectar consumos anómalos e falhas de produção.
- Separar períodos abertos de períodos fechados.

Ficam fora do âmbito: leitura automática por sensores reais; emissão de facturas fiscais; integração com operadores de rede.

Não existe uma especificação técnica completa do sistema. Os elementos descritos neste enunciado são um ponto de partida: cabe à equipa compreender o problema, confirmar ou ajustar as necessidades e propor uma solução adequada, justificando os pressupostos assumidos.

## 3. Desafio

Desenvolver um sistema de informação Web, em arquitectura cliente-servidor, que responda ao contexto apresentado (SIGEC), sendo a equipa responsável por planejar o trabalho, analisar o problema, especificar os requisitos, desenhar, codificar e testar a solução.

**Questão de análise a responder no relatório:** Definir a fórmula de consumo e a regra para substituição de contador. Apresentar a fórmula formalmente e ilustrá-la com um caso de teste numérico.

## 4. Tarefas do Estudante

### 4.1. Planear o projecto
Definir âmbito, cronograma, papéis no grupo, riscos e tecnologias escolhidas (Java ou PHP; Oracle ou MySQL).

### 4.2. Analisar o problema
Interpretar o cenário, identificar actores, stakeholders e necessidades; delimitar a fronteira do sistema.

### 4.3. Levantar requisitos
Definir 8 a 12 requisitos funcionais priorizados e, no mínimo, 5 não funcionais mensuráveis (desempenho, segurança, usabilidade, restrições), regras de negócio, histórias de utilizador e critérios de aceitação.

### 4.4. Modelar o sistema
Construir diagramas UML (casos de uso, classes, sequência, actividades e estados) e o modelo lógico e físico da base de dados.

### 4.5. Desenhar a solução
Definir a arquitectura cliente-servidor em camadas, os componentes, a implantação e os protótipos de ecrãs; justificar as escolhas.

### 4.6. Implementar o sistema
Desenvolver a aplicação Web em Java ou PHP, com base de dados Oracle ou MySQL, cobrindo pelo menos 4 fluxos essenciais.

### 4.7. Testar o sistema
Documentar e executar pelo menos 6 testes, incluindo 2 negativos e o cenário mínimo de aceitação (6.7).

## 5. Requisitos Técnicos (mínimos)

- Arquitectura cliente-servidor, organizada em camadas (apresentação, lógica de negócio e dados).
- Persistência em base de dados relacional (Oracle ou MySQL), com chaves, restrições e integridade referencial.
- Cliente Web, acessível por navegador e com interface responsiva.
- Servidor implementado em Java ou PHP.
- Sistema de autenticação (login) com sessão e controlo de acesso por perfil.
- Validação de dados no servidor e tratamento de erros.
- Script SQL de criação da base de dados e dados de demonstração fictícios.

## 6. Requisitos do Sistema

Os elementos seguintes orientam a análise. A equipa deve completá-los, justificar a priorização e delimitar o MVP.

### 6.1. Actores

- **Administrador da instalação:** Gere unidades, contadores, limites e períodos.
- **Técnico:** Regista leituras, substituições de contador e manutenção.
- **Utilizador da unidade consumidora:** Consulta o seu consumo, alertas e demonstrativos.
- **Gestor financeiro:** Define tarifas, fecha períodos e consulta demonstrativos.

### 6.2. Funcionalidades a especificar

- **RF-01 —** Cadastrar unidades consumidoras, contadores e equipamentos. *(Essencial)*
- **RF-02 —** Registar leituras por período e validar a sequência temporal. *(Essencial)*
- **RF-03 —** Calcular o consumo pela diferença entre leituras válidas. *(Essencial)*
- **RF-04 —** Definir limites e gerar alertas de consumo anómalo. *(Importante)*
- **RF-05 —** Registar produção energética simulada e indisponibilidades. *(Desejável)*
- **RF-06 —** Gerir ocorrências de manutenção de equipamentos. *(Importante)*
- **RF-07 —** Simular tarifários e demonstrativos, sem emitir facturas reais. *(Importante)*
- **RF-08 —** Apresentar relatórios mensais e comparações de consumo. *(Importante)*

### 6.3. Regras de negócio mínimas

- **RN-01 —** Uma leitura não pode ter data anterior à leitura precedente sem correcção auditada. *(RF-02)*
- **RN-02 —** Um consumo negativo é tratado como anomalia, nunca como crédito automático. *(RF-03)*
- **RN-03 —** Uma alteração de tarifa não recalcula períodos já fechados. *(RF-07)*
- **RN-04 —** As correcções de leituras mantêm o valor anterior e o motivo. *(RF-02)*
- **RN-05 —** Na substituição de contador regista-se a leitura final do antigo e a inicial do novo. *(RF-01)*

### 6.4. Situações excepcionais obrigatórias

- **EX-01 —** Um contador é substituído e o novo começa com outra leitura inicial. Analisar: cálculo do consumo do período somando os dois troços, sem consumo negativo.
- **EX-02 —** Uma leitura mensal é introduzida com valor inferior à anterior. Analisar: detecção da anomalia, bloqueio do cálculo e fluxo de correcção auditada.

### 6.5. Entidades de domínio sugeridas

- **Unidade:** Habitação ou espaço consumidor.
- **Contador:** Dispositivo de medição associado a uma unidade durante um intervalo de tempo.
- **Leitura:** Valor medido num contador numa data, com estado (válida, corrigida, anómala).
- **Período:** Intervalo de facturação simulada (aberto ou fechado).
- **Tarifa:** Preço por kWh com período de vigência.
- **Produção:** Energia gerada pela instalação (simulada).
- **Alerta:** Sinalização de consumo anómalo ou leitura incoerente.
- **Equipamento:** Painel, inversor, bateria ou outro componente.
- **Manutenção:** Ocorrência de manutenção sobre um equipamento.

Ciclos de vida sugeridos: Período (Aberto → Em revisão → Fechado); Leitura (Registada → Válida | Anómala → Corrigida).

### 6.6. Qualidades e restrições

- Cálculos verificáveis e reprodutíveis.
- Visualização compreensível para utilizadores não técnicos.
- Dados gerados e tarifas fictícias.
- Separação rigorosa entre períodos fechados e abertos.

### 6.7. Cenário mínimo de aceitação

Dado que um contador com leitura final de **5 230 kWh** substituído por outro com leitura inicial de **0 kWh**; quando é registada a leitura de fim de período de **120 kWh** no novo contador; então o consumo do período é calculado somando os dois troços, não surge consumo negativo e a sequência de medições de ambos os dispositivos é consultável.

### 6.8. Fluxos sugeridos para o MVP

- Registar leitura e calcular consumo
- Substituir contador
- Detectar e corrigir leitura anómala
- Fechar período e gerar demonstrativo simulado

## 7. Entregáveis

### 7.1. Relatório técnico
Plano do projecto, análise do problema, requisitos funcionais e não funcionais, regras de negócio, modelos UML, modelo de dados, arquitectura, descrição da solução, testes, matriz de rastreabilidade, resposta à questão de análise e declaração de uso de IA.

### 7.2. Sistema funcional
Código-fonte completo, script SQL, aplicação executável e instruções de instalação.

### 7.3. Defesa do projecto
Apresentação, demonstração funcional e defesa individual, incluindo uma alteração supervisionada ao sistema.

## 8. Requisitos de Entrega

- Relatório no formato PDF.
- Pen drive contendo o relatório e o código, que deve compilar e executar.

## 9. Prazo de Entrega

O relatório deve ser entregue até às **23h59 do dia 18 de Dezembro de 2026** para o e-mail: **osvaldo.justino@pesquisa.unic.co.ao**. A pen drive com o relatório e o código (que deve compilar e executar) deve ser entregue no dia da defesa do projecto.

## 10. Calendário de Acompanhamento

| Marco | Momento | Fase e demonstração em aula |
| --- | --- | --- |
| **M1** | Semanas 1–2 | Planeamento e análise: plano do projecto, actores, fronteira do sistema e primeiros requisitos. |
| **M2** | Semanas 3–4 | Especificação de requisitos: casos de uso, regras de negócio e rastreabilidade. |
| **M3** | Semanas 5–7 | Desenho: modelos UML, base de dados, arquitectura e protótipos de ecrãs. |
| **M4** | Semanas 8–10 | Codificação e teste: MVP, testes e correcção de inconsistências. |
| **M5** | Semana final | Defesa individual, demonstração e alteração supervisionada. |

## 11. Critérios de Avaliação

| Dimensão | Peso |
| --- | --- |
| Análise do problema, levantamento e requisitos | 20% |
| Modelação UML e rastreabilidade | 20% |
| Arquitectura e experiência de utilização | 10% |
| Sistema funcional e aplicação das regras de negócio | 15% |
| Testes e tratamento de excepções | 10% |
| Evidências do processo e transparência | 10% |
| Defesa individual e alteração supervisionada | 15% |

A classificação individual pode diferir entre membros do mesmo grupo, nos termos do regulamento de avaliação da instituição.

## 12. Regras Gerais e Utilização de IA

- Utilizar apenas dados fictícios ou anonimizados; não aceder a sistemas oficiais nem a infra-estruturas reais.
- Respeitar os requisitos técnicos da secção 5; outras tecnologias só com autorização prévia do docente.
- Justificar todos os pressupostos assumidos, indicando o que foi confirmado, simulado ou assumido.
- Manter numeração estável dos artefactos (RF-01, RNF-01, RN-01, UC-01, T-01) e ligar cada regra de negócio a um requisito, a um modelo e a um teste.
- Cada elemento do grupo deve dominar toda a solução e participar nas entregas e na defesa.
- O uso de IA generativa é permitido se for declarado e validado criticamente. É proibido apresentar evidências inventadas, testes não executados ou artefactos que o grupo não saiba explicar. O relatório deve incluir a declaração de uso de IA (ferramenta, finalidade, artefactos afectados, verificação e responsável) ou a indicação «Não foi utilizada».
