<?php

declare(strict_types=1);

use App\Auth;
use App\Services\ContadorService;

require __DIR__ . '/../bootstrap.php';

Auth::requireRole(['administrador', 'tecnico']);
csrf_check();

try {
    $resultado = ContadorService::substituir(
        input_int('contador_antigo'),
        input('nova_serie'),
        input_float('nova_inicial'),
        input('data_substituicao'),
        input_float('leitura_final'),
        Auth::id()
    );

    flash('sucesso', $resultado['mensagem']);
} catch (Throwable $e) {
    flash('erro', $e->getMessage());
}

redirect('/contadores.php');
