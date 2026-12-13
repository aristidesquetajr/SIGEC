<?php

declare(strict_types=1);

use App\Auth;
use App\Database;

require __DIR__ . '/bootstrap.php';

Auth::requireRole(['administrador', 'tecnico']);

$pageTitle = 'Manutenções';
$pageSubtitle = 'Intervenções preventivas e correctivas no parque técnico.';
$active = 'manutencoes.php';

$equipamentoFiltro = input_int('equipamento');
$estadoFiltro = input('estado');

$sql = "SELECT m.*, e.designacao AS equipamento_designacao, e.tipo AS equipamento_tipo,
               u.nome AS registado_por_nome
          FROM manutencoes m
          JOIN equipamentos e ON e.id = m.equipamento_id
          LEFT JOIN utilizadores u ON u.id = m.registado_por
         WHERE 1 = 1";
$params = [];

if ($equipamentoFiltro > 0) {
    $sql .= ' AND m.equipamento_id = :equipamento';
    $params['equipamento'] = $equipamentoFiltro;
}

if (in_array($estadoFiltro, ['aberta', 'em_curso', 'concluida'], true)) {
    $sql .= ' AND m.estado = :estado';
    $params['estado'] = $estadoFiltro;
}

$sql .= " ORDER BY m.estado = 'concluida' ASC, FIELD(m.estado, 'em_curso', 'aberta'), m.data_inicio DESC";

$manutencoes = Database::fetchAll($sql, $params);
$equipamentos = Database::fetchAll('SELECT * FROM equipamentos ORDER BY designacao');

$resumo = Database::fetchOne(
    "SELECT
        SUM(estado = 'aberta') AS abertas,
        SUM(estado = 'em_curso') AS em_curso,
        SUM(estado = 'concluida') AS concluidas,
        COALESCE(SUM(CASE WHEN estado = 'concluida' THEN custo ELSE 0 END), 0) AS custo_total
      FROM manutencoes"
) ?? [];

require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Manutenções</h2>
        <p>Planeie intervenções preventivas e acompanhe correctivas. Concluir exige data de fim e pode registar custo.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--secondary btn--sm" href="/equipamentos.php">Equipamentos</a>
    </div>
</div>

<div class="grid grid--4">
    <div class="kpi">
        <p class="kpi__label">Abertas</p>
        <p class="kpi__value"><?= (int) ($resumo['abertas'] ?? 0) ?></p>
        <p class="kpi__meta">Planeadas, ainda não iniciadas.</p>
    </div>
    <div class="kpi">
        <p class="kpi__label">Em curso</p>
        <p class="kpi__value"><?= (int) ($resumo['em_curso'] ?? 0) ?></p>
        <p class="kpi__meta">Intervenção a decorrer.</p>
    </div>
    <div class="kpi">
        <p class="kpi__label">Concluídas</p>
        <p class="kpi__value"><?= (int) ($resumo['concluidas'] ?? 0) ?></p>
        <p class="kpi__meta">Histórico de intervenções.</p>
    </div>
    <div class="kpi">
        <p class="kpi__label">Custo acumulado</p>
        <p class="kpi__value" style="font-size:1.45rem"><?= fmt_kz($resumo['custo_total'] ?? 0) ?></p>
        <p class="kpi__meta">Apenas manutenções concluídas.</p>
    </div>
</div>

