<?php

declare(strict_types=1);

use App\Auth;
use App\Database;
use App\Services\ConsumoService;
use App\Services\RelatorioService;

require __DIR__ . '/bootstrap.php';

Auth::requireRole(['administrador', 'gestor']);

$pageTitle = 'Períodos';
$pageSubtitle = 'Ciclo de facturação simulada: aberto → em revisão → fechado.';
$active = 'periodos.php';

$pendente = Database::scalar(
    "SELECT COUNT(*) FROM leituras WHERE estado = 'anomala'"
);

$periodos = RelatorioService::periodosComResumo();
$unidades = Database::fetchAll('SELECT * FROM unidades WHERE ativo = 1 ORDER BY codigo');

$ver = input_int('ver');
$periodoVisto = null;
$consumoVisto = [];

if ($ver > 0) {
    $periodoVisto = Database::fetchOne('SELECT * FROM periodos WHERE id = :id', ['id' => $ver]);

    if ($periodoVisto === null) {
        flash('erro', 'Período não encontrado.');
        redirect('/periodos.php');
    }

    $consumoVisto = ConsumoService::previewPeriodo($periodoVisto);
}

$tarifas = Database::fetchAll('SELECT * FROM tarifas ORDER BY vigencia_inicio DESC');

require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Períodos de facturação</h2>
        <p>O fecho congela a tarifa aplicada e gera os demonstrativos simulados de cada unidade (RN-03).</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--secondary btn--sm" href="/tarifas.php">Tarifas</a>
        <a class="btn btn--ghost btn--sm" href="/relatorios.php">Relatórios</a>
    </div>
</div>

<?php if ($pendente > 0): ?>
    <div class="alert alert--aviso">
        <span>
            Existem <?= (int) $pendente ?> leitura(s) anómala(s). O fecho do período é bloqueado até à correcção auditada.
        </span>
        <a class="btn btn--secondary btn--sm" href="/leituras.php?estado=anomala">Ver anomalias</a>
    </div>
<?php endif; ?>

