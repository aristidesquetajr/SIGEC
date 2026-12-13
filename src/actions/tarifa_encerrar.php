<?php

declare(strict_types=1);

use App\Auth;
use App\Services\TarifaService;

require __DIR__ . '/../bootstrap.php';

Auth::requireRole(['administrador', 'gestor']);
csrf_check();

$id = input_int('id');

try {
    TarifaService::encerrar($id, input('vigencia_fim'), Auth::id());
    flash('sucesso', 'Vigência da tarifa encerrada.');
} catch (Throwable $e) {
    flash('erro', $e->getMessage());
}

redirect('/tarifas.php');
