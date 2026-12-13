<?php

declare(strict_types=1);

use App\Auth;
use App\Services\PeriodoService;

require __DIR__ . '/../bootstrap.php';

Auth::requireRole(['administrador', 'gestor']);
csrf_check();

try {
    $id = PeriodoService::criar(
        input('referencia'),
        input('data_inicio'),
        input('data_fim'),
        Auth::id()
    );

    flash('sucesso', 'Período criado com sucesso (registo #' . $id . ').');
} catch (Throwable $e) {
    flash('erro', $e->getMessage());
}

redirect('/periodos.php');
