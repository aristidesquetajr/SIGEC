<?php

declare(strict_types=1);

use App\Auth;
use App\Database;

require __DIR__ . '/bootstrap.php';

Auth::requireRole(['administrador', 'gestor']);

$pageTitle = 'Tarifas';
$pageSubtitle = 'Preço por kWh e vigência aplicada aos períodos.';
$active = 'tarifas.php';

$tarifas = Database::fetchAll(
    'SELECT t.*, u.nome AS criado_por_nome
       FROM tarifas t
       LEFT JOIN utilizadores u ON u.id = t.criado_por
      ORDER BY t.vigencia_inicio DESC, t.id DESC'
);

$vigente = Database::fetchOne(
    'SELECT * FROM tarifas
      WHERE vigencia_inicio <= :data AND (vigencia_fim IS NULL OR vigencia_fim >= :data2)
      ORDER BY vigencia_inicio DESC LIMIT 1',
    ['data' => date('Y-m-d'), 'data2' => date('Y-m-d')]
);

$periodos = Database::fetchAll(
    "SELECT p.*, t.nome AS tarifa_nome
       FROM periodos p
       LEFT JOIN tarifas t ON t.id = p.tarifa_id
      WHERE p.estado = 'fechado'
      ORDER BY p.data_inicio DESC
      LIMIT 6"
);

require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Tarifas</h2>
        <p>A tarifa do fim do período é congelada no fecho. Alterações posteriores não recalculam períodos fechados (RN-03).</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--secondary btn--sm" href="/periodos.php">Períodos</a>
        <a class="btn btn--ghost btn--sm" href="/relatorios.php">Relatórios</a>
    </div>
</div>

<div class="grid grid--form">
    <div class="stack">
        <div class="card">
            <div class="card__head">
                <div>
                    <h3>Tarifas registadas</h3>
                    <p><?= count($tarifas) ?> tarifa(s).</p>
                </div>
                <?php if ($vigente !== null): ?>
                    <span class="chip">Vigente: <?= fmt_numero($vigente['preco_kwh'], 2) ?> Kz/kWh</span>
                <?php endif; ?>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Vigência</th>
                            <th class="num">Preço</th>
                            <th>Registo</th>
                            <th class="actions">Acções</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($tarifas === []): ?>
                            <tr><td colspan="5"><div class="empty-state"><strong>Sem tarifas</strong><p>Crie a primeira tarifa no formulário ao lado.</p></div></td></tr>
                        <?php else: ?>
                            <?php foreach ($tarifas as $t): ?>
                                <?php
                                $activa = $t['vigencia_inicio'] <= date('Y-m-d')
                                    && ($t['vigencia_fim'] === null || $t['vigencia_fim'] >= date('Y-m-d'));
                                ?>
                                <tr>
                                    <td>
                                        <strong><?= e((string) $t['nome']) ?></strong>
                                        <?php if ($activa): ?><span class="table__sub text-success">em vigor</span><?php endif; ?>
                                    </td>
                                    <td>
                                        <?= fmt_data((string) $t['vigencia_inicio']) ?>
                                        <span class="table__sub">
                                            <?= $t['vigencia_fim'] !== null ? 'até ' . fmt_data((string) $t['vigencia_fim']) : 'sem fim definido' ?>
                                        </span>
                                    </td>
                                    <td class="num"><strong><?= fmt_numero($t['preco_kwh'], 2) ?> Kz</strong></td>
                                    <td>
                                        <?= $t['criado_por_nome'] !== null ? e((string) $t['criado_por_nome']) : '—' ?>
                                        <span class="table__sub"><?= fmt_data((string) $t['criado_em']) ?></span>
                                    </td>
                                    <td class="actions">
                                        <?php if ($t['vigencia_fim'] === null): ?>
                                            <form method="post" action="/actions/tarifa_encerrar.php" class="row"
                                                  onsubmit="return confirm('Encerrar a vigência desta tarifa?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                                                <input class="input" type="date" name="vigencia_fim" required
                                                       style="max-width:150px" value="<?= date('Y-m-d') ?>">
                                                <button class="btn btn--secondary btn--sm" type="submit">Encerrar</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="muted small">encerrada</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if ($periodos !== []): ?>
            <div class="card">
                <div class="card__head">
                    <div>
                        <h3>Tarifa congelada nos últimos fechos</h3>
                        <p>Evidência de imutabilidade dos períodos fechados.</p>
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="table table--compact">
                        <thead>
                            <tr>
                                <th>Período</th>
                                <th>Tarifa</th>
                                <th class="num">Preço aplicado</th>
                                <th>Fechado em</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($periodos as $p): ?>
                                <tr>
                                    <td><strong><?= e((string) $p['referencia']) ?></strong></td>
                                    <td><?= $p['tarifa_nome'] !== null ? e((string) $p['tarifa_nome']) : '—' ?></td>
                                    <td class="num">
                                        <?= $p['preco_kwh_aplicado'] !== null ? fmt_numero($p['preco_kwh_aplicado'], 2) . ' Kz' : '—' ?>
                                    </td>
                                    <td><?= fmt_data_hora($p['fechado_em'] !== null ? (string) $p['fechado_em'] : null) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="stack">
        <div class="card">
            <div class="card__head">
                <div>
                    <h3>Nova tarifa</h3>
                    <p>Os intervalos de vigência não podem sobrepor-se.</p>
                </div>
            </div>
            <div class="card__body">
                <form method="post" action="/actions/tarifa_salvar.php" data-once>
                    <?= csrf_field() ?>

                    <div class="stack stack--sm">
                        <div class="field">
                            <label for="nome">Nome *</label>
                            <input id="nome" name="nome" type="text" maxlength="100" required
                                   placeholder="Tarifa Comunitária <?= date('Y') ?>">
                        </div>

                        <div class="field">
                            <label for="preco_kwh">Preço por kWh (Kz) *</label>
                            <input id="preco_kwh" name="preco_kwh" type="number" step="0.0001" min="0.0001" required
                                   placeholder="60.0000">
                        </div>

                        <div class="field">
                            <label for="vigencia_inicio">Início da vigência *</label>
                            <input id="vigencia_inicio" name="vigencia_inicio" type="date" required
                                   value="<?= date('Y-m-d') ?>">
                        </div>

                        <div class="field">
                            <label for="vigencia_fim">Fim da vigência</label>
                            <input id="vigencia_fim" name="vigencia_fim" type="date">
                            <span class="help">Deixe vazio para uma tarifa sem fim definido.</span>
                        </div>
                    </div>

                    <div class="form-actions mt-16">
                        <button class="btn btn--primary" type="submit">Criar tarifa</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card__head"><h3>Como o valor é calculado</h3></div>
            <div class="card__body">
                <p class="small muted">
                    <code>valor = consumo_kWh × preço_kWh</code> da tarifa vigente no último dia do período.
                </p>
                <ul class="list list--divided mt-16">
                    <li class="list-item">
                        <span class="list-item__icon list-item__icon--success">✓</span>
                        <div class="list-item__body">
                            <strong>Snapshot no fecho</strong>
                            <p>O preço aplicado fica gravado no período e em cada demonstrativo.</p>
                        </div>
                    </li>
                    <li class="list-item">
                        <span class="list-item__icon list-item__icon--warning">!</span>
                        <div class="list-item__body">
                            <strong>Sem retroactividade</strong>
                            <p>Uma nova tarifa só afecta períodos fechados depois da sua entrada em vigor.</p>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
