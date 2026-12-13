<?php

declare(strict_types=1);

use App\Auth;
use App\Services\ProducaoService;

require __DIR__ . '/../bootstrap.php';

Auth::requireRole(['administrador', 'tecnico']);
csrf_check();

try {
    ProducaoService::registar(
        input('data'),
        input_float('energia_kwh'),
        isset($_POST['indisponivel']),
        input('motivo') !== '' ? input('motivo') : null,
        Auth::id()
    );

    flash('sucesso', 'Produção diária actualizada.');
} catch (Throwable $e) {
    flash('erro', $e->getMessage());
}

redirect('/producao.php?mes=' . urlencode(substr(input('data'), 0, 7)));
