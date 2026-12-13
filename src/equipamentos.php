<?php

declare(strict_types=1);

use App\Auth;
use App\Database;

require __DIR__ . '/bootstrap.php';

Auth::requireRole(['administrador', 'tecnico']);

$pageTitle = 'Equipamentos';
$pageSubtitle = 'Painéis, inversores, baterias e restante equipamento da instalação.';
$active = 'equipamentos.php';

$equipamentos = Database::fetchAll(
    "SELECT e.*,
            (SELECT COUNT(*) FROM manutencoes m WHERE m.equipamento_id = e.id AND m.estado <> 'concluida') AS manutencoes_abertas,
            (SELECT MAX(m.data_inicio) FROM manutencoes m WHERE m.equipamento_id = e.id AND m.estado = 'concluida') AS ultima_manutencao
       FROM equipamentos e
      ORDER BY e.estado = 'avariado' DESC, e.tipo, e.designacao"
);

$editando = null;

if (isset($_GET['editar'])) {
    $editando = Database::fetchOne('SELECT * FROM equipamentos WHERE id = :id', ['id' => (int) $_GET['editar']]);

    if ($editando === null) {
        flash('erro', 'Equipamento não encontrado.');
        redirect('/equipamentos.php');
    }
}

$contagem = Database::fetchOne(
    "SELECT
        SUM(estado = 'operacional') AS operacionais,
        SUM(estado = 'avariado') AS avariados,
        SUM(estado = 'manutencao') AS manutencao,
        COUNT(*) AS total
      FROM equipamentos"
) ?? [];

require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Equipamentos</h2>
        <p>Registo do parque técnico. O estado «avariado» deve estar associado a uma manutenção correctiva.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--secondary btn--sm" href="/manutencoes.php">Manutenções</a>
        <a class="btn btn--ghost btn--sm" href="/producao.php">Produção</a>
    </div>
</div>

<div class="grid grid--4">
    <div class="kpi">
        <p class="kpi__label">Total</p>
        <p class="kpi__value"><?= (int) ($contagem['total'] ?? 0) ?></p>
        <p class="kpi__meta">Equipamentos registados.</p>
    </div>
    <div class="kpi">
        <p class="kpi__label">Operacionais</p>
        <p class="kpi__value"><?= (int) ($contagem['operacionais'] ?? 0) ?></p>
        <p class="kpi__meta">Disponíveis para produção.</p>
    </div>
    <div class="kpi">
        <p class="kpi__label">Avariados</p>
        <p class="kpi__value"><?= (int) ($contagem['avariados'] ?? 0) ?></p>
        <p class="kpi__meta">Requerem intervenção correctiva.</p>
    </div>
    <div class="kpi">
        <p class="kpi__label">Em manutenção</p>
        <p class="kpi__value"><?= (int) ($contagem['manutencao'] ?? 0) ?></p>
        <p class="kpi__meta">Intervenção em curso.</p>
    </div>
</div>

