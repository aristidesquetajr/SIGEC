<?php

declare(strict_types=1);

use App\Auth;
use App\Database;

require __DIR__ . '/bootstrap.php';

Auth::requireLogin();

$user = Auth::user();
$perfil = (string) $user['perfil'];
$consumidor = $perfil === 'consumidor';

$pageTitle = 'Alertas';
$pageSubtitle = $consumidor
    ? 'Situações que requerem atenção na sua unidade.'
    : 'Anomalias de leitura, consumos excessivos, falhas de produção e manutenções.';
$active = 'alertas.php';

$filtro = input('filtro', 'abertos');
$tipo = input('tipo');

$sql = "SELECT a.*, u.codigo AS unidade_codigo, u.designacao AS unidade_designacao,
               c.numero_serie, r.nome AS resolvido_por_nome
          FROM alertas a
          LEFT JOIN unidades u ON u.id = a.unidade_id
          LEFT JOIN contadores c ON c.id = a.contador_id
          LEFT JOIN utilizadores r ON r.id = a.resolvido_por
         WHERE 1 = 1";
$params = [];

if ($filtro === 'abertos') {
    $sql .= ' AND a.resolvido = 0';
} elseif ($filtro === 'resolvidos') {
    $sql .= ' AND a.resolvido = 1';
}

if (in_array($tipo, ['leitura_incoerente', 'consumo_negativo', 'consumo_excessivo', 'falha_producao', 'manutencao', 'outro'], true)) {
    $sql .= ' AND a.tipo = :tipo';
    $params['tipo'] = $tipo;
}

if ($consumidor) {
    $sql .= ' AND a.unidade_id = :unidade';
    $params['unidade'] = (int) $user['unidade_id'];
}

$sql .= " ORDER BY a.resolvido ASC,
                   FIELD(a.severidade, 'alta', 'media', 'baixa'),
                   a.criado_em DESC
          LIMIT 100";

$alertas = Database::fetchAll($sql, $params);

$contagens = Database::fetchOne(
    "SELECT
        SUM(tipo = 'consumo_negativo') AS negativos,
        SUM(tipo = 'consumo_excessivo') AS excessivos,
        SUM(tipo = 'falha_producao') AS producao,
        SUM(tipo = 'manutencao') AS manutencoes,
        SUM(resolvido = 0) AS abertos
      FROM alertas" . ($consumidor ? ' WHERE unidade_id = ' . (int) $user['unidade_id'] : '')
) ?? [];

require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Alertas</h2>
        <p>Prioridade por severidade. Resolver um alerta exige uma acção concreta (correcção, manutenção ou validação).</p>
    </div>
    <div class="page-head__actions">
        <?php if (!$consumidor): ?>
            <a class="btn btn--secondary btn--sm" href="/leituras.php?estado=anomala">Leituras anómalas</a>
            <a class="btn btn--ghost btn--sm" href="/manutencoes.php">Manutenções</a>
        <?php endif; ?>
    </div>
</div>

<div class="grid grid--4">
    <div class="kpi">
        <p class="kpi__label">Por resolver</p>
        <p class="kpi__value"><?= (int) ($contagens['abertos'] ?? 0) ?></p>
        <p class="kpi__meta">Alertas abertos <?= $consumidor ? 'na sua unidade' : 'na instalação' ?>.</p>
    </div>
    <div class="kpi">
        <p class="kpi__label">Consumo negativo</p>
        <p class="kpi__value"><?= (int) ($contagens['negativos'] ?? 0) ?></p>
        <p class="kpi__meta">Leituras inferiores à anterior.</p>
    </div>
    <div class="kpi">
        <p class="kpi__label">Consumo excessivo</p>
        <p class="kpi__value"><?= (int) ($contagens['excessivos'] ?? 0) ?></p>
        <p class="kpi__meta">Acima do limite aplicável.</p>
    </div>
    <div class="kpi">
        <p class="kpi__label">Produção / manutenção</p>
        <p class="kpi__value"><?= (int) ($contagens['producao'] ?? 0) + (int) ($contagens['manutencoes'] ?? 0) ?></p>
        <p class="kpi__meta">Falhas de produção e intervenções.</p>
    </div>
</div>