<div class="grid grid--form mt-24">
    <div class="card">
        <div class="card__head">
            <div>
                <h3>Intervenções</h3>
                <p><?= count($manutencoes) ?> registo(s).</p>
            </div>
            <input class="input" style="max-width:220px" type="search" placeholder="Filtrar…"
                   data-filter-target="#tabela-manutencoes" aria-label="Filtrar manutenções">
        </div>

        <form class="filters card__body" method="get" action="/manutencoes.php" style="border-bottom:1px solid var(--line)">
            <div class="field">
                <label for="f-equipamento">Equipamento</label>
                <select id="f-equipamento" name="equipamento">
                    <option value="0">Todos</option>
                    <?php foreach ($equipamentos as $eq): ?>
                        <option value="<?= (int) $eq['id'] ?>" <?= $equipamentoFiltro === (int) $eq['id'] ? 'selected' : '' ?>>
                            <?= e((string) $eq['designacao']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="f-estado">Estado</label>
                <select id="f-estado" name="estado">
                    <option value="">Todos</option>
                    <?php foreach (['aberta', 'em_curso', 'concluida'] as $estado): ?>
                        <option value="<?= e($estado) ?>" <?= $estadoFiltro === $estado ? 'selected' : '' ?>>
                            <?= e(rotulo($estado)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button class="btn btn--secondary btn--sm" type="submit">Filtrar</button>
            <a class="btn btn--ghost btn--sm" href="/manutencoes.php">Limpar</a>
        </form>

        <div class="table-wrap">
            <table class="table" id="tabela-manutencoes">
                <thead>
                    <tr>
                        <th>Equipamento</th>
                        <th>Tipo</th>
                        <th>Período</th>
                        <th>Estado</th>
                        <th class="num">Custo</th>
                        <th class="actions">Acções</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($manutencoes === []): ?>
                        <tr><td colspan="6"><div class="empty-state"><strong>Sem manutenções</strong><p>Registe a primeira intervenção no formulário ao lado.</p></div></td></tr>
                    <?php else: ?>
                        <?php foreach ($manutencoes as $m): ?>
                            <tr>
                                <td>
                                    <strong><?= e((string) $m['equipamento_designacao']) ?></strong>
                                    <span class="table__sub"><?= e((string) $m['descricao']) ?></span>
                                </td>
                                <td><?= e(rotulo((string) $m['tipo'])) ?></td>
                                <td>
                                    <?= fmt_data((string) $m['data_inicio']) ?>
                                    <span class="table__sub">
                                        <?= $m['data_fim'] !== null ? 'até ' . fmt_data((string) $m['data_fim']) : 'em aberto' ?>
                                    </span>
                                </td>
                                <td>
                                    <?= badge((string) $m['estado']) ?>
                                    <?php if ($m['responsavel'] !== null): ?>
                                        <span class="table__sub"><?= e((string) $m['responsavel']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="num"><?= $m['custo'] !== null ? fmt_kz($m['custo']) : '—' ?></td>
                                <td class="actions">
                                    <?php if ($m['estado'] === 'aberta'): ?>
                                        <form method="post" action="/actions/manutencao_estado.php" style="display:inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                            <input type="hidden" name="estado" value="em_curso">
                                            <button class="btn btn--secondary btn--sm" type="submit">Iniciar</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($m['estado'] !== 'concluida'): ?>
                                        <form method="post" action="/actions/manutencao_concluir.php" class="row"
                                              style="display:inline-flex;gap:4px"
                                              onsubmit="return confirm('Concluir esta manutenção?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                            <input class="input" type="number" step="0.01" min="0" name="custo"
                                                   placeholder="Custo" style="max-width:110px">
                                            <button class="btn btn--primary btn--sm" type="submit">Concluir</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="badge badge--sucesso">Concluída</span>
                                    <?php endif; ?>
                                </td>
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
                <h3>Nova manutenção</h3>
                <p>Associe sempre a um equipamento registado.</p>
            </div>
        </div>
        <div class="card__body">
            <?php if ($equipamentos === []): ?>
                <div class="empty-state">
                    <strong>Sem equipamentos</strong>
                    <p><a href="/equipamentos.php">Registe primeiro um equipamento</a>.</p>
                </div>
            <?php else: ?>
                <form method="post" action="/actions/manutencao_salvar.php" data-once>
                    <?= csrf_field() ?>

                    <div class="stack stack--sm">
                        <div class="field">
                            <label for="equipamento_id">Equipamento *</label>
                            <select id="equipamento_id" name="equipamento_id" required>
                                <?php foreach ($equipamentos as $eq): ?>
                                    <option value="<?= (int) $eq['id'] ?>"
                                        <?= $equipamentoFiltro === (int) $eq['id'] ? 'selected' : '' ?>>
                                        <?= e((string) $eq['designacao']) ?> · <?= e(rotulo((string) $eq['estado'])) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="field">
                            <label for="tipo_manutencao">Tipo *</label>
                            <select id="tipo_manutencao" name="tipo" required>
                                <option value="preventiva">Preventiva</option>
                                <option value="corretiva">Correctiva</option>
                            </select>
                        </div>

                        <div class="field">
                            <label for="data_inicio">Data de início *</label>
                            <input id="data_inicio" name="data_inicio" type="date" required data-default-today>
                        </div>

                        <div class="field">
                            <label for="responsavel">Responsável</label>
                            <input id="responsavel" name="responsavel" type="text" maxlength="120"
                                   placeholder="Técnico responsável">
                        </div>

                        <div class="field">
                            <label for="descricao">Descrição *</label>
                            <textarea id="descricao" name="descricao" maxlength="2000" required
                                      placeholder="Trabalho a executar, materiais, observações…"></textarea>
                        </div>
                    </div>

                    <div class="form-actions mt-16">
                        <button class="btn btn--primary" type="submit">Registar manutenção</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
