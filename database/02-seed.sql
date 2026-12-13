-- ============================================================
-- SIGEC — Dados de demonstração (fictícios)
-- Executado automaticamente após 01-schema.sql no primeiro arranque.
--
-- Credenciais (password em texto simples -> hash bcrypt):
--   admin@sigec.ao       / Admin@123       (administrador)
--   tecnico@sigec.ao     / Tecnico@123     (técnico)
--   gestor@sigec.ao      / Gestor@123      (gestor financeiro)
--   consumidor@sigec.ao  / Consumidor@123  (consumidor da UC-01)
-- ============================================================

USE sigec;
SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- Unidades consumidoras
-- ------------------------------------------------------------
INSERT INTO unidades (id, codigo, designacao, morada, ativo) VALUES
(1, 'UC-01', 'Habitação A — Bloco 1', 'Rua das Acácias, Lote 12', 1),
(2, 'UC-02', 'Habitação B — Bloco 1', 'Rua das Acácias, Lote 14', 1),
(3, 'UC-03', 'Centro Comunitário', 'Praça da Comunidade, Lote 1', 1),
(4, 'UC-04', 'Habitação C — Bloco 2', 'Rua do Poente, Lote 8', 1);

-- ------------------------------------------------------------
-- Utilizadores (hashes bcrypt gerados localmente)
-- ------------------------------------------------------------
INSERT INTO utilizadores (id, nome, email, senha_hash, perfil, unidade_id, ativo) VALUES
(1, 'Administrador SIGEC', 'admin@sigec.ao',
 '$2y$10$zaQe1kKs2IAUrEtzTEY1SOqEVluZKi2tPK3/3Rya/67p2zLdG9oly', 'administrador', NULL, 1),
(2, 'Técnico de Campo', 'tecnico@sigec.ao',
 '$2y$10$uRkzRETb.hHxf6arMh92d.KjuIqo0hqO2kOGOvIVtvkewMb/LKr1m', 'tecnico', NULL, 1),
(3, 'Gestor Financeiro', 'gestor@sigec.ao',
 '$2y$10$ERKtHPwAOADRyql.iODnleMCVRdDbFi1kfIyY94KXVdNIc0OaD0ZW', 'gestor', NULL, 1),
(4, 'Maria Consumidora', 'consumidor@sigec.ao',
 '$2y$10$LEwFm9PbIRwEO1uu2Bd7L.FX2.ZvUQrbMm2LM4ssJErneJ/7IlhUe', 'consumidor', 1, 1);

-- ------------------------------------------------------------
-- Tarifas
-- ------------------------------------------------------------
INSERT INTO tarifas (id, nome, preco_kwh, vigencia_inicio, vigencia_fim, criado_por) VALUES
(1, 'Tarifa Comunitária 2025', 50.0000, '2025-01-01', '2025-12-31', 3),
(2, 'Tarifa Comunitária 2026', 60.0000, '2026-01-01', '2026-12-31', 3);

-- ------------------------------------------------------------
-- Períodos (Nov/2026 fechado; Dez/2026 aberto)
-- ------------------------------------------------------------
INSERT INTO periodos (id, referencia, data_inicio, data_fim, estado, tarifa_id, preco_kwh_aplicado, fechado_em, fechado_por) VALUES
(1, '2026-11', '2026-11-01', '2026-11-30', 'fechado', 2, 60.0000, '2026-12-01 09:00:00', 3),
(2, '2026-12', '2026-12-01', '2026-12-31', 'aberto', NULL, NULL, NULL, NULL);

-- ------------------------------------------------------------
-- Contadores
-- ------------------------------------------------------------
INSERT INTO contadores
    (id, unidade_id, numero_serie, leitura_inicial, data_instalacao, data_remocao, estado, contador_anterior_id) VALUES
(1, 1, 'M-001', 0.00, '2025-01-01', NULL, 'ativo', NULL),
(2, 2, 'M-002', 0.00, '2025-01-01', NULL, 'ativo', NULL),
(3, 3, 'M-003A', 4900.00, '2025-01-01', '2026-12-06', 'substituido', NULL),
(5, 4, 'M-004', 100.00, '2025-06-01', NULL, 'ativo', NULL);

INSERT INTO contadores
    (id, unidade_id, numero_serie, leitura_inicial, data_instalacao, data_remocao, estado, contador_anterior_id) VALUES
(4, 3, 'M-003B', 0.00, '2026-12-06', NULL, 'ativo', 3);

