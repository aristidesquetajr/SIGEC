<?php

declare(strict_types=1);

use App\Auth;
use App\Database;

require __DIR__ . '/../bootstrap.php';

Auth::requireRole(['administrador', 'tecnico']);
csrf_check();

$id = input_int('id');

try {
    $alteradas = Database::execute(
        'UPDATE alertas
            SET resolvido = 1, resolvido_em = NOW(), resolvido_por = :utilizador
          WHERE id = :id AND resolvido = 0',
        ['utilizador' => Auth::id(), 'id' => $id]
    );

    if ($alteradas === 0) {
        throw new RuntimeException('Alerta não encontrado ou já resolvido.');
    }

    Auth::audit('alerta_resolver', 'alertas', $id);
    flash('sucesso', 'Alerta marcado como resolvido.');
} catch (Throwable $e) {
    flash('erro', $e->getMessage());
}

redirect('/alertas.php');
