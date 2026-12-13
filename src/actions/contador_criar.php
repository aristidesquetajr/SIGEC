<?php

declare(strict_types=1);

use App\Auth;
use App\Services\ContadorService;

require __DIR__ . '/../bootstrap.php';

Auth::requireRole(['administrador', 'tecnico']);
csrf_check();

try {
    $id = ContadorService::criar(
        input_int('unidade_id'),
        input('numero_serie'),
        input_float('leitura_inicial'),
        input('data_instalacao'),
        Auth::id()
    );

    flash('sucesso', 'Contador criado com sucesso (registo #' . $id . ').');
} catch (Throwable $e) {
    flash('erro', $e->getMessage());
}

redirect('/contadores.php');
