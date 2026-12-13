<?php

declare(strict_types=1);

/**
 * SIGEC — bootstrap comum.
 * Regista o autoloader, carrega a configuração, inicia a sessão
 * e configura o tratamento de erros/headers de segurança.
 */

define('BASE_PATH', __DIR__);

mb_internal_encoding('UTF-8');
date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Africa/Luanda');
error_reporting(E_ALL);

// ------------------------------------------------------------
// Autoloader simples para o namespace App\ (PSR-4 básico)
// ------------------------------------------------------------
spl_autoload_register(static function (string $classe): void {
    $prefixo = 'App\\';

    if (!str_starts_with($classe, $prefixo)) {
        return;
    }

    $relativo = str_replace('\\', '/', substr($classe, strlen($prefixo)));
    $ficheiro = BASE_PATH . '/app/' . $relativo . '.php';

    if (is_file($ficheiro)) {
        require $ficheiro;
    }
});

require BASE_PATH . '/app/Helpers.php';

// ------------------------------------------------------------
// Base de dados
// ------------------------------------------------------------
$configBd = require BASE_PATH . '/config/database.php';
App\Database::init($configBd);

// ------------------------------------------------------------
// Sessão (cookie HttpOnly + SameSite=Lax)
// ------------------------------------------------------------
if (session_status() !== PHP_SESSION_ACTIVE) {
    $seguro = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $seguro,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('SIGECSESSID');
    session_start();
}

// ------------------------------------------------------------
// Headers de segurança
// ------------------------------------------------------------
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

// ------------------------------------------------------------
// Tratamento global de excepções com página legível
// ------------------------------------------------------------
set_exception_handler(static function (Throwable $e): void {
    error_log(sprintf(
        'SIGEC [%s] %s em %s:%d',
        get_class($e),
        $e->getMessage(),
        $e->getFile(),
        $e->getLine()
    ));

    if (!headers_sent()) {
        http_response_code(500);
    }

    $debug = getenv('APP_DEBUG') !== '0';
    $detalhe = $debug
        ? '<pre class="detalhe">' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>'
        : '';

    echo '<!doctype html><html lang="pt"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>Erro — SIGEC</title>'
        . '<style>body{font-family:system-ui,sans-serif;background:#f1f5f9;color:#0f172a;'
        . 'display:grid;place-items:center;min-height:100vh;margin:0}'
        . '.caixa{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:32px;'
        . 'max-width:640px;width:calc(100% - 32px);box-shadow:0 20px 50px rgba(15,23,42,.08)}'
        . 'h1{margin:0 0 8px;font-size:1.4rem}p{color:#475569;line-height:1.6}'
        . 'a{display:inline-block;margin-top:12px;background:#0f766e;color:#fff;padding:10px 16px;'
        . 'border-radius:10px;text-decoration:none;font-weight:600}'
        . '.detalhe{background:#0f172a;color:#e2e8f0;padding:16px;border-radius:10px;'
        . 'overflow:auto;font-size:.82rem;white-space:pre-wrap}</style></head><body><div class="caixa">'
        . '<h1>Ocorreu um erro inesperado</h1>'
        . '<p>A operação não foi concluída. Verifique os logs do contentor com '
        . '<code>docker compose logs -f app</code>.</p>'
        . $detalhe
        . '<a href="/dashboard.php">Voltar ao início</a>'
        . '</div></body></html>';

    exit;
});
