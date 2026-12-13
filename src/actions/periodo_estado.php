<?php

declare(strict_types=1);

use App\Auth;
use App\Services\PeriodoService;

require __DIR__ . '/../bootstrap.php';

Auth::requireRole(['administrador', 'gestor']);
csrf_check();

$id = input_int('id');

try {
    PeriodoService::alterarEstado($id, input('estado'), Auth::id());
    flash('sucesso', 'Estado do período actualizado.');
} catch (Throwable $e) {
    flash('erro', $e->getMessage());
}

redirect('/periodos.php?ver=' . $id);
