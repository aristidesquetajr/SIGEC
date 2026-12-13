<?php

declare(strict_types=1);

use App\Auth;
use App\Services\ProducaoService;

require __DIR__ . '/bootstrap.php';

Auth::requireRole(['administrador', 'tecnico']);

$pageTitle = 'Produção';
$pageSubtitle = 'Produção solar diária simulada e indisponibilidades registadas.';
$active = 'producao.php';

$mes = input('mes', date('Y-m'));

if (!preg_match('/^\d{4}-\d{2}$/', $mes)) {
    $mes = date('Y-m');
}

$inicio = $mes . '-01';
$fim = date('Y-m-t', strtotime($inicio));

$dias = ProducaoService::doMes($inicio, $fim);
$resumo = ProducaoService::resumo($inicio, $fim);
$maximo = max(1.0, $resumo['maximo']);

$porDia = [];

foreach ($dias as $dia) {
    $porDia[(string) $dia['data']] = $dia;
}

$meses = [];
$cursor = new DateTimeImmutable(date('Y-m-01'));
$cursor = $cursor->modify('-5 months');

for ($i = 0; $i < 12; $i++) {
    $meses[$cursor->format('Y-m')] = $cursor->format('Y-m');
    $cursor = $cursor->modify('+1 month');
}

require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Produção solar</h2>
        <p>Registe a energia diária e as indisponibilidades. Uma indisponibilidade gera alerta de falha de produção.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--secondary btn--sm" href="/equipamentos.php">Equipamentos</a>
        <a class="btn btn--ghost btn--sm" href="/alertas.php">Alertas</a>
    </div>
</div>

<div class="grid grid--4">
    <div class="kpi kpi--brand">
        <p class="kpi__label">Produção do mês</p>
        <p class="kpi__value"><?= fmt_numero($resumo['total']) ?> <small>kWh</small></p>
        <p class="kpi__meta"><?= count($dias) ?> dia(s) com registo em <?= e($mes) ?>.</p>
    </div>
    <div class="kpi">
        <p class="kpi__label">Média diária</p>
        <p class="kpi__value"><?= fmt_numero($resumo['media']) ?> <small>kWh</small></p>
        <p class="kpi__meta">Dias registados no período.</p>
    </div>
    <div class="kpi">
        <p class="kpi__label">Melhor dia</p>
        <p class="kpi__value"><?= fmt_numero($resumo['maximo']) ?> <small>kWh</small></p>
        <p class="kpi__meta">Pico de produção registado.</p>
    </div>
    <div class="kpi">
        <p class="kpi__label">Indisponibilidades</p>
        <p class="kpi__value"><?= (int) $resumo['indisponiveis'] ?></p>
        <p class="kpi__meta">Dias com produção indisponível.</p>
    </div>
</div>

<div class="card mt-24">
    <div class="card__head">
        <div>
            <h3>Curva diária — <?= e($mes) ?></h3>
            <p>Barras a amarelo representam dias sem produção (indisponibilidade).</p>
        </div>
        <form method="get" action="/producao.php" class="row">
            <select class="input" name="mes" onchange="this.form.submit()" aria-label="Mês">
                <?php foreach (array_reverse($meses, true) as $valor): ?>
                    <option value="<?= e($valor) ?>" <?= $valor === $mes ? 'selected' : '' ?>><?= e($valor) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
    <div class="card__body">
        <?php if ($dias === []): ?>
            <div class="empty-state">
                <strong>Sem produção registada</strong>
                <p>Registe a produção do primeiro dia no formulário abaixo.</p>
            </div>
        <?php else: ?>
            <div class="chart" role="img" aria-label="Produção diária de <?= e($mes) ?>">
                <?php
                $ultimo = end($dias);
                reset($dias);
                ?>
                <?php foreach ($dias as $dia): ?>
                    <?php
                    $valor = (float) $dia['energia_kwh'];
                    $altura = $valor > 0 ? max(4, (int) round(($valor / $maximo) * 170)) : 4;
                    ?>
                    <div class="chart__col <?= (string) $dia['data'] === (string) $ultimo['data'] ? 'chart__col--current' : '' ?>"
                         title="<?= fmt_data((string) $dia['data']) ?>: <?= fmt_kwh($valor) ?>">
                        <span class="chart__value"><?= (int) $dia['indisponivel'] === 1 ? '0' : fmt_numero($valor, 0) ?></span>
                        <div class="chart__bar" style="height:<?= $altura ?>px;<?= (int) $dia['indisponivel'] === 1 ? 'background:linear-gradient(180deg,#fbbf24,#d97706)' : '' ?>"></div>
                        <span class="chart__label"><?= date('d', strtotime((string) $dia['data'])) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="grid grid--form mt-24">
    <div class="card">
        <div class="card__head">
            <div>
                <h3>Registos diários</h3>
                <p>Um registo por data; voltar a guardar actualiza o valor.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Data</th>
                        <th class="num">Energia</th>
                        <th>Estado</th>
                        <th>Motivo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($dias === []): ?>
                        <tr><td colspan="4"><div class="empty-state"><strong>Sem registos</strong><p>Nenhuma produção lançada neste mês.</p></div></td></tr>
                    <?php else: ?>
                        <?php foreach (array_reverse($dias) as $dia): ?>
                            <tr>
                                <td><?= fmt_data((string) $dia['data']) ?></td>
                                <td class="num"><?= fmt_kwh($dia['energia_kwh']) ?></td>
                                <td>
                                    <?= (int) $dia['indisponivel'] === 1
                                        ? '<span class="badge badge--aviso">Indisponível</span>'
                                        : '<span class="badge badge--sucesso">Produzido</span>' ?>
                                </td>
                                <td class="small muted"><?= e((string) ($dia['motivo'] ?? '—')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card__head">
            <div>
                <h3>Registar produção</h3>
                <p>Energia em kWh produzida no dia.</p>
            </div>
        </div>
        <div class="card__body">
            <form method="post" action="/actions/producao_salvar.php" data-once>
                <?= csrf_field() ?>

                <div class="stack stack--sm">
                    <div class="field">
                        <label for="data">Data *</label>
                        <input id="data" name="data" type="date" required data-default-today>
                    </div>

                    <div class="field">
                        <label for="energia_kwh">Energia produzida (kWh) *</label>
                        <input id="energia_kwh" name="energia_kwh" type="number" step="0.01" min="0" required
                               placeholder="12.50">
                    </div>

                    <div class="field">
                        <label class="checkbox">
                            <input type="checkbox" name="indisponivel" value="1">
                            Produção indisponível neste dia
                        </label>
                    </div>

                    <div class="field">
                        <label for="motivo">Motivo</label>
                        <textarea id="motivo" name="motivo" maxlength="255"
                                  placeholder="Ex.: falha do inversor, manutenção programada…"></textarea>
                    </div>
                </div>

                <div class="form-actions mt-16">
                    <button class="btn btn--primary" type="submit">Guardar produção</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
