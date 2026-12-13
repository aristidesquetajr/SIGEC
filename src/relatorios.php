<?php

declare(strict_types=1);

use App\Auth;
use App\Database;
use App\Services\ConsumoService;
use App\Services\RelatorioService;

require __DIR__ . '/bootstrap.php';

Auth::requireLogin();

$user = Auth::user();
$perfil = (string) $user['perfil'];
$consumidor = $perfil === 'consumidor';
$unidadeId = $consumidor ? (int) $user['unidade_id'] : null;

$pageTitle = 'Relatórios';
$pageSubtitle = $consumidor
    ? 'Histórico de consumo e demonstrativos da sua unidade.'
    : 'Consumos por período, demonstrativos simulados e exportação.';
$active = 'relatorios.php';

$periodos = RelatorioService::periodosComResumo();

$periodoId = input_int('periodo');
$periodo = null;

if ($periodoId > 0) {
    $periodo = Database::fetchOne('SELECT * FROM periodos WHERE id = :id', ['id' => $periodoId]);
} elseif ($periodos !== []) {
    $periodo = $periodos[0];
    $periodoId = (int) $periodo['id'];
}

$linhas = [];
$historico = RelatorioService::historico($unidadeId, 12);
$historicoTotal = array_sum(array_map(static fn (array $h): float => (float) $h['consumo_total'], $historico));
$maxHistorico = 1.0;

foreach ($historico as $h) {
    $maxHistorico = max($maxHistorico, (float) $h['consumo_total']);
}

if ($periodo !== null) {
    $linhas = $periodo['estado'] === 'fechado'
        ? RelatorioService::demonstrativos((int) $periodo['id'], $unidadeId)
        : RelatorioService::consumoPeriodo($periodo, $unidadeId);
}

$totalConsumo = 0.0;
$totalValor = 0.0;

foreach ($linhas as $linha) {
    $totalConsumo += (float) ($linha['consumo_kwh'] ?? 0);
    $totalValor += (float) ($linha['valor'] ?? 0);
}

$unidades = Database::fetchAll('SELECT * FROM unidades ORDER BY codigo');

require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Relatórios</h2>
        <p>
            <?= $consumidor
                ? 'Histórico e demonstrativos da unidade ' . e((string) ($user['unidade_codigo'] ?? '')) . '.'
                : 'Consulte períodos fechados, pré-visualize períodos abertos e exporte os dados.' ?>
        </p>
    </div>
    <div class="page-head__actions">
        <?php if ($periodo !== null && $linhas !== []): ?>
            <a class="btn btn--primary btn--sm"
               href="/actions/relatorio_csv.php?periodo=<?= (int) $periodo['id'] ?>">Exportar CSV</a>
        <?php endif; ?>
        <button class="btn btn--secondary btn--sm" type="button" onclick="window.print()">Imprimir</button>
    </div>
</div>

