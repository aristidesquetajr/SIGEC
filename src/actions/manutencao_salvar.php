<?php

declare(strict_types=1);

use App\Auth;
use App\Services\ManutencaoService;

require __DIR__ . '/../bootstrap.php';

Auth::requireRole(['administrador', 'tecnico']);
csrf_check();

try {
    $id = ManutencaoService::criar(
        input_int('equipamento_id'),
        input('tipo'),
        input('data_inicio'),
        input('responsavel'),
        input('descricao'),
        Auth::id()
    );

    flash('sucesso', 'Manutenção registada com sucesso (registo #' . $id . ').');
} catch (Throwable $e) {
    flash('erro', $e->getMessage());
}

redirect('/manutencoes.php');
