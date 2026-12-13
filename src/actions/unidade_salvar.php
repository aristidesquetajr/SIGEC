<?php

declare(strict_types=1);

use App\Auth;
use App\Database;

require __DIR__ . '/../bootstrap.php';

Auth::requireRole(['administrador']);
csrf_check();

$id = input_int('id');
$codigo = mb_strtoupper(input('codigo'));
$designacao = input('designacao');
$morada = input('morada');
$ativo = isset($_POST['ativo']) ? 1 : 0;

try {
    if ($codigo === '') {
        throw new RuntimeException('Indique o código da unidade.');
    }

    if (mb_strlen($codigo) > 20) {
        throw new RuntimeException('O código não pode exceder 20 caracteres.');
    }

    if ($designacao === '') {
        throw new RuntimeException('Indique a designação da unidade.');
    }

    if (mb_strlen($designacao) > 150) {
        throw new RuntimeException('A designação não pode exceder 150 caracteres.');
    }

    if (mb_strlen($morada) > 200) {
        throw new RuntimeException('A morada não pode exceder 200 caracteres.');
    }

    $duplicado = Database::scalar(
        'SELECT COUNT(*) FROM unidades WHERE codigo = :codigo AND id <> :id',
        ['codigo' => $codigo, 'id' => $id]
    );

    if ((int) $duplicado > 0) {
        throw new RuntimeException('Já existe uma unidade com o código ' . $codigo . '.');
    }

    if ($id > 0) {
        $existe = Database::scalar('SELECT COUNT(*) FROM unidades WHERE id = :id', ['id' => $id]);

        if ((int) $existe === 0) {
            throw new RuntimeException('Unidade não encontrada.');
        }

        Database::execute(
            'UPDATE unidades
                SET codigo = :codigo, designacao = :designacao, morada = :morada, ativo = :ativo
              WHERE id = :id',
            [
                'codigo'     => $codigo,
                'designacao' => $designacao,
                'morada'     => $morada,
                'ativo'      => $ativo,
                'id'         => $id,
            ]
        );

        Auth::audit('unidade_actualizar', 'unidades', $id, [
            'codigo'     => $codigo,
            'designacao' => $designacao,
            'ativo'      => $ativo,
        ]);

        flash('sucesso', 'Unidade actualizada com sucesso.');
    } else {
        Database::execute(
            'INSERT INTO unidades (codigo, designacao, morada, ativo)
             VALUES (:codigo, :designacao, :morada, :ativo)',
            [
                'codigo'     => $codigo,
                'designacao' => $designacao,
                'morada'     => $morada,
                'ativo'      => $ativo,
            ]
        );

        $novoId = (int) Database::pdo()->lastInsertId();

        Auth::audit('unidade_criar', 'unidades', $novoId, [
            'codigo'     => $codigo,
            'designacao' => $designacao,
        ]);

        flash('sucesso', 'Unidade ' . $codigo . ' criada com sucesso.');
    }
} catch (Throwable $e) {
    flash('erro', $e->getMessage());
}

redirect('/unidades.php');