<div class="card mt-24">
    <div class="card__head">
        <div>
            <h3>Lista de alertas</h3>
            <p><?= count($alertas) ?> alerta(s) no filtro actual.</p>
        </div>
        <input class="input" style="max-width:220px" type="search" placeholder="Filtrar…"
               data-filter-target="#tabela-alertas" aria-label="Filtrar alertas">
    </div>

    <form class="filters card__body" method="get" action="/alertas.php" style="border-bottom:1px solid var(--line)">
        <div class="field">
            <label for="filtro">Estado</label>
            <select id="filtro" name="filtro">
                <?php foreach (['abertos' => 'Por resolver', 'resolvidos' => 'Resolvidos', 'todos' => 'Todos'] as $valor => $nome): ?>
                    <option value="<?= e($valor) ?>" <?= $filtro === $valor ? 'selected' : '' ?>><?= e($nome) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="tipo">Tipo</label>
            <select id="tipo" name="tipo">
                <option value="">Todos</option>
                <?php foreach (['consumo_negativo', 'consumo_excessivo', 'leitura_incoerente', 'falha_producao', 'manutencao', 'outro'] as $valor): ?>
                    <option value="<?= e($valor) ?>" <?= $tipo === $valor ? 'selected' : '' ?>><?= e(rotulo($valor)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <button class="btn btn--secondary btn--sm" type="submit">Filtrar</button>
        <a class="btn btn--ghost btn--sm" href="/alertas.php">Limpar</a>
    </form>

    <div class="table-wrap">
        <table class="table" id="tabela-alertas">
            <thead>
                <tr>
                    <th>Severidade</th>
                    <th>Tipo</th>
                    <th>Mensagem</th>
                    <th>Origem</th>
                    <th>Criado</th>
                    <th class="actions">Acções</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($alertas === []): ?>
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                <strong>Sem alertas</strong>
                                <p>Nenhum alerta corresponde ao filtro aplicado.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($alertas as $a): ?>
                        <tr>
                            <td><?= badge((string) $a['severidade']) ?></td>
                            <td><?= e(rotulo((string) $a['tipo'])) ?></td>
                            <td>
                                <?= e((string) $a['mensagem']) ?>
                                <?php if ((int) $a['resolvido'] === 1): ?>
                                    <span class="table__sub">
                                        Resolvido em <?= fmt_data_hora($a['resolvido_em'] !== null ? (string) $a['resolvido_em'] : null) ?>
                                        <?= $a['resolvido_por_nome'] !== null ? 'por ' . e((string) $a['resolvido_por_nome']) : '' ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= $a['unidade_codigo'] !== null ? e((string) $a['unidade_codigo']) : 'Instalação' ?>
                                <?php if ($a['numero_serie'] !== null): ?>
                                    <span class="table__sub"><?= e((string) $a['numero_serie']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?= fmt_data_hora((string) $a['criado_em']) ?></td>
                            <td class="actions">
                                <?php if ((int) $a['resolvido'] === 0 && !$consumidor): ?>
                                    <form method="post" action="/actions/alerta_resolver.php" style="display:inline"
                                          onsubmit="return confirm('Marcar este alerta como resolvido?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                        <button class="btn btn--secondary btn--sm" type="submit">Resolver</button>
                                    </form>
                                <?php elseif ((int) $a['resolvido'] === 1): ?>
                                    <span class="badge badge--sucesso">Resolvido</span>
                                <?php else: ?>
                                    <span class="muted small">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="grid grid--2 mt-24">
    <div class="card">
        <div class="card__head"><h3>Origens automáticas</h3></div>
        <div class="card__body">
            <ul class="list list--divided">
                <li class="list-item">
                    <span class="list-item__icon list-item__icon--danger">!</span>
                    <div class="list-item__body">
                        <strong>Consumo negativo</strong>
                        <p>Gerado quando o valor da leitura é inferior à leitura anterior. O consumo não é calculado (RN-02).</p>
                    </div>
                </li>
                <li class="list-item">
                    <span class="list-item__icon list-item__icon--warning">↑</span>
                    <div class="list-item__body">
                        <strong>Consumo excessivo</strong>
                        <p>Gerado quando o consumo ultrapassa o limite global ou o limite definido para a unidade.</p>
                    </div>
                </li>
                <li class="list-item">
                    <span class="list-item__icon">☀</span>
                    <div class="list-item__body">
                        <strong>Falha de produção</strong>
                        <p>Gerado quando a produção diária é registada como indisponível.</p>
                    </div>
                </li>
            </ul>
        </div>
    </div>

    <div class="card">
        <div class="card__head"><h3>Fecho bloqueado por anomalias</h3></div>
        <div class="card__body">
            <p class="small muted">
                Um período com leituras anómalas não pode ser fechado. Corrija a leitura com motivo auditado;
                o alerta associado é resolvido automaticamente.
            </p>
            <?php if (!$consumidor): ?>
                <div class="btn-group mt-16">
                    <a class="btn btn--secondary btn--sm" href="/leituras.php?estado=anomala">Corrigir leituras</a>
                    <a class="btn btn--ghost btn--sm" href="/periodos.php">Abrir períodos</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
