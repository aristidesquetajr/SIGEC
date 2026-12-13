-- ============================================================
-- SIGEC — Sistema de Gestão de Energia Comunitária
-- Esquema físico da base de dados (MySQL 8.0)
-- Executado automaticamente pelo contentor db no primeiro arranque.
-- ============================================================

CREATE DATABASE IF NOT EXISTS sigec
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE sigec;
SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- Unidades consumidoras
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS unidades (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    codigo        VARCHAR(20)  NOT NULL,
    designacao    VARCHAR(150) NOT NULL,
    morada        VARCHAR(200) NOT NULL DEFAULT '',
    ativo         TINYINT(1)   NOT NULL DEFAULT 1,
    criado_em     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_unidades_codigo (codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Utilizadores e perfis de acesso
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS utilizadores (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome          VARCHAR(120) NOT NULL,
    email         VARCHAR(180) NOT NULL,
    senha_hash    VARCHAR(255) NOT NULL,
    perfil        ENUM('administrador','tecnico','gestor','consumidor') NOT NULL,
    unidade_id    INT UNSIGNED NULL,
    ativo         TINYINT(1)   NOT NULL DEFAULT 1,
    ultimo_acesso DATETIME     NULL,
    criado_em     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_utilizadores_email (email),
    KEY idx_utilizadores_perfil (perfil),
    CONSTRAINT fk_utilizadores_unidade
        FOREIGN KEY (unidade_id) REFERENCES unidades (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Tarifas (preço por kWh com vigência)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tarifas (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome            VARCHAR(100)  NOT NULL,
    preco_kwh       DECIMAL(10,4) NOT NULL,
    vigencia_inicio DATE          NOT NULL,
    vigencia_fim    DATE          NULL,
    criado_por      INT UNSIGNED  NULL,
    criado_em       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_tarifas_vigencia (vigencia_inicio, vigencia_fim),
    CONSTRAINT chk_tarifas_preco CHECK (preco_kwh >= 0),
    CONSTRAINT chk_tarifas_vigencia CHECK (vigencia_fim IS NULL OR vigencia_fim >= vigencia_inicio),
    CONSTRAINT fk_tarifas_utilizador
        FOREIGN KEY (criado_por) REFERENCES utilizadores (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Períodos de facturação simulada
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS periodos (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    referencia          VARCHAR(20)  NOT NULL,
    data_inicio         DATE         NOT NULL,
    data_fim            DATE         NOT NULL,
    estado              ENUM('aberto','em_revisao','fechado') NOT NULL DEFAULT 'aberto',
    tarifa_id           INT UNSIGNED NULL,
    preco_kwh_aplicado  DECIMAL(10,4) NULL,
    fechado_em          DATETIME     NULL,
    fechado_por         INT UNSIGNED NULL,
    criado_em           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_periodos_referencia (referencia),
    KEY idx_periodos_datas (data_inicio, data_fim),
    KEY idx_periodos_estado (estado),
    CONSTRAINT chk_periodos_datas CHECK (data_fim >= data_inicio),
    CONSTRAINT fk_periodos_tarifa
        FOREIGN KEY (tarifa_id) REFERENCES tarifas (id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_periodos_fechado_por
        FOREIGN KEY (fechado_por) REFERENCES utilizadores (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Contadores (um contador pode ser substituído; guarda-se a cadeia)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS contadores (
    id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    unidade_id           INT UNSIGNED NOT NULL,
    numero_serie         VARCHAR(60)  NOT NULL,
    leitura_inicial      DECIMAL(12,2) NOT NULL DEFAULT 0,
    data_instalacao      DATE         NOT NULL,
    data_remocao         DATE         NULL,
    estado               ENUM('ativo','substituido') NOT NULL DEFAULT 'ativo',
    contador_anterior_id INT UNSIGNED NULL,
    criado_em            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_contadores_serie (numero_serie),
    KEY idx_contadores_unidade (unidade_id),
    KEY idx_contadores_estado (estado),
    CONSTRAINT chk_contadores_inicial CHECK (leitura_inicial >= 0),
    CONSTRAINT chk_contadores_datas CHECK (data_remocao IS NULL OR data_remocao >= data_instalacao),
    CONSTRAINT fk_contadores_unidade
        FOREIGN KEY (unidade_id) REFERENCES unidades (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_contadores_anterior
        FOREIGN KEY (contador_anterior_id) REFERENCES contadores (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Leituras
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS leituras (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    contador_id      INT UNSIGNED NOT NULL,
    periodo_id       INT UNSIGNED NULL,
    data_leitura     DATE         NOT NULL,
    valor            DECIMAL(12,2) NOT NULL,
    estado           ENUM('registada','valida','anomala','corrigida') NOT NULL DEFAULT 'registada',
    consumo_kwh      DECIMAL(12,2) NULL,
    observacao       VARCHAR(255) NULL,
    motivo_correcao  VARCHAR(255) NULL,
    corrigida_de_id  INT UNSIGNED NULL,
    registado_por    INT UNSIGNED NULL,
    criado_em        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_leituras_contador_data (contador_id, data_leitura),
    KEY idx_leituras_periodo (periodo_id),
    KEY idx_leituras_estado (estado),
    CONSTRAINT chk_leituras_valor CHECK (valor >= 0),
    CONSTRAINT fk_leituras_contador
        FOREIGN KEY (contador_id) REFERENCES contadores (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_leituras_periodo
        FOREIGN KEY (periodo_id) REFERENCES periodos (id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_leituras_corrigida_de
        FOREIGN KEY (corrigida_de_id) REFERENCES leituras (id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_leituras_registado_por
        FOREIGN KEY (registado_por) REFERENCES utilizadores (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Demonstrativos simulados (snapshot no fecho do período)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS demonstrativos (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    periodo_id  INT UNSIGNED NOT NULL,
    unidade_id  INT UNSIGNED NOT NULL,
    consumo_kwh DECIMAL(12,2) NOT NULL,
    preco_kwh   DECIMAL(10,4) NOT NULL,
    valor       DECIMAL(14,2) NOT NULL,
    gerado_em   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_demonstrativo_periodo_unidade (periodo_id, unidade_id),
    KEY idx_demonstrativos_unidade (unidade_id),
    CONSTRAINT chk_demonstrativos_consumo CHECK (consumo_kwh >= 0),
    CONSTRAINT chk_demonstrativos_valor CHECK (valor >= 0),
    CONSTRAINT fk_demonstrativos_periodo
        FOREIGN KEY (periodo_id) REFERENCES periodos (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_demonstrativos_unidade
        FOREIGN KEY (unidade_id) REFERENCES unidades (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Equipamentos da instalação
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS equipamentos (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    designacao    VARCHAR(150) NOT NULL,
    tipo          ENUM('painel','inversor','bateria','outro') NOT NULL,
    numero_serie  VARCHAR(80)  NULL,
    estado        ENUM('operacional','avariado','manutencao','inativo') NOT NULL DEFAULT 'operacional',
    instalado_em  DATE         NULL,
    notas         TEXT         NULL,
    criado_em     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_equipamentos_serie (numero_serie),
    KEY idx_equipamentos_tipo (tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Ocorrências de manutenção
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS manutencoes (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    equipamento_id  INT UNSIGNED NOT NULL,
    tipo            ENUM('preventiva','corretiva') NOT NULL DEFAULT 'preventiva',
    data_inicio     DATE         NOT NULL,
    data_fim        DATE         NULL,
    descricao       TEXT         NOT NULL,
    estado          ENUM('aberta','em_curso','concluida') NOT NULL DEFAULT 'aberta',
    custo           DECIMAL(12,2) NULL,
    responsavel     VARCHAR(120) NULL,
    registado_por   INT UNSIGNED NULL,
    criado_em       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_manutencoes_equipamento (equipamento_id),
    KEY idx_manutencoes_estado (estado),
    CONSTRAINT chk_manutencoes_custo CHECK (custo IS NULL OR custo >= 0),
    CONSTRAINT chk_manutencoes_datas CHECK (data_fim IS NULL OR data_fim >= data_inicio),
    CONSTRAINT fk_manutencoes_equipamento
        FOREIGN KEY (equipamento_id) REFERENCES equipamentos (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_manutencoes_utilizador
        FOREIGN KEY (registado_por) REFERENCES utilizadores (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Produção simulada
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS producoes (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    data          DATE         NOT NULL,
    energia_kwh   DECIMAL(12,2) NOT NULL DEFAULT 0,
    fonte         VARCHAR(60)  NOT NULL DEFAULT 'solar',
    indisponivel  TINYINT(1)   NOT NULL DEFAULT 0,
    motivo        VARCHAR(255) NULL,
    registado_por INT UNSIGNED NULL,
    criado_em     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_producoes_data (data),
    CONSTRAINT chk_producoes_energia CHECK (energia_kwh >= 0),
    CONSTRAINT fk_producoes_utilizador
        FOREIGN KEY (registado_por) REFERENCES utilizadores (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Limites de consumo (um limite global e/ou por unidade)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS limites_consumo (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    unidade_id      INT UNSIGNED NULL,
    valor_max_kwh   DECIMAL(12,2) NOT NULL,
    ativo           TINYINT(1)   NOT NULL DEFAULT 1,
    criado_em       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_limites_unidade (unidade_id),
    CONSTRAINT chk_limites_valor CHECK (valor_max_kwh > 0),
    CONSTRAINT fk_limites_unidade
        FOREIGN KEY (unidade_id) REFERENCES unidades (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Alertas
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS alertas (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    unidade_id    INT UNSIGNED NULL,
    contador_id   INT UNSIGNED NULL,
    leitura_id    INT UNSIGNED NULL,
    tipo          ENUM('leitura_incoerente','consumo_negativo','consumo_excessivo','falha_producao','manutencao','outro') NOT NULL,
    severidade    ENUM('baixa','media','alta') NOT NULL DEFAULT 'media',
    mensagem      VARCHAR(255) NOT NULL,
    resolvido     TINYINT(1)   NOT NULL DEFAULT 0,
    resolvido_em  DATETIME     NULL,
    resolvido_por INT UNSIGNED NULL,
    criado_em     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_alertas_resolvido (resolvido),
    KEY idx_alertas_unidade (unidade_id),
    KEY idx_alertas_leitura (leitura_id),
    CONSTRAINT fk_alertas_unidade
        FOREIGN KEY (unidade_id) REFERENCES unidades (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_alertas_contador
        FOREIGN KEY (contador_id) REFERENCES contadores (id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_alertas_leitura
        FOREIGN KEY (leitura_id) REFERENCES leituras (id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_alertas_resolvido_por
        FOREIGN KEY (resolvido_por) REFERENCES utilizadores (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Auditoria (RN-04 e evidências do processo)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS auditoria (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    utilizador_id INT UNSIGNED NULL,
    acao          VARCHAR(60)  NOT NULL,
    entidade      VARCHAR(60)  NOT NULL,
    entidade_id   INT UNSIGNED NULL,
    detalhe       TEXT         NULL,
    ip            VARCHAR(45)  NULL,
    criado_em     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_auditoria_entidade (entidade, entidade_id),
    KEY idx_auditoria_data (criado_em),
    CONSTRAINT fk_auditoria_utilizador
        FOREIGN KEY (utilizador_id) REFERENCES utilizadores (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