-- ------------------------------------------------------------
-- Leituras
--   Baseline de Nov/2026: 31/10/2026
--   Nov/2026 fechado: consumos 140, 60, 120 e 50 kWh
--   Dez/2026: leituras correntes + cenário 6.7 (troca de contador)
--   Leitura 14 é anómala (275 < 300) para demonstrar EX-02.
-- ------------------------------------------------------------
INSERT INTO leituras
    (id, contador_id, periodo_id, data_leitura, valor, estado, consumo_kwh, observacao, motivo_correcao, corrigida_de_id, registado_por, criado_em) VALUES
-- UC-01 / M-001
(1, 1, NULL, '2026-10-31', 980.00, 'valida', NULL, 'Leitura de referência de Outubro', NULL, NULL, 2, '2026-10-31 18:00:00'),
(2, 1, 1,    '2026-11-30', 1120.00, 'valida', 140.00, 'Leitura de fim de período', NULL, NULL, 2, '2026-11-30 18:00:00'),
(3, 1, 2,    '2026-12-10', 1205.00, 'valida', 85.00, 'Leitura mensal de Dezembro', NULL, NULL, 2, '2026-12-10 18:00:00'),
-- UC-02 / M-002
(4, 2, NULL, '2026-10-31', 480.00, 'valida', NULL, 'Leitura de referência de Outubro', NULL, NULL, 2, '2026-10-31 18:05:00'),
(5, 2, 1,    '2026-11-30', 540.00, 'valida', 60.00, 'Leitura de fim de período', NULL, NULL, 2, '2026-11-30 18:05:00'),
(6, 2, 2,    '2026-12-09', 610.00, 'valida', 70.00, 'Leitura mensal de Dezembro', NULL, NULL, 2, '2026-12-09 18:05:00'),
-- UC-03 / M-003A (contador antigo, substituído em 06/12/2026)
(7, 3, NULL, '2026-10-31', 4980.00, 'valida', NULL, 'Leitura de referência de Outubro', NULL, NULL, 2, '2026-10-31 18:10:00'),
(8, 3, 1,    '2026-11-30', 5100.00, 'valida', 120.00, 'Leitura de fim de período', NULL, NULL, 2, '2026-11-30 18:10:00'),
(9, 3, 2,    '2026-12-05', 5180.00, 'valida', 80.00, 'Leitura antes da substituição', NULL, NULL, 2, '2026-12-05 17:00:00'),
(10, 3, 2,   '2026-12-06', 5230.00, 'valida', 50.00, 'Leitura final do contador antigo (RN-05)', NULL, NULL, 2, '2026-12-06 09:00:00'),
-- UC-03 / M-003B (contador novo, leitura inicial 0)
(11, 4, 2,   '2026-12-12', 120.00, 'valida', 120.00, 'Leitura de fim de período no contador novo (cenário 6.7)', NULL, NULL, 2, '2026-12-12 18:15:00'),
-- UC-04 / M-004
(12, 5, NULL, '2026-10-31', 250.00, 'valida', NULL, 'Leitura de referência de Outubro', NULL, NULL, 2, '2026-10-31 18:20:00'),
(13, 5, 1,    '2026-11-30', 300.00, 'valida', 50.00, 'Leitura de fim de período', NULL, NULL, 2, '2026-11-30 18:20:00'),
(14, 5, 2,    '2026-12-08', 275.00, 'anomala', NULL, 'Leitura inferior à anterior — sujeita a correcção auditada (EX-02)', NULL, NULL, 2, '2026-12-08 18:20:00');

-- ------------------------------------------------------------
-- Demonstrativos do período Nov/2026 (fechado)
-- ------------------------------------------------------------
INSERT INTO demonstrativos
    (id, periodo_id, unidade_id, consumo_kwh, preco_kwh, valor, gerado_em) VALUES
(1, 1, 1, 140.00, 60.0000, 8400.00, '2026-12-01 09:00:00'),
(2, 1, 2, 60.00,  60.0000, 3600.00, '2026-12-01 09:00:00'),
(3, 1, 3, 120.00, 60.0000, 7200.00, '2026-12-01 09:00:00'),
(4, 1, 4, 50.00,  60.0000, 3000.00, '2026-12-01 09:00:00');

-- ------------------------------------------------------------
-- Equipamentos
-- ------------------------------------------------------------
INSERT INTO equipamentos
    (id, designacao, tipo, numero_serie, estado, instalado_em, notas) VALUES
