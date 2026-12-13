<?php

declare(strict_types=1);

use App\Auth;
use App\Services\TarifaService;

require __DIR__ . '/../bootstrap.php';

Auth::requireRole(['administrador', 'gestor']);
csrf_check();

try {
    $id = TarifaService::criar(
        input('nome'),
        input_float('preco_kwh'),
        input('vigencia_inicio'),
        input('vigencia_fim') !== '' ? input('vigencia_fim') : null,
        Auth::id()
    );

    flash('sucesso', 'Tarifa criada com sucesso (registo #' . $id . ').');
} catch (Throwable $e) {
    flash('erro', $e->getMessage());
}

redirect('/tarifas.php');