<div class="grid grid--form mt-24">
    <div class="card">
        <div class="card__head">
            <div>
                <h3>Parque técnico</h3>
                <p><?= count($equipamentos) ?> equipamento(s).</p>
            </div>
            <input class="input" style="max-width:220px" type="search" placeholder="Filtrar…"
                   data-filter-target="#tabela-equipamentos" aria-label="Filtrar equipamentos">
        </div>
        <div class="table-wrap">
            <table class="table" id="tabela-equipamentos">
                <thead>
                    <tr>
                        <th>Designação</th>
                        <th>Tipo</th>
                        <th>Série</th>
                        <th>Instalação</th>
                        <th>Estado</th>
                        <th class="actions">Acções</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($equipamentos === []): ?>
                        <tr><td colspan="6"><div class="empty-state"><strong>Sem equipamentos</strong><p>Registe o primeiro equipamento no formulário ao lado.</p></div></td></tr>
                    <?php else: ?>
                        <?php foreach ($equipamentos as $eq): ?>
                            <tr>
                                <td>
                                    <strong><?= e((string) $eq['designacao']) ?></strong>
                                    <?php if ($eq['notas'] !== null): ?>
                                        <span class="table__sub"><?= e(mb_strimwidth((string) $eq['notas'], 0, 70, '…')) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e(rotulo((string) $eq['tipo'])) ?></td>
                                <td><span class="mono"><?= e((string) ($eq['numero_serie'] ?? '—')) ?></span></td>
                                <td><?= fmt_data($eq['instalado_em'] !== null ? (string) $eq['instalado_em'] : null) ?></td>
                                <td>
                                    <?= badge((string) $eq['estado']) ?>
                                    <?php if ((int) $eq['manutencoes_abertas'] > 0): ?>
                                        <span class="table__sub text-warning"><?= (int) $eq['manutencoes_abertas'] ?> manutenção(ões)</span>
                                    <?php endif; ?>
                                </td>
                                <td class="actions">
                                    <a class="btn btn--secondary btn--sm" href="/equipamentos.php?editar=<?= (int) $eq['id'] ?>">Editar</a>
                                    <a class="btn btn--ghost btn--sm" href="/manutencoes.php?equipamento=<?= (int) $eq['id'] ?>">Manutenções</a>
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
                <h3><?= $editando !== null ? 'Editar equipamento' : 'Novo equipamento' ?></h3>
                <p><?= $editando !== null ? 'Actualize os dados e o estado operacional.' : 'Registe um novo componente da instalação.' ?></p>
            </div>
        </div>
        <div class="card__body">
            <form method="post" action="/actions/equipamento_salvar.php" data-once>
                <?= csrf_field() ?>
                <?php if ($editando !== null): ?>
                    <input type="hidden" name="id" value="<?= (int) $editando['id'] ?>">
                <?php endif; ?>

                <div class="stack stack--sm">
                    <div class="field">
                        <label for="designacao">Designação *</label>
                        <input id="designacao" name="designacao" type="text" maxlength="150" required
                               placeholder="Inversor híbrido 5 kW"
                               value="<?= e($editando['designacao'] ?? '') ?>">
                    </div>

                    <div class="field">
                        <label for="tipo">Tipo *</label>
                        <select id="tipo" name="tipo" required>
                            <?php foreach (['painel', 'inversor', 'bateria', 'outro'] as $tipo): ?>
                                <option value="<?= e($tipo) ?>" <?= ($editando['tipo'] ?? '') === $tipo ? 'selected' : '' ?>>
                                    <?= e(rotulo($tipo)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="numero_serie">Número de série</label>
                        <input id="numero_serie" name="numero_serie" type="text" maxlength="80"
                               placeholder="INV-002"
                               value="<?= e($editando['numero_serie'] ?? '') ?>">
                    </div>

                    <div class="field">
                        <label for="estado_eq">Estado *</label>
                        <select id="estado_eq" name="estado" required>
                            <?php foreach (['operacional', 'manutencao', 'avariado', 'inativo'] as $estado): ?>
                                <option value="<?= e($estado) ?>" <?= ($editando['estado'] ?? 'operacional') === $estado ? 'selected' : '' ?>>
                                    <?= e(rotulo($estado)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="instalado_em">Data de instalação</label>
                        <input id="instalado_em" name="instalado_em" type="date"
                               value="<?= e($editando['instalado_em'] ?? '') ?>">
                    </div>

                    <div class="field">
                        <label for="notas">Notas</label>
                        <textarea id="notas" name="notas" maxlength="2000"
                                  placeholder="Características, localização, observações…"><?= e($editando['notas'] ?? '') ?></textarea>
                    </div>
                </div>

                <div class="form-actions mt-16">
                    <button class="btn btn--primary" type="submit">
                        <?= $editando !== null ? 'Guardar alterações' : 'Registar equipamento' ?>
                    </button>
                    <?php if ($editando !== null): ?>
                        <a class="btn btn--ghost" href="/equipamentos.php">Cancelar</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
