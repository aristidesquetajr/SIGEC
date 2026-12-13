<?php

declare(strict_types=1);

use App\Auth;
use App\Database;
use App\Services\ConsumoService;
use App\Services\DashboardService;

require __DIR__ . '/bootstrap.php';

Auth::requireRole(['administrador', 'tecnico']);

$pageTitle = 'Leituras';
$pageSubtitle = 'Registo, validação e correcção auditada de leituras dos contadores.';
$active = 'leituras.php';

$contadores = Database::fetchAll(
    "SELECT c.*, u.codigo AS unidade_codigo, u.designacao AS unidade_designacao,
            (SELECT l.valor FROM leituras l
              WHERE l.contador_id = c.id AND l.estado <> 'corrigida'
              ORDER BY l.data_leitura DESC, l.id DESC LIMIT 1) AS ultima_leitura,
            (SELECT l.data_leitura FROM leituras l
              WHERE l.contador_id = c.id AND l.estado <> 'corrigida'
              ORDER BY l.data_leitura DESC, l.id DESC LIMIT 1) AS ultima_data
       FROM contadores c
       JOIN unidades u ON u.id = c.unidade_id
      WHERE c.estado = 'ativo'
      ORDER BY u.codigo"
);

$filtroEstado = input('estado');
$filtroUnidade = input_int('unidade');
$filtroContador = input_int('contador');

$sql = "SELECT l.*, c.numero_serie, c.unidade_id, u.codigo AS unidade_codigo, u.designacao AS unidade_designacao,
               us.nome AS registado_por_nome,
               cor.numero_serie AS corrigida_por_contador
          FROM leituras l
          JOIN contadores c ON c.id = l.contador_id
          JOIN unidades u ON u.id = c.unidade_id
          LEFT JOIN utilizadores us ON us.id = l.registado_por
          LEFT JOIN leituras co ON co.id = l.corrigida_de_id
          LEFT JOIN contadores cor ON cor.id = co.contador_id
         WHERE 1 = 1";
$params = [];

if (in_array($filtroEstado, ['registada', 'valida', 'anomala', 'corrigida'], true)) {
    $sql .= ' AND l.estado = :estado';
    $params['estado'] = $filtroEstado;
}

if ($filtroUnidade > 0) {
    $sql .= ' AND c.unidade_id = :unidade';
    $params['unidade'] = $filtroUnidade;
}

if ($filtroContador > 0) {
    $sql .= ' AND l.contador_id = :contador';
    $params['contador'] = $filtroContador;
}

$sql .= ' ORDER BY l.data_leitura DESC, l.id DESC LIMIT 120';

$leituras = Database::fetchAll($sql, $params);
$unidades = Database::fetchAll('SELECT * FROM unidades ORDER BY codigo');

$corrigindo = null;

if (isset($_GET['corrigir'])) {
    $corrigindo = Database::fetchOne(
        "SELECT l.*, c.numero_serie, c.leitura_inicial, u.codigo AS unidade_codigo
           FROM leituras l
           JOIN contadores c ON c.id = l.contador_id
           JOIN unidades u ON u.id = c.unidade_id
          WHERE l.id = :id AND l.estado IN ('valida', 'anomala', 'registada')
          LIMIT 1",
        ['id' => (int) $_GET['corrigir']]
    );

    if ($corrigindo === null) {
        flash('erro', 'Leitura não encontrada ou já corrigida.');
        redirect('/leituras.php');
    }
}

$periodo = ConsumoService::periodoCorrente();
$preview = ConsumoService::previewPeriodo($periodo);

require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Leituras</h2>
        <p>Registe a leitura mensal, valide a sequência temporal e corrija incoerências com motivo obrigatório (RN-01, RN-02, RN-04).</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--secondary btn--sm" href="/contadores.php">Contadores</a>
        <a class="btn btn--ghost btn--sm" href="/alertas.php">Alertas</a>
    </div>
</div>

