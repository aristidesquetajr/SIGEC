<?php

declare(strict_types=1);

use App\Auth;
use App\Database;

$user = $user ?? Auth::user();

if ($user === null) {
    return;
}

$active = $active ?? basename($_SERVER['PHP_SELF'] ?? '');
$pageTitle = $pageTitle ?? 'Dashboard';
$pageSubtitle = $pageSubtitle ?? '';
$perfil = (string) $user['perfil'];
$flashes = flashes();

$itens = [
    ['dashboard.php',  'Dashboard',   '▦', []],
    ['leituras.php',   'Leituras',    '⚡', ['administrador', 'tecnico']],
    ['contadores.php', 'Contadores',  '◎', ['administrador', 'tecnico']],
    ['unidades.php',   'Unidades',    '⌂', ['administrador']],
    ['periodos.php',   'Períodos',    '▤', ['administrador', 'gestor']],
    ['tarifas.php',    'Tarifas',     '₭', ['administrador', 'gestor']],
    ['alertas.php',    'Alertas',     '!', []],
    ['equipamentos.php', 'Equipamentos', '⚙', ['administrador', 'tecnico']],
    ['manutencoes.php',  'Manutenção',   '✚', ['administrador', 'tecnico']],
    ['producao.php',     'Produção',     '☀', ['administrador', 'tecnico']],
    ['relatorios.php',   'Relatórios',   '↗', []],
    ['auditoria.php',    'Auditoria',    '≡', ['administrador']],
    ['perfil.php',       'Perfil',       '◍', []],
];

$navVisivel = [];

foreach ($itens as [$ficheiro, $nome, $icone, $perfis]) {
    if ($perfis === [] || in_array($perfil, $perfis, true)) {
        $navVisivel[] = [$ficheiro, $nome, $icone];
    }
}

$sqlAlertas = 'SELECT COUNT(*) FROM alertas WHERE resolvido = 0';

if ($perfil === 'consumidor' && !empty($user['unidade_id'])) {
    $sqlAlertas .= ' AND unidade_id = ' . (int) $user['unidade_id'];
}

$totalAlertas = (int) Database::scalar($sqlAlertas);
?>
<!doctype html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f172a">
    <title><?= e($pageTitle) ?> — SIGEC</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="/dashboard.php">
            <span class="brand__mark">S</span>
            <span class="brand__text">
                <strong>SIGEC</strong>
                <small>Energia comunitária</small>
            </span>
        </a>

        <nav class="nav" aria-label="Navegação principal">
            <p class="nav__label">Gestão</p>
            <?php foreach ($navVisivel as [$ficheiro, $nome, $icone]): ?>
                <a class="nav__link <?= $active === $ficheiro ? 'is-active' : '' ?>" href="/<?= e($ficheiro) ?>">
                    <span class="nav__icon" aria-hidden="true"><?= e($icone) ?></span>
                    <span><?= e($nome) ?></span>
                    <?php if ($ficheiro === 'alertas.php' && $totalAlertas > 0): ?>
                        <span class="nav__count"><?= $totalAlertas ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar__foot">
            <div class="sidebar__user">
                <span class="avatar avatar--sm"><?= e(mb_strtoupper(mb_substr((string) $user['nome'], 0, 1))) ?></span>
                <div>
                    <strong><?= e($user['nome']) ?></strong>
                    <small><?= e(rotulo($perfil)) ?></small>
                </div>
            </div>
            <p class="sidebar__note">Dados fictícios · Projecto académico</p>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <button class="menu-toggle" type="button" data-menu-toggle aria-label="Abrir menu" aria-controls="sidebar">
                <span></span><span></span><span></span>
            </button>

            <div class="topbar__title">
                <h1><?= e($pageTitle) ?></h1>
                <?php if ($pageSubtitle !== ''): ?>
                    <p><?= e($pageSubtitle) ?></p>
                <?php endif; ?>
            </div>

            <div class="topbar__actions">
                <?php if ($perfil === 'consumidor'): ?>
                    <span class="chip"><?= e($user['unidade_codigo'] ?? 'Sem unidade') ?></span>
                <?php endif; ?>
                <a class="icon-btn" href="/alertas.php" title="Alertas">
                    <span aria-hidden="true">!</span>
                    <?php if ($totalAlertas > 0): ?><i class="icon-btn__dot"></i><?php endif; ?>
                </a>
                <form method="post" action="/logout.php" class="logout-form">
                    <?= csrf_field() ?>
                    <button class="btn btn--ghost btn--sm" type="submit">Sair</button>
                </form>
            </div>
        </header>

        <main class="content">
            <?php foreach ($flashes as $flash): ?>
                <div class="alert alert--<?= e($flash['tipo']) ?>" data-flash>
                    <span><?= e($flash['mensagem']) ?></span>
                    <button type="button" class="alert__close" data-dismiss aria-label="Fechar">×</button>
                </div>
            <?php endforeach; ?>
