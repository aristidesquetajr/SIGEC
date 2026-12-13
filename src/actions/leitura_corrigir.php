<?php

declare(strict_types=1);

use App\Auth;
use App\Services\LeituraService;

require __DIR__ . '/../bootstrap.php';

Auth::requireRole(['administrador', 'tecnico']);
csrf_check();

$id = input_int('id');

try {
    $resultado = LeituraService::corrigir(
        $id,
        input_float('novo_valor'),
        input('motivo'),
        Auth::id()
    );

    flash('sucesso', $resultado['mensagem']);
} catch (Throwable $e) {
    flash('erro', $e->getMessage());
    redirect('/leituras.php?corrigir=' . $id);
}

redirect('/leituras.php');
