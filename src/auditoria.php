<?php

declare(strict_types=1);

use App\Auth;
use App\Database;

require __DIR__ . '/bootstrap.php';

Auth::requireRole(['administrador']);

$pageTitle = 'Auditoria';
$pageSubtitle = 'Registo imutável das operações críticas do sistema (RN-04).';
$active = 'auditoria.php';

$entidade = input('entidade');
$utilizadorId = input_int('utilizador');

$sql = "SELECT a.*, u.nome AS utilizador_nome, u.perfil
          FROM auditoria a
          LEFT JOIN utilizadores u ON u.id = a.utilizador_id
         WHERE 1 = 1";
$params = [];

if ($entidade !== '') {
    $sql .= ' AND a.entidade = :entidade';
    $params['entidade'] = $entidade;
}

if ($utilizadorId > 0) {
    $sql .= ' AND a.utilizador_id = :utilizador';
    $params['utilizador'] = $utilizadorId;
}

$sql .= ' ORDER BY a.criado_em DESC, a.id DESC LIMIT 200';

$registos = Database::fetchAll($sql, $params);
$entidades = Database::fetchAll('SELECT DISTINCT entidade FROM auditoria ORDER BY entidade');
$utilizadores = Database::fetchAll('SELECT id, nome, perfil FROM utilizadores ORDER BY nome');

$contagens = Database::fetchOne(
    "SELECT COUNT(*) AS total,
            COUNT(DISTINCT utilizador_id) AS utilizadores,
            COUNT(DISTINCT entidade) AS entidades,
            SUM(criado_em >= NOW() - INTERVAL 7 DAY) AS semana
       FROM auditoria"
) ?? [];

require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Auditoria</h2>
        <p>Quem fez o quê, quando e a partir de que IP. Correções de leituras preservam sempre o valor anterior.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--secondary btn--sm" href="/leituras.php?estado=corrigida">Leituras corrigidas</a>
        <a class="btn btn--ghost btn--sm" href="/perfil.php">O meu perfil</a>
    </div>
</div>

<div class="grid grid--4">
    <div class="kpi">
        <p class="kpi__label">Registos</p>
        <p class="kpi__value"><?= (int) ($contagens['total'] ?? 0) ?></p>
        <p class="kpi__meta">Operações auditadas.</p>
    </div>
    <div class="kpi">
        <p class="kpi__label">Últimos 7 dias</p>
        <p class="kpi__value"><?= (int) ($contagens['semana'] ?? 0) ?></p>
        <p class="kpi__meta">Actividade recente.</p>
    </div>
    <div class="kpi">
        <p class="kpi__label">Utilizadores</p>
        <p class="kpi__value"><?= (int) ($contagens['utilizadores'] ?? 0) ?></p>
        <p class="kpi__meta">Com acções registadas.</p>
    </div>
    <div class="kpi">
        <p class="kpi__label">Entidades</p>
        <p class="kpi__value"><?= (int) ($contagens['entidades'] ?? 0) ?></p>
        <p class="kpi__meta">Tipos de objecto auditados.</p>
    </div>
</div>

<div class="card mt-24">
    <div class="card__head">
        <div>
            <h3>Registo de operações</h3>
            <p><?= count($registos) ?> linha(s) — máximo de 200.</p>
        </div>
        <input class="input" style="max-width:220px" type="search" placeholder="Filtrar…"
               data-filter-target="#tabela-auditoria" aria-label="Filtrar auditoria">
    </div>

    <form class="filters card__body" method="get" action="/auditoria.php" style="border-bottom:1px solid var(--line)">
        <div class="field">
            <label for="f-entidade">Entidade</label>
            <select id="f-entidade" name="entidade">
                <option value="">Todas</option>
                <?php foreach ($entidades as $e): ?>
                    <option value="<?= e((string) $e['entidade']) ?>" <?= $entidade === $e['entidade'] ? 'selected' : '' ?>>
                        <?= e((string) $e['entidade']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="f-utilizador">Utilizador</label>
            <select id="f-utilizador" name="utilizador">
                <option value="0">Todos</option>
                <?php foreach ($utilizadores as $u): ?>
                    <option value="<?= (int) $u['id'] ?>" <?= $utilizadorId === (int) $u['id'] ? 'selected' : '' ?>>
                        <?= e((string) $u['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button class="btn btn--secondary btn--sm" type="submit">Filtrar</button>
        <a class="btn btn--ghost btn--sm" href="/auditoria.php">Limpar</a>
    </form>

    <div class="table-wrap">
        <table class="table table--compact" id="tabela-auditoria">
            <thead>
                <tr>
                    <th>Data</th>
                    <th>Utilizador</th>
                    <th>Acção</th>
                    <th>Entidade</th>
                    <th>Detalhe</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($registos === []): ?>
                    <tr><td colspan="6"><div class="empty-state"><strong>Sem registos</strong><p>Nenhuma operação corresponde ao filtro.</p></div></td></tr>
                <?php else: ?>
                    <?php foreach ($registos as $r): ?>
                        <tr>
                            <td class="nowrap"><?= fmt_data_hora((string) $r['criado_em']) ?></td>
                            <td>
                                <?= $r['utilizador_nome'] !== null ? e((string) $r['utilizador_nome']) : 'Sistema' ?>
                                <?php if ($r['perfil'] !== null): ?>
                                    <span class="table__sub"><?= e(rotulo((string) $r['perfil'])) ?></span>
                                <?php endif; ?>
                            </td>
                            <td><span class="mono"><?= e((string) $r['acao']) ?></span></td>
                            <td>
                                <?= e((string) $r['entidade']) ?>
                                <?php if ($r['entidade_id'] !== null): ?>
                                    <span class="table__sub">#<?= (int) $r['entidade_id'] ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <?php if ($r['detalhe'] !== null): ?>
                                    <details>
                                        <summary>ver</summary>
                                        <pre class="mono" style="white-space:pre-wrap;margin:6px 0 0;font-size:.72rem"><?= e((string) $r['detalhe']) ?></pre>
                                    </details>
                                <?php else: ?>
                                    <span class="muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="mono small"><?= e((string) ($r['ip'] ?? '—')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
