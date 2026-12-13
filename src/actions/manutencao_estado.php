<?php

declare(strict_types=1);

use App\Auth;
use App\Services\ManutencaoService;

require __DIR__ . '/../bootstrap.php';

Auth::requireRole(['administrador', 'tecnico']);
csrf_check();

$id = input_int('id');

try {
    ManutencaoService::iniciar($id, Auth::id());
    flash('sucesso', 'Manutenção colocada em curso.');
} catch (Throwable $e) {
    flash('erro', $e->getMessage());
}

redirect('/manutencoes.php');
