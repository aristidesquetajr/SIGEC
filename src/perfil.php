<?php

declare(strict_types=1);

use App\Auth;
use App\Database;

require __DIR__ . '/bootstrap.php';

Auth::requireLogin();

$user = Auth::user();
$perfil = (string) $user['perfil'];

$pageTitle = 'O meu perfil';
$pageSubtitle = 'Dados da conta, permissões e alteração de palavra-passe.';
$active = 'perfil.php';

$ultimasAcoes = Database::fetchAll(
    'SELECT * FROM auditoria WHERE utilizador_id = :id ORDER BY criado_em DESC LIMIT 12',
    ['id' => (int) $user['id']]
);

$permissoes = [
    'administrador' => [
        'Gerir unidades e contadores',
        'Registar e corrigir leituras',
        'Configurar limites e tarifas',
        'Fechar períodos e consultar auditoria',
    ],
    'tecnico' => [
        'Registar leituras',
        'Substituir contadores',
        'Registar produções e manutenções',
        'Resolver alertas técnicos',
    ],
    'gestor' => [
        'Criar e fechar períodos',
        'Gerir tarifas',
        'Consultar relatórios e exportar CSV',
    ],
    'consumidor' => [
        'Consultar o consumo da sua unidade',
        'Ver demonstrativos e alertas',
    ],
];

require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>O meu perfil</h2>
        <p>Dados usados na identificação das acções e na auditoria do sistema.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--secondary btn--sm" href="/dashboard.php">Voltar ao dashboard</a>
        <?php if ($perfil === 'administrador'): ?>
            <a class="btn btn--ghost btn--sm" href="/auditoria.php">Auditoria</a>
        <?php endif; ?>
    </div>
</div>

<div class="grid grid--form">
    <div class="stack">
        <div class="card">
            <div class="card__head">
                <div>
                    <h3>Identificação</h3>
                    <p><?= e(rotulo($perfil)) ?></p>
                </div>
                <span class="avatar"><?= e(mb_strtoupper(mb_substr((string) $user['nome'], 0, 1))) ?></span>
            </div>
            <div class="card__body">
                <dl class="dl">
                    <dt>Nome</dt><dd><?= e((string) $user['nome']) ?></dd>
                    <dt>E-mail</dt><dd><?= e((string) $user['email']) ?></dd>
                    <dt>Perfil</dt><dd><?= e(rotulo($perfil)) ?></dd>
                    <dt>Unidade</dt>
                    <dd>
                        <?= $user['unidade_codigo'] !== null
                            ? e((string) $user['unidade_codigo']) . ' — ' . e((string) $user['unidade_designacao'])
                            : 'Toda a instalação' ?>
                    </dd>
                    <dt>Último acesso</dt><dd><?= fmt_data_hora($user['ultimo_acesso'] !== null ? (string) $user['ultimo_acesso'] : null) ?></dd>
                    <dt>Conta criada</dt><dd><?= fmt_data((string) $user['criado_em']) ?></dd>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card__head">
                <div>
                    <h3>Alterar palavra-passe</h3>
                    <p>A alteração é registada na auditoria.</p>
                </div>
            </div>
            <div class="card__body">
                <form method="post" action="/actions/perfil_senha.php" data-once>
                    <?= csrf_field() ?>

                    <div class="form-grid">
                        <div class="field field--full">
                            <label for="actual">Palavra-passe actual *</label>
                            <input id="actual" name="actual" type="password" autocomplete="current-password" required>
                        </div>

                        <div class="field">
                            <label for="nova">Nova palavra-passe *</label>
                            <input id="nova" name="nova" type="password" autocomplete="new-password" minlength="8" required>
                            <span class="help">Mínimo de 8 caracteres.</span>
                        </div>

                        <div class="field">
                            <label for="confirmacao">Confirmar *</label>
                            <input id="confirmacao" name="confirmacao" type="password" autocomplete="new-password" minlength="8" required>
                        </div>
                    </div>

                    <div class="form-actions mt-16">
                        <button class="btn btn--primary" type="submit">Alterar palavra-passe</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <div class="card__head"><h3>Permissões do perfil</h3></div>
            <div class="card__body">
                <ul class="list list--divided">
                    <?php foreach ($permissoes[$perfil] ?? [] as $permissao): ?>
                        <li class="list-item">
                            <span class="list-item__icon list-item__icon--success">✓</span>
                            <div class="list-item__body"><strong><?= e($permissao) ?></strong></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <div class="card">
            <div class="card__head"><h3>As minhas últimas acções</h3></div>
            <div class="card__body">
                <?php if ($ultimasAcoes === []): ?>
                    <div class="empty-state">
                        <strong>Sem acções registadas</strong>
                        <p>As operações aparecem aqui após o primeiro uso.</p>
                    </div>
                <?php else: ?>
                    <ul class="list list--divided">
                        <?php foreach ($ultimasAcoes as $acao): ?>
                            <li>
                                <div class="row row--between">
                                    <div>
                                        <strong class="small"><?= e(str_replace('_', ' ', (string) $acao['acao'])) ?></strong>
                                        <p class="small muted"><?= e((string) $acao['entidade']) ?><?= $acao['entidade_id'] !== null ? ' #' . (int) $acao['entidade_id'] : '' ?></p>
                                    </div>
                                    <span class="list-item__meta"><?= fmt_data_hora((string) $acao['criado_em']) ?></span>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
