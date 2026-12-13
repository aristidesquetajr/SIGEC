<?php

declare(strict_types=1);

use App\Auth;
use App\Services\PeriodoService;

require __DIR__ . '/../bootstrap.php';

Auth::requireRole(['administrador', 'gestor']);
csrf_check();

$id = input_int('id');

try {
    $resultado = PeriodoService::fechar($id, Auth::id());

    $mensagem = sprintf(
        'Período fechado. %d demonstrativo(s) gerado(s) a %s Kz/kWh.',
        count($resultado['linhas']),
        fmt_numero($resultado['tarifa']['preco_kwh'], 2)
    );

    if ($resultado['sem_leitura'] !== []) {
        $mensagem .= ' Sem leitura válida: ' . implode(', ', $resultado['sem_leitura']) . '.';
    }

    flash('sucesso', $mensagem);
} catch (Throwable $e) {
    flash('erro', $e->getMessage());
}

redirect('/periodos.php?ver=' . $id);
