# Cronograma de Desenvolvimento — SIGEC

**Projecto:** 07 — Sistema de Gestão de Energia Comunitária e Consumo Inteligente
**Disciplina:** Engenharia e Análise de Software II
**Stack:** PHP 8.3 (servidor) · HTML5 · CSS3 · JavaScript · MySQL 8.0
**Data de referência:** 13 de Dezembro de 2026
**Prazo do relatório:** 18 de Dezembro de 2026, 23h59
**Defesa:** semana final (entrega da pen drive no dia da defesa)

---

## Como usar este cronograma

- `[ ]` — fase/tarefa **pendente**.
- `[x]` — fase/tarefa **concluída e comprovada**.
- Uma fase só passa a `[x]` quando o respectivo **Check de fase** estiver demonstrado com evidência (captura, teste executado, commit ou documento).
- O estado global é actualizado na tabela [Progresso](#progresso).
- **Nunca** marcar uma fase como concluída sem o check de saída. É exactamente isso que o enunciado valoriza em «Evidências do processo e transparência» (10%).

**Regra de ouro:** se o check falhar, a fase continua aberta e a tarefa que falhou fica registada em [Bloqueios](#bloqueios-e-decisões).

---

## Progresso

| Fase | Marco | Estado | Check de saída | Evidência |
| --- | --- | --- | --- | --- |
| F0 — Fundação técnica | — | `[x]` | Docker + BD + login a funcionar | `README.md`, `docker-compose.yml`, `database/*.sql`, commit `e2bfcb5` |
| F1 — Planeamento e análise | M1 | `[x]` | Âmbito, actores, riscos e papéis definidos | `docs/01-plano.md` (demonstração em aula pendente) |
| F2 — Requisitos | M2 | `[x]` | 8–12 RF, 5+ RNF, RN, US e rastreabilidade | `docs/02-requisitos.md` (demonstração em aula pendente) |
| F3 — Modelação UML e dados | M3 | `[x]` | Diagramas UML + modelo lógico/físico | `docs/03-modelacao.md` + `docs/diagramas/` (demonstração em aula pendente) |
| F4 — Arquitectura e UX | M3 | `[x]` | Arquitectura em camadas + protótipos | `docs/04-arquitectura.md` + `docs/diagramas/` (demonstração em aula pendente) |
| F5 — Implementação do MVP | M4 | `[x]` | 4 fluxos essenciais a funcionar | `src/` + `docs/05-testes.md` |
| F6 — Testes | M4 | `[x]` | 6+ testes, 2 negativos, cenário 6.7 | `docs/05-testes.md` |
| F7 — Relatório e entrega | — | `[ ]` | PDF + código + matriz + declaração IA | PDF submetido |
| F8 — Defesa | M5 | `[ ]` | Demonstração + alteração supervisionada | grelha da defesa |

**Progresso actual:** 7 de 9 fases concluídas (78%) — F0, F1, F2, F3, F4, F5 e F6.

**Próxima fase:** **F7 — Relatório e entrega**, seguida de F8 (defesa). O código,
os testes e a documentação técnica estão concluídos; o caminho crítico é agora
compor e submeter o PDF e preparar a demonstração.

---

## 1. Cronograma macro (alinhado ao enunciado)

| Marco | Momentos | Fase | Entregável de aula | Check |
| --- | --- | --- | --- | --- |
| **M1** | Semanas 1–2 | Planeamento e análise | Plano, actores, fronteira, primeiros requisitos | `[ ]` |
| **M2** | Semanas 3–4 | Especificação de requisitos | Casos de uso, regras de negócio, rastreabilidade | `[ ]` |
| **M3** | Semanas 5–7 | Desenho | UML, base de dados, arquitectura, protótipos | `[ ]` |
| **M4** | Semanas 8–10 | Codificação e teste | MVP, testes, correcção de inconsistências | `[ ]` |
| **M5** | Semana final | Defesa | Demonstração + alteração supervisionada | `[ ]` |

> `[x]` só quando a demonstração em aula tiver sido feita e o artefacto estiver no repositório.

---

## 2. Plano de execução detalhado (12–18 Dez 2026)

### F0 — Fundação técnica e ambiente

**Objectivo:** ter o ambiente reprodutível antes de escrever regras de negócio.

- [x] Extrair o texto integral do enunciado (`docs/enunciado-extraido.md`).
- [x] Definir a stack: PHP 8.3 + HTML5 + CSS3 + JavaScript + MySQL 8.0.
- [x] Criar `docker-compose.yml` com os services `app` (PHP/Apache) e `db` (MySQL 8.0).
- [x] Montar `./src` no contentor `app` para reflexão imediata das alterações.
- [x] Criar `database/01-schema.sql` e `database/02-seed.sql`.
- [x] Implementar autenticação, sessão e controlo de acesso por perfil.
- [x] Validar `docker compose up --build` e login com os 4 perfis.
- [x] Registar no README os comandos de arranque, reset e credenciais demo.
- [x] Confirmar recarregamento imediato do código sem rebuild (`docs/05-testes.md` §4).
- [x] Versionar o projecto no Git com commit inicial (`e2bfcb5`).

**Check de fase:**
> `docker compose ps` mostra `app` e `db` saudáveis; `http://localhost:8080` abre o login; editar um ficheiro em `src/` e recarregar o browser mostra a alteração sem rebuild.

---

### F1 — Planeamento e análise (M1)

**Objectivo:** compreender o problema e delimitar o sistema.

- [x] Escrever o plano do projecto: âmbito, objectivos, pressupostos e restrições.
- [x] Identificar actores, stakeholders e necessidades de cada um.
- [x] Delimitar a fronteira do sistema (o que entra e o que fica fora).
- [x] Definir papéis no grupo e responsabilidades por artefacto.
- [x] Registar riscos (técnicos, de prazo, de dados) e mitigação.
- [x] Justificar a escolha PHP + MySQL face a Java/Oracle.
- [x] Definir o MVP: 4 fluxos essenciais (6.8).
- [x] Registar o plano em `docs/01-plano.md` (versão 1.0, 13/12/2026).

**Check de fase:**
> Existe um documento com âmbito, actores, fronteira, papéis, riscos e MVP; cada elemento do grupo consegue explicar o problema em 2 minutos.

---

### F2 — Levantamento e especificação de requisitos (M2)

**Objectivo:** transformar o enunciado em requisitos verificáveis.

- [x] Especificar 8–12 requisitos funcionais priorizados (RF-01…RF-12) com critérios de aceitação.
- [x] Especificar pelo menos 5 requisitos não funcionais mensuráveis (RNF-01…RNF-08): desempenho, segurança, usabilidade, disponibilidade, restrições.
- [x] Formalizar as regras de negócio RN-01…RN-05 e acrescentar as necessárias (RN-06…RN-11).
- [x] Escrever histórias de utilizador no formato «Como… quero… para…».
- [x] Criar a matriz de rastreabilidade RF ↔ RN ↔ UC ↔ modelo ↔ teste.
- [x] Definir o dicionário de dados e os ciclos de vida (período e leitura).
- [x] Registar a especificação em `docs/02-requisitos.md` (versão 1.0, 13/12/2026).

**Check de fase:**
> Qualquer regra de negócio do enunciado tem requisito, caso de uso, modelo e teste associados na matriz; não há RF sem critério de aceitação.

---

### F3 — Modelação UML e base de dados (M3)

**Objectivo:** desenhar antes de codificar e provar que o modelo suporta as regras.

- [x] Diagrama de casos de uso (6 actores, utilizador abstracto e UC-01…UC-14).
- [x] Diagrama de classes (13 entidades, incluindo Alerta, Limite e Auditoria).
- [x] Diagramas de sequência: registar leitura, substituir contador, corrigir anomalia, fechar período.
- [x] Diagrama de actividades do fluxo de leitura/anomalia.
- [x] Diagrama de estados da Leitura e do Período.
- [x] Modelo lógico e físico da BD, alinhado com `database/01-schema.sql`.
- [x] Validar chaves, restrições e integridade referencial no modelo.

**Check de fase:**
> Os tipos de diagramas exigidos existem; o modelo físico corresponde ao SQL; o cenário 6.7 é representável apenas com as entidades desenhadas.

---

### F4 — Arquitectura e experiência de utilização (M3)

**Objectivo:** definir a solução em camadas e os ecrãs antes da implementação final.

- [x] Documentar a arquitectura cliente-servidor em 3 camadas (apresentação, lógica, dados).
- [x] Descrever componentes, responsabilidades e dependências.
- [x] Desenhar o diagrama de implantação (browser → Apache/PHP → MySQL).
- [x] Criar protótipos/wireframes dos ecrãs: login, dashboard, leituras, contadores, períodos, relatórios.
- [x] Definir princípios de usabilidade: linguagem simples, feedback de erro, estados vazios, responsividade.
- [x] Justificar as escolhas tecnológicas e de arquitectura.

> Produzidos quatro diagramas novos: camadas (11), implantação (12), mapa de
> navegação por perfil (13) e seis protótipos de baixa fidelidade (14). A matriz de
> acesso foi verificada com sessões reais e a página de períodos passou a exigir
> administrador ou gestor.

**Check de fase:**
> Um elemento externo percebe, sem explicação, como navegar do login até ao fecho de período usando os protótipos; a arquitectura identifica claramente onde vive cada regra.

---

### F5 — Implementação do MVP (M4)

**Objectivo:** cobrir os 4 fluxos essenciais com as regras aplicadas no servidor.

**Fluxo 1 — Registar leitura e calcular consumo**
- [x] Registo de leitura com data, valor e observação.
- [x] Validação temporal (RN-01) e detecção de consumo negativo (RN-02).
- [x] Cálculo do consumo e apresentação do histórico.

**Fluxo 2 — Substituir contador**
- [x] Registo da leitura final do contador antigo e da leitura inicial do novo (RN-05).
- [x] Associação do novo contador à mesma unidade e ao contador anterior.
- [x] Cálculo do período somando os dois troços, sem consumo negativo.

**Fluxo 3 — Detectar e corrigir leitura anómala**
- [x] Alerta automático para leitura incoerente/consumo negativo.
- [x] Bloqueio do cálculo enquanto a anomalia não for corrigida.
- [x] Correcção auditada com valor anterior e motivo (RN-04).

**Fluxo 4 — Fechar período e gerar demonstrativo simulado**
- [x] Ciclo Aberto → Em revisão → Fechado.
- [x] Bloqueio do fecho com anomalias por resolver.
- [x] Snapshot da tarifa no fecho; alterações futuras não recalculam (RN-03).
- [x] Demonstrativo por unidade e relatório mensal.

**Transversal**
- [x] Login, sessão e perfis (administrador, técnico, gestor, consumidor).
- [x] Validação no servidor, CSRF, PDO com prepared statements e escaping na saída.
- [x] Interface responsiva e navegação por perfil.
- [x] Revisão final de consistência visual e mensagens de erro.

**Check de fase:**
> Os 4 fluxos são executáveis de ponta a ponta com os dados demo; as 5 RN do enunciado estão implementadas e demonstráveis; o cenário 6.7 devolve 250 kWh (130 + 120) sem valor negativo.

---

### F6 — Testes e tratamento de excepções (M4)

**Objectivo:** provar que o sistema se comporta bem, inclusive quando falha.

- [x] Plano de testes com pelo menos 6 casos (T-01…T-06), 2 negativos.
- [x] T-01: login válido/inválido e acesso por perfil.
- [x] T-02: registo de leitura válida e cálculo do consumo.
- [x] T-03: substituição de contador e soma dos dois troços (cenário 6.7).
- [x] T-04 (**negativo**): leitura com data anterior à precedente é rejeitada (RN-01).
- [x] T-05 (**negativo**): leitura inferior à anterior gera anomalia e bloqueia o cálculo (EX-02/RN-02).
- [x] T-06: correcção auditada mantém valor e motivo; fecho de período gera demonstrativo.
- [x] T-07: alteração de tarifa não altera período fechado (RN-03).
- [x] Registar evidências (saída esperada vs obtida) e corrigir inconsistências (`docs/05-testes.md`).

**Check de fase:**
> Todos os testes passam na versão entregue; os 2 negativos provam o bloqueio; o cenário mínimo de aceitação está reproduzido com números.

---

### F7 — Relatório, rastreabilidade e entrega

**Objectivo:** empacotar a solução e provar o processo.

- [ ] Escrever o relatório técnico com todas as secções de 7.1.
- [ ] Responder formalmente à questão de análise (fórmula + caso numérico do cenário 6.7).
- [ ] Incluir a matriz de rastreabilidade completa.
- [ ] Incluir a declaração de uso de IA (ferramenta, finalidade, artefactos, verificação, responsável) ou «Não foi utilizada».
- [ ] Revisão cruzada: cada membro explica todas as partes.
- [ ] Exportar o relatório em PDF.
- [ ] Preparar a pen drive: relatório + código + script SQL + instruções.
- [ ] Testar a instalação numa máquina limpa (`docker compose up --build`).

**Check de fase:**
> PDF submetido até 18/12/2026 23h59; pen drive testada; instalação limpa funciona sem passos manuais em falta.

---

### F8 — Defesa e alteração supervisionada (M5)

- [ ] Preparar apresentação (problema → solução → demonstração → conclusão).
- [ ] Ensaiar a demonstração dos 4 fluxos em menos de 10 minutos.
- [ ] Preparar respostas sobre fórmula, troca de contador, RN-03 e testes negativos.
- [ ] Ensaiar uma alteração supervisionada (ex.: novo limite, nova tarifa, novo campo/relatório).
- [ ] Confirmar que todos os membros sabem executar a alteração.

**Check de fase:**
> Demonstração sem bloqueios; alteração supervisionada aplicada em menos de 10 minutos e explicada por qualquer membro.

---

## 3. Agenda diária sugerida (12–18 Dez)

| Dia | Manhã | Tarde | Noite | Check do dia |
| --- | --- | --- | --- | --- |
| **Sáb 12** | F0: ambiente, Docker, BD | F0/F1: autenticação, plano | F1: requisitos iniciais | Ambiente sobe e login funciona |
| **Dom 13** | F2: RF/RNF/RN/US | F2: matriz de rastreabilidade | F3: casos de uso e classes | Requisitos fechados |
| **Seg 14** | F3: sequência/estados | F4: arquitectura e protótipos | F5: fluxo de leituras | Fluxo 1 demonstrável |
| **Ter 15** | F5: substituição de contador | F5: anomalias e correcções | F5: períodos/tarifas | Fluxos 2 e 3 demonstráveis |
| **Qua 16** | F5: fecho/demonstrativos | F5: relatórios e acabamento | F6: testes T-01…T-04 | Fluxo 4 e 4 testes |
| **Qui 17** | F6: T-05…T-07 e correcções | F7: relatório | F7: revisão e PDF | Testes concluídos |
| **Sex 18** | F7: revisão final, pen drive | F7: **submissão até 23h59** | F8: ensaio da defesa | Entregáveis completos |

> Ajustar em função do calendário real do grupo; a ordem crítica é F2 → F3 → F5 → F6 → F7.

---

## 4. Dependências e caminho crítico

```text
F0 (ambiente)
  └─> F1 (plano) ─> F2 (requisitos) ─> F3 (UML/dados)
                                        ├─> F4 (arquitectura/UX)
                                        └─> F5 (MVP)
                                              └─> F6 (testes)
                                                    └─> F7 (relatório/entrega)
                                                          └─> F8 (defesa)
```

- **Caminho crítico:** F2 → F3 → F5 → F6 → F7.
- **Paralelizável:** F4 (protótipos) com F5; F6 (guiões) com F5; redacção do relatório ao longo de todas as fases.
- **Bloqueio comum:** só se pode fechar período se não existirem anomalias por resolver — testar cedo com os dados demo.

---

## 5. Riscos e mitigação

| Risco | Prob. | Impacto | Mitigação | Responsável |
| --- | --- | --- | --- | --- |
| Prazo curto até 18/12 | Alta | Alto | Priorizar os 4 fluxos do MVP; congelar funcionalidades em 17/12 | Todos |
| Ambiente Docker não sobe na máquina de outro membro | Média | Alto | Testar instalação limpa em 17/12; documentar no README | Dev/Ops |
| Cálculo de consumo com troca de contador incorrecto | Média | Alto | Caso de teste 6.7 automatizado/manual com números fixos | Lógica |
| Anomalias não bloqueiam o fecho | Média | Alto | Teste negativo T-05 obrigatório antes de F5 | QA |
| Relatório sem rastreabilidade | Média | Alto | Matriz actualizada em cada fase, não no fim | Gestão |
| Perda de trabalho | Baixa | Alto | Commits frequentes; branch por fase; cópia da pen drive | Todos |
| Alteração de tarifa recalcular período fechado | Baixa | Alto | Snapshot no fecho + T-07 | Lógica |

---

## 6. Definição de concluído (Definition of Done)

Uma fase só é marcada `[x]` quando:

1. O artefacto existe no repositório e está versionado.
2. O **Check de fase** foi executado e tem evidência.
3. Outro membro consegue reproduzir o resultado sem ajuda.
4. Não há erros PHP/MySQL em `docker compose logs`.
5. A matriz de rastreabilidade foi actualizada (quando aplicável).

---

## 7. Bloqueios e decisões

Registar aqui tudo o que impediu o check de uma fase, com data e decisão.

| Data | Fase | Bloqueio | Decisão | Estado |
| --- | --- | --- | --- | --- |
| 12/12/2026 | F0 | Docker daemon não estava a correr na máquina local | Arrancar Docker Desktop antes do `docker compose up` | Resolvido |
| 13/12/2026 | F5/F6 | 5 inconsistências detectadas na validação (PDO, CSV, alerta de produção, warning em contadores) | Corrigidas e suite repetida sobre base limpa — ver `docs/05-testes.md` §5 | Resolvido |

---

## 8. Comandos de referência

```bash
# Arrancar
docker compose up -d --build

# Ver estado e logs
docker compose ps
docker compose logs -f app
docker compose logs -f db

# Parar
docker compose down

# Reset total da base de dados (apaga o volume)
docker compose down -v
docker compose up -d --build

# Entrar no MySQL
docker compose exec db mysql -u sigec -psigec sigec

# Verificar o PHP
docker compose exec app php -v
```

---

## 9. Registo de execução

| Data | Fase | Acção | Evidência |
| --- | --- | --- | --- |
| 12/12/2026 | F0 | Extração do enunciado, stack e ambiente Docker definidos | `docs/enunciado-extraido.md` |
| 13/12/2026 | F0 | `app` e `db` saudáveis; login nos 4 perfis; live reload validado | `docker compose ps`, `docs/05-testes.md` |
| 13/12/2026 | F5 | MVP com leituras, substituição de contador, correcção auditada, períodos, tarifas, alertas, equipamentos, manutenções, produção e relatórios | `src/` |
| 13/12/2026 | F6 | 10 testes executados, incluindo 2 negativos; cenário 6.7 = 250 kWh | `docs/05-testes.md` |
| 13/12/2026 | F0/F5/F6 | Commit inicial do projecto | `e2bfcb5` |
| 13/12/2026 | F1 | Plano do projecto com âmbito, actores, fronteira, papéis, riscos e MVP | `docs/01-plano.md` |
| 13/12/2026 | F2 | 12 RF, 8 RNF, RN-01…RN-11, 14 UC, 12 US e matriz de rastreabilidade | `docs/02-requisitos.md` |
| 13/12/2026 | F3 | 10 diagramas draw.io (casos de uso, classes, 4 sequências, actividades, 2 estados, dados) e modelo lógico/físico validado | `docs/03-modelacao.md`, `docs/diagramas/` |
| 13/12/2026 | F4 | Arquitectura em camadas, implantação, navegação por perfil, 6 protótipos e matriz de acesso verificada | `docs/04-arquitectura.md`, `docs/diagramas/11…14` |

**Próximo passo:** abrir F7 e compor o relatório final com o enunciado, o plano, os
requisitos, a modelação, a arquitectura, os testes, a matriz de rastreabilidade e a
declaração de uso de IA, para submissão até 18/12/2026 às 23h59. Os marcos M1, M2 e
M3 continuam abertos até à demonstração em aula, apesar de os artefactos já estarem
no repositório.