<div class="card">
    <div class="card__head">
        <div>
            <h3>Consumo por período</h3>
            <p>Períodos fechados usam o snapshot; períodos abertos são calculados ao vivo.</p>
        </div>
        <form method="get" action="/relatorios.php" class="row">
            <select class="input" name="periodo" onchange="this.form.submit()" aria-label="Período">
                <?php foreach ($periodos as $p): ?>
                    <option value="<?= (int) $p['id'] ?>" <?= (int) $p['id'] === $periodoId ? 'selected' : '' ?>>
                        <?= e((string) $p['referencia']) ?> · <?= e(rotulo((string) $p['estado'])) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <?php if ($historico !== []): ?>
        <div class="card__body" style="border-bottom:1px solid var(--line)">
            <div class="chart">
                <?php foreach ($historico as $h): ?>
                    <?php $altura = max(4, (int) round(((float) $h['consumo_total'] / $maxHistorico) * 150)); ?>
                    <div class="chart__col <?= (int) $h['id'] === $periodoId ? 'chart__col--current' : '' ?>"
                         title="<?= e((string) $h['referencia']) ?>: <?= fmt_kwh($h['consumo_total']) ?>">
                        <span class="chart__value"><?= fmt_numero($h['consumo_total'], 0) ?></span>
                        <div class="chart__bar" style="height:<?= $altura ?>px"></div>
                        <span class="chart__label"><?= e((string) $h['referencia']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="small muted mt-16">
                Total acumulado nos últimos <?= count($historico) ?> períodos fechados:
                <strong><?= fmt_kwh($historicoTotal) ?></strong>
            </p>
        </div>
    <?php endif; ?>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Unidade</th>
                    <?php if ($periodo !== null && $periodo['estado'] === 'fechado'): ?>
                        <th class="num">Consumo</th>
                        <th class="num">Preço</th>
                        <th class="num">Valor</th>
                    <?php else: ?>
                        <th class="num">Consumo</th>
                        <th>Troços</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($periodo === null): ?>
                    <tr><td colspan="4"><div class="empty-state"><strong>Sem períodos</strong><p>Crie um período para gerar relatórios.</p></div></td></tr>
                <?php elseif ($linhas === []): ?>
                    <tr><td colspan="4"><div class="empty-state"><strong>Sem dados</strong><p>Este período ainda não tem leituras válidas.</p></div></td></tr>
                <?php else: ?>
                    <?php foreach ($linhas as $linha): ?>
                        <tr>
                            <td>
                                <strong><?= e((string) ($linha['unidade_codigo'] ?? '')) ?></strong>
                                <span class="table__sub"><?= e((string) ($linha['unidade_designacao'] ?? '')) ?></span>
                            </td>
                            <td class="num">
                                <?= fmt_kwh($linha['consumo_kwh'] ?? 0) ?>
                                <?php if (!empty($linha['negativo'])): ?>
                                    <span class="table__sub text-danger">anomalia</span>
                                <?php endif; ?>
                            </td>

                            <?php if ($periodo['estado'] === 'fechado'): ?>
                                <td class="num"><?= fmt_numero($linha['preco_kwh'] ?? 0, 2) ?> Kz</td>
                                <td class="num"><strong><?= fmt_kz($linha['valor'] ?? 0) ?></strong></td>
                            <?php else: ?>
                                <td>
                                    <?php if (empty($linha['segmentos'])): ?>
                                        <span class="muted small">—</span>
                                    <?php else: ?>
                                        <?php foreach ($linha['segmentos'] as $seg): ?>
                                            <span class="badge badge--neutro">
                                                <?= e((string) $seg['contador']['numero_serie']) ?>:
                                                <?= fmt_kwh($seg['consumo']) ?>
                                            </span>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <?php if ($linhas !== [] && $periodo !== null): ?>
                <tfoot>
                    <tr>
                        <th>Total</th>
                        <th class="num"><?= fmt_kwh($totalConsumo) ?></th>
                        <?php if ($periodo['estado'] === 'fechado'): ?>
                            <th></th>
                            <th class="num"><?= fmt_kz($totalValor) ?></th>
                        <?php else: ?>
                            <th></th>
                        <?php endif; ?>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>

    <?php if ($periodo !== null): ?>
        <div class="card__foot">
            <div class="row row--between">
                <span class="small muted">
                    Período <?= e((string) $periodo['referencia']) ?> ·
                    <?= fmt_data((string) $periodo['data_inicio']) ?> a <?= fmt_data((string) $periodo['data_fim']) ?>
                    · <?= badge((string) $periodo['estado']) ?>
                </span>
                <?php if (Auth::is('administrador', 'gestor') && $periodo['estado'] !== 'fechado'): ?>
                    <a class="btn btn--secondary btn--sm" href="/periodos.php?ver=<?= (int) $periodo['id'] ?>">Gerir período</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php if (!$consumidor): ?>
    <div class="grid grid--2 mt-24">
        <div class="card">
            <div class="card__head"><h3>Períodos e totais</h3></div>
            <div class="table-wrap">
                <table class="table table--compact">
                    <thead>
                        <tr>
                            <th>Referência</th>
                            <th>Estado</th>
                            <th class="num">Consumo</th>
                            <th class="num">Valor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($periodos as $p): ?>
                            <tr>
                                <td><a href="/relatorios.php?periodo=<?= (int) $p['id'] ?>"><?= e((string) $p['referencia']) ?></a></td>
                                <td><?= badge((string) $p['estado']) ?></td>
                                <td class="num"><?= (int) $p['total_unidades'] > 0 ? fmt_kwh($p['consumo_total']) : '—' ?></td>
                                <td class="num"><?= (int) $p['total_unidades'] > 0 ? fmt_kz($p['valor_total']) : '—' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card__head"><h3>Unidades da instalação</h3></div>
            <div class="card__body">
                <div class="stat-list">
                    <?php foreach ($unidades as $u): ?>
                        <div class="stat-list__row">
                            <span><?= e((string) $u['codigo']) ?> · <?= e((string) $u['designacao']) ?></span>
                            <?= (int) $u['ativo'] === 1 ? badge('ativo') : badge('inativo') ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="small muted mt-16">
                    O relatório exportado em CSV usa ponto e vírgula como separador e vírgula decimal.
                </p>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
