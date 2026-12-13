<?php

declare(strict_types=1);

use App\Auth;
use App\Services\DashboardService;
use App\Services\RelatorioService;

require __DIR__ . '/bootstrap.php';

Auth::requireLogin();

$user = Auth::user();
$perfil = (string) $user['perfil'];
$consumidor = $perfil === 'consumidor';

$pageTitle = 'Dashboard';
$pageSubtitle = $consumidor
    ? 'O seu consumo, contadores e demonstrativos.'
    : 'Visão geral da instalação solar partilhada e dos consumos da comunidade.';
$active = 'dashboard.php';

if ($consumidor) {
    $temUnidade = !empty($user['unidade_id']);
    $dados = $temUnidade ? DashboardService::resumoUnidade((int) $user['unidade_id']) : null;
    $periodo = $dados['periodo'] ?? App\Services\ConsumoService::periodoCorrente();
    $consumo = $dados['consumo'] ?? null;
    $ultimoDemo = $dados['demonstrativos'][0] ?? null;
    $alertas = $temUnidade ? DashboardService::alertasAbertos(6, (int) $user['unidade_id']) : [];
} else {
    $resumo = DashboardService::resumoGeral();
    $periodo = $resumo['periodo'];
    $leituras = DashboardService::ultimasLeituras(8);
    $alertas = DashboardService::alertasAbertos(6);
    $historico = RelatorioService::historico(null, 1);
    $ultimoFechado = $historico !== [] ? $historico[count($historico) - 1] : null;
}

$acoes = [];
if (in_array($perfil, ['administrador', 'tecnico'], true)) {
    $acoes[] = ['Nova leitura', '/leituras.php', 'btn--primary'];
    $acoes[] = ['Substituir contador', '/contadores.php', 'btn--secondary'];
}
if (in_array($perfil, ['administrador', 'gestor'], true)) {
    $acoes[] = ['Gerir períodos', '/periodos.php', 'btn--secondary'];
}
$acoes[] = ['Ver relatórios', '/relatorios.php', 'btn--secondary'];

require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h2><?= $consumidor ? 'O meu consumo' : 'Resumo da comunidade' ?></h2>
        <p>
            <?= $consumidor
                ? 'Acompanhe o consumo da sua unidade, os alertas e os demonstrativos simulados.'
                : 'Indicadores do período actual, últimas leituras e alertas por resolver.' ?>
        </p>
    </div>
    <div class="page-head__actions">
        <?php foreach ($acoes as [$rotuloAcao, $url, $classe]): ?>
            <a class="btn <?= e($classe) ?> btn--sm" href="<?= e($url) ?>"><?= e($rotuloAcao) ?></a>
        <?php endforeach; ?>
    </div>
</div>

<?php if ($consumidor && !$temUnidade): ?>
    <div class="alert alert--aviso">
        <span>A sua conta não está associada a uma unidade consumidora. Contacte o administrador.</span>
    </div>
<?php endif; ?>