(1, 'Painel solar principal', 'painel', 'PV-001', 'operacional', '2024-11-15', 'Conjunto de 8 painéis de 450 W.'),
(2, 'Inversor híbrido 5 kW', 'inversor', 'INV-001', 'operacional', '2024-11-15', 'Inversor principal da instalação.'),
(3, 'Bateria de lítio 10 kWh', 'bateria', 'BAT-001', 'operacional', '2024-11-20', 'Armazenamento comunitário.'),
(4, 'Módulo de comunicação', 'outro', 'COM-001', 'avariado', '2024-12-01', 'Recolha manual de leituras enquanto avariado.');

-- ------------------------------------------------------------
-- Manutenções
-- ------------------------------------------------------------
INSERT INTO manutencoes
    (id, equipamento_id, tipo, data_inicio, data_fim, descricao, estado, custo, responsavel, registado_por) VALUES
(1, 2, 'preventiva', '2026-11-20', '2026-11-20',
 'Limpeza, verificação de ligações e actualização de firmware do inversor.',
 'concluida', 15000.00, 'Técnico João', 2),
(2, 4, 'corretiva', '2026-12-10', NULL,
 'Substituição do módulo de comunicação avariado. Equipamento em análise.',
 'em_curso', NULL, 'Equipa técnica', 2),
(3, 1, 'preventiva', '2026-12-15', NULL,
 'Limpeza programada dos painéis solares e inspecção visual.',
 'aberta', NULL, 'Técnico João', 2);

-- ------------------------------------------------------------
-- Produção simulada (Dezembro/2026)
-- ------------------------------------------------------------
INSERT INTO producoes (data, energia_kwh, fonte, indisponivel, motivo, registado_por) VALUES
('2026-12-01', 12.50, 'solar', 0, NULL, 2),
('2026-12-02', 13.20, 'solar', 0, NULL, 2),
('2026-12-03', 11.80, 'solar', 0, NULL, 2),
('2026-12-04', 14.10, 'solar', 0, NULL, 2),
('2026-12-05', 15.00, 'solar', 0, NULL, 2),
('2026-12-06', 10.40, 'solar', 0, NULL, 2),
('2026-12-07',  9.90, 'solar', 0, NULL, 2),
('2026-12-08',  0.00, 'solar', 1, 'Nebulosidade intensa e paragem do inversor', 2),
('2026-12-09', 12.00, 'solar', 0, NULL, 2),
('2026-12-10', 13.60, 'solar', 0, NULL, 2),
('2026-12-11', 14.20, 'solar', 0, NULL, 2),
('2026-12-12', 12.80, 'solar', 0, NULL, 2);

-- ------------------------------------------------------------
-- Limites de consumo
-- ------------------------------------------------------------
INSERT INTO limites_consumo (id, unidade_id, valor_max_kwh, ativo) VALUES
(1, NULL, 200.00, 1),  -- limite global
(2, 3,    100.00, 1);  -- limite específico do Centro Comunitário

-- ------------------------------------------------------------
-- Alertas
-- ------------------------------------------------------------
INSERT INTO alertas
    (id, unidade_id, contador_id, leitura_id, tipo, severidade, mensagem, resolvido, criado_em) VALUES
(1, 3, 4, 11, 'consumo_excessivo', 'media',
 'Consumo de 120,00 kWh acima do limite de 100,00 kWh definido para a UC-03.',
 0, '2026-12-12 18:15:00'),
(2, 4, 5, 14, 'consumo_negativo', 'alta',
 'Leitura de 275,00 kWh inferior à anterior (300,00 kWh). Consumo negativo bloqueado; é necessária correcção auditada.',
 0, '2026-12-08 18:20:00'),
(3, NULL, NULL, NULL, 'falha_producao', 'media',
 'Produção indisponível em 08/12/2026: nebulosidade intensa e paragem do inversor.',
 0, '2026-12-08 20:00:00');

-- ------------------------------------------------------------
-- Auditoria inicial
-- ------------------------------------------------------------
INSERT INTO auditoria (utilizador_id, acao, entidade, entidade_id, detalhe, ip, criado_em) VALUES
(3, 'periodo_fechar', 'periodos', 1,
 '{"referencia":"2026-11","preco_kwh":60,"unidades":4}', '127.0.0.1', '2026-12-01 09:00:00'),
(2, 'contador_substituir', 'contadores', 3,
 '{"novo_contador":4,"leitura_final":5230,"leitura_inicial":0}', '127.0.0.1', '2026-12-06 09:00:00'),
(2, 'leitura_registar', 'leituras', 14,
 '{"valor":275,"estado":"anomala","motivo":"valor inferior à leitura anterior"}', '127.0.0.1', '2026-12-08 18:20:00');