<?php if ($periodoVisto !== null): ?>
    <div class="card">
        <div class="card__head">
            <div>
                <h3>Pré-visualização — <?= e((string) $periodoVisto['referencia']) ?></h3>
                <p>
                    <?= fmt_data((string) $periodoVisto['data_inicio']) ?> a <?= fmt_data((string) $periodoVisto['data_fim']) ?>
                    · <?= badge((string) $periodoVisto['estado']) ?>
                </p>
            </div>
            <a class="btn btn--ghost btn--sm" href="/periodos.php">Fechar pré-visualização</a>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Unidade</th>
                        <th class="num">Consumo</th>
                        <th class="num">Preço</th>
                        <th class="num">Valor</th>
                        <th>Troços</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($consumoVisto === []): ?>
                        <tr><td colspan="5"><div class="empty-state"><strong>Sem dados</strong><p>Ainda não existem leituras no intervalo.</p></div></td></tr>
                    <?php else: ?>
                        <?php foreach ($consumoVisto as $linha): ?>
                            <?php $u = $linha['unidade']; ?>
                            <?php if ($u === null) { continue; } ?>
                            <tr>
                                <td>
                                    <strong><?= e((string) $u['codigo']) ?></strong>
                                    <span class="table__sub"><?= e((string) $u['designacao']) ?></span>
                                </td>
                                <td class="num">
                                    <?php if ($linha['negativo']): ?>
                                        <span class="text-danger">congelado</span>
                                    <?php elseif ($linha['com_leitura']): ?>
                                        <strong><?= fmt_kwh($linha['total']) ?></strong>
                                    <?php else: ?>
                                        <span class="muted">sem leitura</span>
                                    <?php endif; ?>
                                </td>
                                <td class="num">
                                    <?= $periodoVisto['preco_kwh_aplicado'] !== null
                                        ? fmt_numero($periodoVisto['preco_kwh_aplicado'], 2) . ' Kz'
                                        : '—' ?>
                                </td>
                                <td class="num">
                                    <?php if ($periodoVisto['preco_kwh_aplicado'] !== null && $linha['com_leitura'] && !$linha['negativo']): ?>
                                        <?= fmt_kz((float) $linha['total'] * (float) $periodoVisto['preco_kwh_aplicado']) ?>
                                    <?php else: ?>
                                        <span class="muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($linha['segmentos'] === []): ?>
                                        <span class="muted small">—</span>
                                    <?php else: ?>
                                        <?php foreach ($linha['segmentos'] as $seg): ?>
                                            <details class="segments">
                                                <summary><?= e((string) $seg['contador']['numero_serie']) ?></summary>
                                                <div class="segments__body">
                                                    <div class="segment-row">
                                                        <span>Base</span>
                                                        <strong><?= fmt_kwh($seg['base']['valor']) ?> (<?= fmt_data((string) $seg['base']['data']) ?>)</strong>
                                                    </div>
                                                    <div class="segment-row">
                                                        <span>Final</span>
                                                        <strong><?= fmt_kwh($seg['final']['valor']) ?> (<?= fmt_data((string) $seg['final']['data']) ?>)</strong>
                                                    </div>
                                                    <div class="segment-row">
                                                        <span>Consumo do troço</span>
                                                        <strong class="<?= $seg['negativo'] ? 'text-danger' : '' ?>">
                                                            <?= fmt_kwh($seg['consumo']) ?>
                                                        </strong>
                                                    </div>
                                                </div>
                                            </details>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="card__foot">
            <div class="row row--between">
                <span class="small muted">Total do período calculado ao vivo (ou congelado, se estiver fechado).</span>
                <div class="btn-group">
                    <?php if ($periodoVisto['estado'] === 'aberto'): ?>
                        <form method="post" action="/actions/periodo_estado.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $periodoVisto['id'] ?>">
                            <input type="hidden" name="estado" value="em_revisao">
                            <button class="btn btn--secondary btn--sm" type="submit">Colocar em revisão</button>
                        </form>
                    <?php elseif ($periodoVisto['estado'] === 'em_revisao'): ?>
                        <form method="post" action="/actions/periodo_fechar.php"
                              onsubmit="return confirm('Fechar o período? Os demonstrativos serão gerados e a tarifa congelada.');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $periodoVisto['id'] ?>">
                            <button class="btn btn--primary btn--sm" type="submit">Fechar período</button>
                        </form>
                        <form method="post" action="/actions/periodo_estado.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $periodoVisto['id'] ?>">
                            <input type="hidden" name="estado" value="aberto">
                            <button class="btn btn--ghost btn--sm" type="submit">Reabrir</button>
                        </form>
                    <?php else: ?>
                        <a class="btn btn--secondary btn--sm"
                           href="/relatorios.php?periodo=<?= (int) $periodoVisto['id'] ?>">Ver demonstrativos</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="grid grid--form">
    <div class="card">
        <div class="card__head">
            <div>
                <h3>Períodos registados</h3>
                <p><?= count($periodos) ?> período(s).</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Referência</th>
                        <th>Intervalo</th>
                        <th>Estado</th>
                        <th class="num">Consumo</th>
                        <th class="num">Valor</th>
                        <th class="actions">Acções</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($periodos === []): ?>
                        <tr><td colspan="6"><div class="empty-state"><strong>Sem períodos</strong><p>Crie o primeiro período no formulário ao lado.</p></div></td></tr>
                    <?php else: ?>
                        <?php foreach ($periodos as $p): ?>
                            <tr>
                                <td>
                                    <strong><?= e((string) $p['referencia']) ?></strong>
                                    <?php if ($p['preco_kwh_aplicado'] !== null): ?>
                                        <span class="table__sub">tarifa congelada: <?= fmt_numero($p['preco_kwh_aplicado'], 2) ?> Kz/kWh</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= fmt_data((string) $p['data_inicio']) ?>
                                    <span class="table__sub">até <?= fmt_data((string) $p['data_fim']) ?></span>
                                </td>
                                <td><?= badge((string) $p['estado']) ?></td>
                                <td class="num">
                                    <?= (int) $p['total_unidades'] > 0 ? fmt_kwh($p['consumo_total']) : '—' ?>
                                </td>
                                <td class="num">
                                    <?= (int) $p['total_unidades'] > 0 ? fmt_kz($p['valor_total']) : '—' ?>
                                </td>
                                <td class="actions">
                                    <a class="btn btn--secondary btn--sm" href="/periodos.php?ver=<?= (int) $p['id'] ?>">Abrir</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="stack">
        <?php if (Auth::is('administrador', 'gestor')): ?>
            <div class="card">
                <div class="card__head">
                    <div>
                        <h3>Novo período</h3>
                        <p>Os intervalos não podem sobrepor-se.</p>
                    </div>
                </div>
                <div class="card__body">
                    <form method="post" action="/actions/periodo_salvar.php" data-once>
                        <?= csrf_field() ?>

                        <div class="stack stack--sm">
                            <div class="field">
                                <label for="referencia">Referência *</label>
                                <input id="referencia" name="referencia" type="text" maxlength="20" required
                                       placeholder="2027-01" value="<?= date('Y-m') ?>">
                                <span class="help">Formato sugerido: AAAA-MM.</span>
                            </div>

                            <div class="field">
                                <label for="data_inicio">Data de início *</label>
                                <input id="data_inicio" name="data_inicio" type="date" required
                                       value="<?= date('Y-m-01') ?>">
                            </div>

                            <div class="field">
                                <label for="data_fim">Data de fim *</label>
                                <input id="data_fim" name="data_fim" type="date" required
                                       value="<?= date('Y-m-t') ?>">
                            </div>
                        </div>

                        <div class="form-actions mt-16">
                            <button class="btn btn--primary" type="submit">Criar período</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card__head"><h3>Tarifa aplicável</h3></div>
            <div class="card__body">
                <?php if ($tarifas === []): ?>
                    <p class="small muted">Sem tarifas registadas. Crie uma tarifa antes de fechar períodos.</p>
                <?php else: ?>
                    <div class="stat-list">
                        <?php foreach (array_slice($tarifas, 0, 4) as $t): ?>
                            <div class="stat-list__row">
                                <span>
                                    <?= e((string) $t['nome']) ?>
                                    <span class="small muted"><?= fmt_data((string) $t['vigencia_inicio']) ?></span>
                                </span>
                                <strong><?= fmt_numero($t['preco_kwh'], 2) ?> Kz</strong>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <a class="btn btn--secondary btn--sm mt-16" href="/tarifas.php">Gerir tarifas</a>
            </div>
        </div>

        <div class="card">
            <div class="card__head"><h3>Ciclo de vida</h3></div>
            <div class="card__body">
                <ul class="list list--divided">
                    <li class="list-item">
                        <span class="list-item__icon">1</span>
                        <div class="list-item__body">
                            <strong>Aberto</strong>
                            <p>Leituras podem ser registadas e corrigidas.</p>
                        </div>
                    </li>
                    <li class="list-item">
                        <span class="list-item__icon list-item__icon--warning">2</span>
                        <div class="list-item__body">
                            <strong>Em revisão</strong>
                            <p>Validação final. O fecho exige ausência de anomalias.</p>
                        </div>
                    </li>
                    <li class="list-item">
                        <span class="list-item__icon list-item__icon--success">3</span>
                        <div class="list-item__body">
                            <strong>Fechado</strong>
                            <p>Leituras imutáveis e tarifa congelada (RN-03).</p>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
