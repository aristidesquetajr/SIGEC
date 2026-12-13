<?php

declare(strict_types=1);

use App\Auth;
use App\Services\ManutencaoService;

require __DIR__ . '/../bootstrap.php';

Auth::requireRole(['administrador', 'tecnico']);
csrf_check();

$id = input_int('id');
$custoBruto = input('custo');
$custo = $custoBruto !== '' ? input_float('custo') : null;

try {
    ManutencaoService::concluir($id, $custo, Auth::id());
    flash('sucesso', 'Manutenção concluída.');
} catch (Throwable $e) {
    flash('erro', $e->getMessage());
}

redirect('/manutencoes.php');