<div class="stack">
    <div class="grid grid--4">
        <?php if ($consumidor): ?>
            <div class="kpi kpi--brand">
                <p class="kpi__label">Consumo do período</p>
                <p class="kpi__value">
                    <?= $consumo !== null && $consumo['com_leitura'] ? fmt_numero($consumo['total']) : '—' ?>
                    <small>kWh</small>
                </p>
                <p class="kpi__meta">
                    <?= e((string) $periodo['referencia']) ?>
                    <?php if ($consumo !== null && $consumo['negativo']): ?>
                        · anomalia detectada
                    <?php endif; ?>
                </p>
            </div>

            <div class="kpi">
                <p class="kpi__label">Último demonstrativo</p>
                <p class="kpi__value"><?= $ultimoDemo !== null ? fmt_kz($ultimoDemo['valor']) : '—' ?></p>
                <p class="kpi__meta">
                    <?= $ultimoDemo !== null
                        ? 'Período ' . e((string) $ultimoDemo['referencia']) . ' · ' . fmt_kwh($ultimoDemo['consumo_kwh'])
                        : 'Ainda não existem períodos fechados.' ?>
                </p>
            </div>

            <div class="kpi">
                <p class="kpi__label">Contadores</p>
                <p class="kpi__value"><?= $dados !== null ? count($dados['contadores']) : 0 ?></p>
                <p class="kpi__meta">
                    <?= $dados !== null
                        ? count(array_filter($dados['contadores'], static fn (array $c): bool => $c['estado'] === 'ativo')) . ' activo(s)'
                        : 'Sem unidade associada' ?>
                </p>
            </div>

            <div class="kpi">
                <p class="kpi__label">Alertas abertos</p>
                <p class="kpi__value"><?= $dados !== null ? (int) $dados['alertas'] : 0 ?></p>
                <p class="kpi__meta">Alertas da sua unidade por resolver.</p>
            </div>
        <?php else: ?>
            <div class="kpi kpi--brand">
                <p class="kpi__label">Consumo do período</p>
                <p class="kpi__value">
                    <?= fmt_numero($resumo['consumo_total']) ?> <small>kWh</small>
                </p>
                <p class="kpi__meta">
                    <?= e((string) $periodo['referencia']) ?> ·
                    <?= (int) $resumo['unidades_com_leitura'] ?> unidade(s) com leitura
                </p>
            </div>

            <div class="kpi">
                <p class="kpi__label">Último período fechado</p>
                <p class="kpi__value">
                    <?= $ultimoFechado !== null ? fmt_numero($ultimoFechado['consumo_total']) : '—' ?>
                    <small>kWh</small>
                </p>
                <p class="kpi__meta">
                    <?= $ultimoFechado !== null
                        ? e((string) $ultimoFechado['referencia']) . ' · ' . fmt_kz($ultimoFechado['valor_total'])
                        : 'Ainda sem períodos fechados.' ?>
                </p>
            </div>

            <div class="kpi">
                <p class="kpi__label">Instalação</p>
                <p class="kpi__value"><?= (int) $resumo['unidades'] ?> <small>unidades</small></p>
                <p class="kpi__meta">
                    <?= (int) $resumo['contadores'] ?> contador(es) activo(s) ·
                    produção <?= fmt_kwh($resumo['producao_mes']) ?> este mês
                </p>
            </div>

            <div class="kpi">
                <p class="kpi__label">Alertas abertos</p>
                <p class="kpi__value"><?= (int) $resumo['alertas'] ?></p>
                <p class="kpi__meta">
                    <?= (int) $resumo['anomalias'] > 0
                        ? (int) $resumo['anomalias'] . ' anomalia(s) de consumo no período'
                        : 'Sem anomalias de consumo no período' ?>
                </p>
            </div>
        <?php endif; ?>
    </div>

    <div class="period-banner">
        <div class="period-banner__mark" aria-hidden="true">▤</div>
        <div class="period-banner__body">
            <strong>Período em curso: <?= e((string) $periodo['referencia']) ?></strong>
            <p>
                <?= fmt_data((string) $periodo['data_inicio']) ?> a <?= fmt_data((string) $periodo['data_fim']) ?>
                <?php if ($consumidor): ?>
                    · consumo calculado pela diferença entre leituras válidas
                <?php endif; ?>
            </p>
        </div>
        <div class="period-banner__actions">
            <?= badge((string) $periodo['estado']) ?>
            <?php if (!empty($periodo['id']) && !$consumidor): ?>
                <a class="btn btn--secondary btn--sm" href="/periodos.php?ver=<?= (int) $periodo['id'] ?>">Ver período</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($consumidor): ?>
        <?php if ($dados !== null): ?>
            <div class="grid grid--sidebar">
                <div class="card">
                    <div class="card__head">
                        <div>
                            <h3>Contadores da unidade <?= e((string) ($dados['unidade']['codigo'] ?? '')) ?></h3>
                            <p>Sequência de medições do dispositivo actual e dos anteriores.</p>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Contador</th>
                                    <th>Estado</th>
                                    <th>Instalação</th>
                                    <th class="num">Última leitura</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($dados['contadores'] as $contador): ?>
                                    <tr>
                                        <td>
                                            <strong><?= e((string) $contador['numero_serie']) ?></strong>
                                            <?php if ($contador['contador_anterior_id'] !== null): ?>
                                                <span class="table__sub">substitui #<?= (int) $contador['contador_anterior_id'] ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= badge((string) $contador['estado']) ?></td>
                                        <td><?= fmt_data((string) $contador['data_instalacao']) ?></td>
                                        <td class="num">
                                            <?php if ($contador['ultima_leitura'] !== null): ?>
                                                <strong><?= fmt_kwh($contador['ultima_leitura']) ?></strong>
                                                <span class="table__sub"><?= fmt_data((string) $contador['ultima_data']) ?></span>
                                            <?php else: ?>
                                                <span class="muted">Sem leituras</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <div class="card__head">
                        <div>
                            <h3>Demonstrativos</h3>
                            <p>Valores simulados dos períodos fechados.</p>
                        </div>
                    </div>
                    <div class="card__body">
                        <?php if ($dados['demonstrativos'] === []): ?>
                            <div class="empty-state">
                                <strong>Sem demonstrativos</strong>
                                <p>Os valores aparecem depois do fecho do primeiro período.</p>
                            </div>
                        <?php else: ?>
                            <ul class="list list--divided">
                                <?php foreach ($dados['demonstrativos'] as $demo): ?>
                                    <li>
                                        <div class="row row--between">
                                            <div>
                                                <strong><?= e((string) $demo['referencia']) ?></strong>
                                                <p class="small muted">
                                                    <?= fmt_kwh($demo['consumo_kwh']) ?> ×
                                                    <?= fmt_numero($demo['preco_kwh'], 2) ?> Kz/kWh
                                                </p>
                                            </div>
                                            <strong><?= fmt_kz($demo['valor']) ?></strong>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="grid grid--sidebar">
                <div class="card">
                    <div class="card__head">
                        <div>
                            <h3>Últimas leituras</h3>
                            <p>Registos mais recentes da sua unidade.</p>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Data</th>
                                    <th>Contador</th>
                                    <th class="num">Valor</th>
                                    <th class="num">Consumo</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($dados['leituras'] === []): ?>
                                    <tr><td colspan="5"><div class="empty-state"><strong>Sem leituras</strong><p>Ainda não foram registadas leituras.</p></div></td></tr>
                                <?php else: ?>
                                    <?php foreach ($dados['leituras'] as $leitura): ?>
                                        <tr>
                                            <td><?= fmt_data((string) $leitura['data_leitura']) ?></td>
                                            <td><?= e((string) $leitura['numero_serie']) ?></td>
                                            <td class="num"><?= fmt_kwh($leitura['valor']) ?></td>
                                            <td class="num"><?= $leitura['consumo_kwh'] !== null ? fmt_kwh($leitura['consumo_kwh']) : '—' ?></td>
                                            <td><?= badge((string) $leitura['estado']) ?></td>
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
                            <h3>Alertas da unidade</h3>
                            <p>Situações que requerem atenção.</p>
                        </div>
                        <a class="btn btn--ghost btn--sm" href="/alertas.php">Ver todos</a>
                    </div>
                    <div class="card__body">
                        <?php if ($alertas === []): ?>
                            <div class="empty-state">
                                <strong>Sem alertas abertos</strong>
                                <p>O consumo da unidade está dentro dos parâmetros.</p>
                            </div>
                        <?php else: ?>
                            <ul class="list list--divided">
                                <?php foreach ($alertas as $alerta): ?>
                                    <li class="list-item">
                                        <span class="list-item__icon list-item__icon--<?= $alerta['severidade'] === 'alta' ? 'danger' : ($alerta['severidade'] === 'media' ? 'warning' : 'success') ?>">!</span>
                                        <div class="list-item__body">
                                            <strong><?= e(rotulo((string) $alerta['tipo'])) ?></strong>
                                            <p><?= e((string) $alerta['mensagem']) ?></p>
                                        </div>
                                        <span class="list-item__meta"><?= fmt_data_hora((string) $alerta['criado_em']) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="grid grid--sidebar">
            <div class="card">
                <div class="card__head">
                    <div>
                        <h3>Últimas leituras</h3>
                        <p>Movimento recente dos contadores da comunidade.</p>
                    </div>
                    <a class="btn btn--ghost btn--sm" href="/leituras.php">Gerir leituras</a>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Data</th>
                                <th>Unidade</th>
                                <th>Contador</th>
                                <th class="num">Valor</th>
                                <th class="num">Consumo</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($leituras === []): ?>
                                <tr><td colspan="6"><div class="empty-state"><strong>Sem leituras</strong><p>Comece por registar uma leitura.</p></div></td></tr>
                            <?php else: ?>
                                <?php foreach ($leituras as $leitura): ?>
                                    <tr>
                                        <td><?= fmt_data((string) $leitura['data_leitura']) ?></td>
                                        <td>
                                            <strong><?= e((string) $leitura['unidade_codigo']) ?></strong>
                                            <span class="table__sub"><?= e((string) $leitura['unidade_designacao']) ?></span>
                                        </td>
                                        <td><?= e((string) $leitura['numero_serie']) ?></td>
                                        <td class="num"><?= fmt_kwh($leitura['valor']) ?></td>
                                        <td class="num"><?= $leitura['consumo_kwh'] !== null ? fmt_kwh($leitura['consumo_kwh']) : '—' ?></td>
                                        <td><?= badge((string) $leitura['estado']) ?></td>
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
                        <h3>Alertas por resolver</h3>
                        <p>Prioridade: alta → média → baixa.</p>
                    </div>
                    <a class="btn btn--ghost btn--sm" href="/alertas.php">Ver todos</a>
                </div>
                <div class="card__body">
                    <?php if ($alertas === []): ?>
                        <div class="empty-state">
                            <strong>Sem alertas</strong>
                            <p>Todas as situações foram resolvidas.</p>
                        </div>
                    <?php else: ?>
                        <ul class="list list--divided">
                            <?php foreach ($alertas as $alerta): ?>
                                <li class="list-item">
                                    <span class="list-item__icon list-item__icon--<?= $alerta['severidade'] === 'alta' ? 'danger' : ($alerta['severidade'] === 'media' ? 'warning' : 'success') ?>">!</span>
                                    <div class="list-item__body">
                                        <strong>
                                            <?= e(rotulo((string) $alerta['tipo'])) ?>
                                            <?= badge((string) $alerta['severidade']) ?>
                                        </strong>
                                        <p><?= e((string) $alerta['mensagem']) ?></p>
                                        <p class="small muted">
                                            <?= $alerta['unidade_codigo'] !== null ? e((string) $alerta['unidade_codigo']) : 'Instalação' ?>
                                            · <?= fmt_data_hora((string) $alerta['criado_em']) ?>
                                        </p>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card__head">
                <div>
                    <h3>Fluxos essenciais do MVP</h3>
                    <p>As quatro demonstrações exigidas pelo enunciado.</p>
                </div>
            </div>
            <div class="card__body">
                <div class="grid grid--4">
                    <div>
                        <p class="kpi__label">01 · Leitura</p>
                        <p class="small muted mt-16">Registar leitura e calcular consumo pela diferença entre leituras válidas.</p>
                        <?php if (in_array($perfil, ['administrador', 'tecnico'], true)): ?>
                            <a class="btn btn--secondary btn--sm mt-16" href="/leituras.php">Abrir</a>
                        <?php endif; ?>
                    </div>
                    <div>
                        <p class="kpi__label">02 · Substituição</p>
                        <p class="small muted mt-16">Registar a leitura final do contador antigo e a inicial do novo.</p>
                        <?php if (in_array($perfil, ['administrador', 'tecnico'], true)): ?>
                            <a class="btn btn--secondary btn--sm mt-16" href="/contadores.php">Abrir</a>
                        <?php endif; ?>
                    </div>
                    <div>
                        <p class="kpi__label">03 · Anomalia</p>
                        <p class="small muted mt-16">Detectar leitura incoerente e corrigir com motivo auditado.</p>
                        <a class="btn btn--secondary btn--sm mt-16" href="/alertas.php">Abrir</a>
                    </div>
                    <div>
                        <p class="kpi__label">04 · Fecho</p>
                        <p class="small muted mt-16">Fechar o período e gerar o demonstrativo simulado por unidade.</p>
                        <?php if (in_array($perfil, ['administrador', 'gestor'], true)): ?>
                            <a class="btn btn--secondary btn--sm mt-16" href="/periodos.php">Abrir</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
