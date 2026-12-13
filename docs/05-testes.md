# Testes e evidências — SIGEC

**Data de execução:** 13 de Dezembro de 2026
**Ambiente:** Docker Compose (PHP 8.3.37 / Apache 2.4.71 / MySQL 8.0)
**Base de dados:** volume recriado (`docker compose down -v`) com `01-schema.sql` + `02-seed.sql`
**URL testada:** <http://localhost:8080>

> Todos os testes foram executados sobre a base demo limpa. Os pedidos HTTP foram
> feitos com `curl` mantendo sessão e token CSRF, tal como o browser faria.

---

## 1. Testes funcionais

| ID | Cenário | Passos | Resultado esperado | Resultado obtido | Estado |
| --- | --- | --- | --- | --- | --- |
| **T-01** | Login e perfis | Login com os 4 utilizadores; abrir páginas de cada perfil; tentar páginas de outro perfil | Cada perfil entra no dashboard; páginas proibidas redireccionam para o login | 4 logins `302 → dashboard`; todas as páginas permitidas `200`; acessos indevidos `302` | ✅ |
| **T-02** | Registo de leitura e consumo | Registar leitura 25 kWh no contador novo; abrir pré-visualização do período | Leitura aceite; consumo = diferença face à anterior | `Leitura registada com sucesso. Consumo calculado: 25,00 kWh.` | ✅ |
| **T-03** | Substituição de contador (cenário 6.7) | Pré-visualizar 2026-12 na base demo | UC-03 = 250 kWh (130 + 120), sem negativo | UC-03 = `250,00`; troços `130,00` (M-003A) + `120,00` (M-003B) | ✅ |
| **T-04** | Leitura com data retroactiva (negativo) | POST leitura `2026-11-01` no contador 1 (última `2026-12-10`) | Rejeição com mensagem RN-01; nada gravado | `alert--erro`, leitura não inserida | ✅ |
| **T-05** | Leitura inferior à anterior (negativo) | POST leitura `1000` no contador 1 (anterior `1205`) | Leitura gravada como `anomala`, alerta `consumo_negativo` alta, consumo bloqueado | Leitura `#15` estado `anomala`; alerta `#4` severidade `alta` | ✅ |
| **T-06** | Correcção auditada | Corrigir a leitura anómala com motivo (275 → 315) | Nova leitura `valida`, original `corrigida`, motivo e valor anterior preservados; alerta resolvido | Leitura `#16` `valida`, `corrigida_de_id=14`, motivo gravado; consumo `15,00 kWh`; alerta resolvido | ✅ |
| **T-07** | Fecho de período e snapshot (RN-03) | Fechar 2026-12; criar tarifa 2027 a 65 Kz; consultar período | Fecho recusado com anomalias; depois 4 demonstrativos; tarifa do período mantém 60 Kz | Recusa `Existem 2 leitura(s) anómala(s)`; após correcções: `4 demonstrativo(s) … 60,00 Kz/kWh`; tarifa nova não altera `preco_kwh_aplicado=60.0000` | ✅ |
| **T-08** | Exportação CSV | `GET /actions/relatorio_csv.php?periodo=2` | CSV com BOM, `;` e vírgula decimal | `HTTP 200`, BOM + cabeçalho `Período;Unidade;…;Valor (Kz)` | ✅ |
| **T-09** | Equipamentos e manutenções | Criar equipamento, manutenção correctiva, iniciar e concluir com custo | Equipamento e manutenção criados; manutenção concluída com data e custo | `#4` `concluida`, custo `12.500,00`, equipamento reposto `operacional` | ✅ |
| **T-10** | Produção e alerta de falha | Registar dia indisponível com motivo; depois repor produção | Alerta `falha_producao` criado e resolvido ao repor | Alerta com data criado; reposto `energia=11,40`, alerta `resolvido=1` | ✅ |

---

## 2. Cenário mínimo de aceitação (enunciado 6.7)

Dados da base demo:

| Contador | Leitura anterior | Leitura final | Troço |
| --- | --- | --- | --- |
| `M-003A` (UC-03) | 5100 kWh (30/11) | 5230 kWh (06/12) | 130 kWh |
| `M-003B` (UC-03) | 0 kWh (inicial) | 120 kWh (12/12) | 120 kWh |

**Consumo de Dezembro = 130 + 120 = 250 kWh** — confirmado na pré-visualização do
período 2026-12 e no demonstrativo gerado no fecho (`consumo_kwh = 250.00`).

O contador `M-003B` tem `contador_anterior_id = 3`, provando a cadeia de medição (RN-05).

---

## 3. Testes de protecção

| Verificação | Resultado |
| --- | --- |
| Acesso sem sessão a `dashboard.php` | `302 → /login.php` |
| Técnico em `unidades.php` e `auditoria.php` (só admin) | `302` (bloqueado) |
| Consumidor em `leituras.php` e `periodos.php` | `302` (bloqueado) |
| Gestor em `leituras.php` | `302` (bloqueado) |
| POST sem token CSRF | Rejeitado por `csrf_check()` |
| Consumidor vê apenas alertas da sua unidade | Filtro por `unidade_id` aplicado no `header.php` e `alertas.php` |

---

## 4. Consistência técnica

- Todas as páginas dos 4 perfis devolveram `200` sem `Warning`, `Notice`, `Deprecated`,
  `Fatal error` ou `SQLSTATE` no HTML.
- `docker compose logs app` sem avisos PHP após a validação final.
- **Live reload:** adicionar `<!-- LIVE-RELOAD-CHECK -->` a `src/includes/footer.php`
  apareceu imediatamente no dashboard; removido, desapareceu. Sem rebuild.

---

## 5. Inconsistências encontradas e corrigidas durante a validação

| # | Sintoma | Causa | Correcção |
| --- | --- | --- | --- |
| 1 | `tarifas.php` devolvia `500 SQLSTATE[HY093]` | Placeholder nomeado `:data` repetido na mesma consulta com *native prepares* | Placeholders distintos (`:data`, `:data2`) em `tarifas.php`, `PeriodoService`, `ConsumoService` |
| 2 | Correcção de leitura devolvia `500` | `:id` e `:data` repetidos em `leituraAnterior` / `leituraPosterior` | Placeholders distintos (`:data2`, `:id2`) |
| 3 | Exportação CSV devolvia *fatal error* | `relatorio_csv.php` incluía `actions/bootstrap.php` | Corrigido para `__DIR__ . '/../bootstrap.php'` |
| 4 | Repor produção não resolvia o alerta de falha | Mensagem do alerta não continha a data usada no `LIKE` | Mensagem passou a incluir `dd/mm/yyyy`, alinhada com o seed |
| 5 | `contadores.php` emitia *Undefined array key "ultima_leitura"* | Consulta `$ativos` não seleccionava a última leitura | Subconsulta `ultima_leitura` adicionada |

Após as correcções, a suite foi repetida sobre base limpa e todos os testes passaram.

---

## 6. Comandos usados

```bash
# Base limpa
docker compose down -v
docker compose up -d

# Estado
docker compose ps
docker compose logs app

# Consultas de verificação
docker compose exec db mysql -usigec -psigec sigec -e "SELECT * FROM demonstrativos"
```

---

## 7. Conclusão

- Os 4 fluxos essenciais do MVP funcionam de ponta a ponta.
- As 5 regras de negócio (RN-01…RN-05) estão implementadas e demonstráveis.
- O cenário 6.7 devolve exactamente **250 kWh** sem consumo negativo.
- Os testes negativos provam o bloqueio de datas inválidas e de consumos negativos.
- O fecho de período respeita anomalias e congela a tarifa (RN-03).