<?php if ($corrigindo !== null): ?>
    <div class="card" style="border-color:var(--warning)">
        <div class="card__head">
            <div>
                <h3>Corrigir leitura #<?= (int) $corrigindo['id'] ?></h3>
                <p>
                    <?= e((string) $corrigindo['unidade_codigo']) ?> ·
                    <?= e((string) $corrigindo['numero_serie']) ?> ·
                    <?= fmt_data((string) $corrigindo['data_leitura']) ?>
                </p>
            </div>
            <a class="btn btn--ghost btn--sm" href="/leituras.php">Cancelar</a>
        </div>
        <div class="card__body">
            <form method="post" action="/actions/leitura_corrigir.php" data-once>
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $corrigindo['id'] ?>">

                <div class="form-grid">
                    <div class="field">
                        <label for="valor_actual">Valor actual</label>
                        <input id="valor_actual" type="text" value="<?= fmt_kwh($corrigindo['valor']) ?>" disabled>
                    </div>

                    <div class="field">
                        <label for="novo_valor">Novo valor (kWh) *</label>
                        <input id="novo_valor" name="novo_valor" type="number" step="0.01" min="0" required
                               value="<?= e((string) $corrigindo['valor']) ?>">
                    </div>

                    <div class="field field--full">
                        <label for="motivo">Motivo da correcção *</label>
                        <textarea id="motivo" name="motivo" maxlength="255" required
                                  placeholder="Ex.: leitura registada com valor inferior ao real; confirmado por inspecção no local."></textarea>
                        <span class="help">O valor anterior é preservado; a correcção cria uma nova leitura ligada ao registo original (RN-04).</span>
                    </div>
                </div>

                <div class="form-actions mt-16">
                    <button class="btn btn--warning" type="submit">Corrigir com auditoria</button>
                    <a class="btn btn--ghost" href="/leituras.php">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<div class="grid grid--form">
    <div class="stack">
        <div class="card">
            <div class="card__head">
                <div>
                    <h3>Registar leitura</h3>
                    <p>O consumo é calculado pela diferença face à última leitura válida do mesmo contador.</p>
                </div>
            </div>
            <div class="card__body">
                <?php if ($contadores === []): ?>
                    <div class="empty-state">
                        <strong>Sem contadores activos</strong>
                        <p>Crie um contador antes de registar leituras.</p>
                    </div>
                <?php else: ?>
                    <form method="post" action="/actions/leitura_salvar.php" data-once>
                        <?= csrf_field() ?>
                        <div class="form-grid">
                            <div class="field field--full">
                                <label for="contador_id">Contador *</label>
                                <select id="contador_id" name="contador_id" required>
                                    <option value="">— Seleccione —</option>
                                    <?php foreach ($contadores as $c): ?>
                                        <option value="<?= (int) $c['id'] ?>">
                                            <?= e((string) $c['unidade_codigo']) ?> · <?= e((string) $c['numero_serie']) ?>
                                            <?= $c['ultima_leitura'] !== null
                                                ? ' · última ' . fmt_kwh($c['ultima_leitura']) . ' (' . fmt_data((string) $c['ultima_data']) . ')'
                                                : ' · sem leituras' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="field">
                                <label for="data">Data da leitura *</label>
                                <input id="data" name="data" type="date" required data-default-today>
                            </div>

                            <div class="field">
                                <label for="valor">Valor do contador (kWh) *</label>
                                <input id="valor" name="valor" type="number" step="0.01" min="0" required
                                       placeholder="1205.00">
                            </div>

                            <div class="field field--full">
                                <label for="observacao">Observação</label>
                                <input id="observacao" name="observacao" type="text" maxlength="255"
                                       placeholder="Nota opcional do técnico">
                            </div>
                        </div>

                        <div class="form-actions mt-16">
                            <button class="btn btn--primary" type="submit">Registar leitura</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card__head">
                <div>
                    <h3>Histórico de leituras</h3>
                    <p><?= count($leituras) ?> registo(s) — máximo de 120 linhas.</p>
                </div>
                <input class="input" style="max-width:220px" type="search" placeholder="Filtrar…"
                       data-filter-target="#tabela-leituras" aria-label="Filtrar leituras">
            </div>

            <form class="filters card__body" method="get" action="/leituras.php" style="border-bottom:1px solid var(--line)">
                <div class="field">
                    <label for="f-unidade">Unidade</label>
                    <select id="f-unidade" name="unidade">
                        <option value="0">Todas</option>
                        <?php foreach ($unidades as $u): ?>
                            <option value="<?= (int) $u['id'] ?>" <?= $filtroUnidade === (int) $u['id'] ? 'selected' : '' ?>>
                                <?= e((string) $u['codigo']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="f-estado">Estado</label>
                    <select id="f-estado" name="estado">
                        <option value="">Todos</option>
                        <?php foreach (['valida', 'anomala', 'corrigida', 'registada'] as $estado): ?>
                            <option value="<?= e($estado) ?>" <?= $filtroEstado === $estado ? 'selected' : '' ?>>
                                <?= e(rotulo($estado)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button class="btn btn--secondary btn--sm" type="submit">Filtrar</button>
                <a class="btn btn--ghost btn--sm" href="/leituras.php">Limpar</a>
            </form>

            <div class="table-wrap">
                <table class="table" id="tabela-leituras">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Unidade</th>
                            <th>Contador</th>
                            <th class="num">Valor</th>
                            <th class="num">Consumo</th>
                            <th>Estado</th>
                            <th class="actions">Acções</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($leituras === []): ?>
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state">
                                        <strong>Sem leituras</strong>
                                        <p>Nenhum registo corresponde ao filtro.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($leituras as $l): ?>
                                <tr>
                                    <td>
                                        <?= fmt_data((string) $l['data_leitura']) ?>
                                        <?php if ($l['registado_por_nome'] !== null): ?>
                                            <span class="table__sub"><?= e((string) $l['registado_por_nome']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?= e((string) $l['unidade_codigo']) ?></strong>
                                        <span class="table__sub"><?= e((string) $l['unidade_designacao']) ?></span>
                                    </td>
                                    <td><?= e((string) $l['numero_serie']) ?></td>
                                    <td class="num"><?= fmt_kwh($l['valor']) ?></td>
                                    <td class="num">
                                        <?php if ($l['consumo_kwh'] !== null): ?>
                                            <strong><?= fmt_kwh($l['consumo_kwh']) ?></strong>
                                        <?php else: ?>
                                            <span class="text-danger">bloqueado</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= badge((string) $l['estado']) ?>
                                        <?php if ($l['corrigida_de_id'] !== null): ?>
                                            <span class="table__sub">corrige #<?= (int) $l['corrigida_de_id'] ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="actions">
                                        <?php if ($l['estado'] !== 'corrigida'): ?>
                                            <a class="btn btn--secondary btn--sm"
                                               href="/leituras.php?corrigir=<?= (int) $l['id'] ?>">Corrigir</a>
                                        <?php else: ?>
                                            <span class="muted small">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php if ($l['motivo_correcao'] !== null): ?>
                                    <tr>
                                        <td colspan="7" class="small muted" style="background:#fbfdff">
                                            Correcção: <?= e((string) $l['motivo_correcao']) ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <div class="card__head">
                <div>
                    <h3>Consumo por unidade</h3>
                    <p>Período <?= e((string) $periodo['referencia']) ?> · pré-visualização</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table table--compact">
                    <thead>
                        <tr>
                            <th>Unidade</th>
                            <th class="num">Consumo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($preview as $linha): ?>
                            <?php $u = $linha['unidade']; ?>
                            <tr>
                                <td>
                                    <strong><?= e((string) $u['codigo']) ?></strong>
                                    <span class="table__sub"><?= e((string) $u['designacao']) ?></span>
                                </td>
                                <td class="num">
                                    <?php if ($linha['negativo']): ?>
                                        <span class="text-danger">anomalia</span>
                                    <?php elseif ($linha['com_leitura']): ?>
                                        <?= fmt_kwh($linha['total']) ?>
                                    <?php else: ?>
                                        <span class="muted">sem leitura</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card__head"><h3>Regras de validação</h3></div>
            <div class="card__body">
                <ul class="list list--divided">
                    <li class="list-item">
                        <span class="list-item__icon">1</span>
                        <div class="list-item__body">
                            <strong>Sequência temporal</strong>
                            <p>Uma leitura não pode ter data anterior à última leitura do contador (RN-01).</p>
                        </div>
                    </li>
                    <li class="list-item">
                        <span class="list-item__icon list-item__icon--danger">2</span>
                        <div class="list-item__body">
                            <strong>Consumo negativo</strong>
                            <p>Valor inferior ao anterior fica como anomalia, sem consumo nem crédito (RN-02).</p>
                        </div>
                    </li>
                    <li class="list-item">
                        <span class="list-item__icon list-item__icon--warning">4</span>
                        <div class="list-item__body">
                            <strong>Correcção auditada</strong>
                            <p>A correcção exige motivo e preserva o valor anterior no histórico (RN-04).</p>
                        </div>
                    </li>
                </ul>
            </div>
        </div>

        <div class="card">
            <div class="card__head"><h3>Limites de consumo</h3></div>
            <div class="card__body">
                <?php
                $limites = Database::fetchAll(
                    'SELECT lc.*, u.codigo AS unidade_codigo
                       FROM limites_consumo lc
                       LEFT JOIN unidades u ON u.id = lc.unidade_id
                      WHERE lc.ativo = 1
                      ORDER BY lc.unidade_id IS NULL DESC, u.codigo'
                );
                ?>
                <?php if ($limites === []): ?>
                    <p class="small muted">Sem limites activos. O sistema não gera alertas de consumo excessivo.</p>
                <?php else: ?>
                    <div class="stat-list">
                        <?php foreach ($limites as $limite): ?>
                            <div class="stat-list__row">
                                <span><?= $limite['unidade_codigo'] !== null ? e((string) $limite['unidade_codigo']) : 'Global' ?></span>
                                <strong><?= fmt_kwh($limite['valor_max_kwh']) ?></strong>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
