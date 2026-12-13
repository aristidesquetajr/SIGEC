<?php

declare(strict_types=1);

use App\Auth;
use App\Database;

require __DIR__ . '/bootstrap.php';

Auth::requireRole(['administrador']);

$pageTitle = 'Unidades consumidoras';
$pageSubtitle = 'Habitações e espaços abastecidos pela instalação solar partilhada.';
$active = 'unidades.php';

$unidades = Database::fetchAll(
    'SELECT u.*,
            (SELECT COUNT(*) FROM contadores c WHERE c.unidade_id = u.id) AS total_contadores,
            (SELECT COUNT(*) FROM contadores c WHERE c.unidade_id = u.id AND c.estado = \'ativo\') AS contadores_ativos,
            (SELECT COUNT(*) FROM utilizadores x WHERE x.unidade_id = u.id) AS total_utilizadores
       FROM unidades u
      ORDER BY u.codigo'
);

$editando = null;

if (isset($_GET['editar'])) {
    $editando = Database::fetchOne(
        'SELECT * FROM unidades WHERE id = :id',
        ['id' => (int) $_GET['editar']]
    );

    if ($editando === null) {
        flash('erro', 'Unidade não encontrada.');
        redirect('/unidades.php');
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Unidades consumidoras</h2>
        <p>Cadastre as habitações e espaços que partilham a instalação. Cada unidade pode ter um contador activo.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--secondary btn--sm" href="/contadores.php">Gerir contadores</a>
    </div>
</div>

<div class="grid grid--form">
    <div class="stack">
        <div class="card">
            <div class="card__head">
                <div>
                    <h3><?= $editando !== null ? 'Editar unidade' : 'Nova unidade' ?></h3>
                    <p><?= $editando !== null ? 'Actualize os dados da unidade seleccionada.' : 'O código é estável e usado em todos os relatórios.' ?></p>
                </div>
            </div>
            <div class="card__body">
                <form method="post" action="/actions/unidade_salvar.php" data-once>
                    <?= csrf_field() ?>
                    <?php if ($editando !== null): ?>
                        <input type="hidden" name="id" value="<?= (int) $editando['id'] ?>">
                    <?php endif; ?>

                    <div class="form-grid">
                        <div class="field">
                            <label for="codigo">Código *</label>
                            <input id="codigo" name="codigo" type="text" maxlength="20" required
                                   placeholder="UC-05"
                                   value="<?= e($editando['codigo'] ?? '') ?>">
                        </div>

                        <div class="field">
                            <label for="designacao">Designação *</label>
                            <input id="designacao" name="designacao" type="text" maxlength="150" required
                                   placeholder="Habitação D — Bloco 2"
                                   value="<?= e($editando['designacao'] ?? '') ?>">
                        </div>

                        <div class="field field--full">
                            <label for="morada">Morada</label>
                            <input id="morada" name="morada" type="text" maxlength="200"
                                   placeholder="Rua, lote, bloco"
                                   value="<?= e($editando['morada'] ?? '') ?>">
                        </div>

                        <div class="field field--full">
                            <label class="checkbox">
                                <input type="checkbox" name="ativo" value="1"
                                    <?= ($editando === null || (int) $editando['ativo'] === 1) ? 'checked' : '' ?>>
                                Unidade activa para leituras e relatórios
                            </label>
                        </div>
                    </div>

                    <div class="form-actions mt-16">
                        <button class="btn btn--primary" type="submit">
                            <?= $editando !== null ? 'Guardar alterações' : 'Criar unidade' ?>
                        </button>
                        <?php if ($editando !== null): ?>
                            <a class="btn btn--ghost" href="/unidades.php">Cancelar</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card__head">
                <div>
                    <h3>Unidades registadas</h3>
                    <p><?= count($unidades) ?> unidade(s) no sistema.</p>
                </div>
                <input class="input" style="max-width:240px" type="search" placeholder="Filtrar unidades…"
                       data-filter-target="#tabela-unidades" aria-label="Filtrar unidades">
            </div>
            <div class="table-wrap">
                <table class="table" id="tabela-unidades">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Designação</th>
                            <th>Contadores</th>
                            <th>Utilizadores</th>
                            <th>Estado</th>
                            <th class="actions">Acções</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($unidades === []): ?>
                            <tr>
                                <td colspan="6">
                                    <div class="empty-state">
                                        <strong>Sem unidades</strong>
                                        <p>Crie a primeira unidade no formulário acima.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($unidades as $unidade): ?>
                                <tr>
                                    <td><strong><?= e((string) $unidade['codigo']) ?></strong></td>
                                    <td>
                                        <?= e((string) $unidade['designacao']) ?>
                                        <span class="table__sub"><?= e((string) $unidade['morada']) ?></span>
                                    </td>
                                    <td>
                                        <?= (int) $unidade['contadores_ativos'] ?> activo(s)
                                        <span class="table__sub"><?= (int) $unidade['total_contadores'] ?> no total</span>
                                    </td>
                                    <td><?= (int) $unidade['total_utilizadores'] ?></td>
                                    <td><?= (int) $unidade['ativo'] === 1 ? badge('ativo') : badge('inativo') ?></td>
                                    <td class="actions">
                                        <a class="btn btn--secondary btn--sm" href="/unidades.php?editar=<?= (int) $unidade['id'] ?>">Editar</a>
                                        <a class="btn btn--ghost btn--sm" href="/contadores.php?unidade=<?= (int) $unidade['id'] ?>">Contadores</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <div class="card__head"><h3>Regras aplicáveis</h3></div>
            <div class="card__body">
                <ul class="list list--divided">
                    <li class="list-item">
                        <span class="list-item__icon list-item__icon--success">1</span>
                        <div class="list-item__body">
                            <strong>Um contador activo por unidade</strong>
                            <p>Para trocar de dispositivo use «Substituir contador», preservando a cadeia de leituras (RN-05).</p>
                        </div>
                    </li>
                    <li class="list-item">
                        <span class="list-item__icon">2</span>
                        <div class="list-item__body">
                            <strong>Código estável</strong>
                            <p>O código (ex.: UC-01) identifica a unidade em relatórios, alertas e demonstrativos.</p>
                        </div>
                    </li>
                    <li class="list-item">
                        <span class="list-item__icon list-item__icon--warning">3</span>
                        <div class="list-item__body">
                            <strong>Inactiva ≠ eliminada</strong>
                            <p>Desactivar mantém o histórico. Uma unidade inactiva deixa de receber novas leituras.</p>
                        </div>
                    </li>
                </ul>
            </div>
        </div>

        <div class="card">
            <div class="card__head"><h3>Perfis com acesso</h3></div>
            <div class="card__body">
                <p class="small muted">
                    Apenas o <strong>administrador da instalação</strong> cria e edita unidades.
                    Técnicos registam leituras e substituições; gestores fecham períodos.
                </p>
                <div class="mt-16">
                    <span class="badge badge--sucesso">Administrador</span>
                    <span class="badge badge--neutro">Técnico</span>
                    <span class="badge badge--neutro">Gestor</span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
