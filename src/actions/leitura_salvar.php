<?php

declare(strict_types=1);

use App\Auth;
use App\Services\LeituraService;

require __DIR__ . '/../bootstrap.php';

Auth::requireRole(['administrador', 'tecnico']);
csrf_check();

try {
    $resultado = LeituraService::registrar(
        input_int('contador_id'),
        input('data'),
        input_float('valor'),
        input('observacao') !== '' ? input('observacao') : null,
        Auth::id()
    );

    flash($resultado['anomala'] ? 'aviso' : 'sucesso', $resultado['mensagem']);
} catch (Throwable $e) {
    flash('erro', $e->getMessage());
}

redirect('/leituras.php');
