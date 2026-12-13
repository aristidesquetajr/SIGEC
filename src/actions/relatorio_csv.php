<?php

declare(strict_types=1);

use App\Auth;
use App\Database;
use App\Services\RelatorioService;

require __DIR__ . '/../bootstrap.php';

Auth::requireLogin();

$user = Auth::user();
$consumidor = (string) $user['perfil'] === 'consumidor';

$periodoId = input_int('periodo');
$periodo = Database::fetchOne('SELECT * FROM periodos WHERE id = :id', ['id' => $periodoId]);

if ($periodo === null) {
    flash('erro', 'Período não encontrado.');
    redirect('/relatorios.php');
}

$unidadeId = $consumidor ? (int) $user['unidade_id'] : input_int('unidade');

$linhas = $periodo['estado'] === 'fechado'
    ? RelatorioService::demonstrativos($periodoId, $unidadeId > 0 ? $unidadeId : null)
    : RelatorioService::consumoPeriodo($periodo, $unidadeId > 0 ? $unidadeId : null);

$csv = RelatorioService::csv($linhas, (string) $periodo['referencia']);
$nome = 'sigec-' . preg_replace('/[^0-9a-z\-]/i', '-', (string) $periodo['referencia']) . '.csv';

Auth::audit('relatorio_csv', 'periodos', $periodoId, ['linhas' => count($linhas)]);

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $nome . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

echo "\xEF\xBB\xBF" . $csv;
exit;
