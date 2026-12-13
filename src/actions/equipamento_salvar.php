<?php

declare(strict_types=1);

use App\Auth;
use App\Database;

require __DIR__ . '/../bootstrap.php';

Auth::requireRole(['administrador', 'tecnico']);
csrf_check();

$id = input_int('id');
$designacao = input('designacao');
$tipo = input('tipo');
$serie = input('numero_serie');
$estado = input('estado');
$instalado = input('instalado_em');
$notas = input('notas');

try {
    if ($designacao === '' || mb_strlen($designacao) > 150) {
        throw new RuntimeException('Indique uma designação válida (até 150 caracteres).');
    }

    if (!in_array($tipo, ['painel', 'inversor', 'bateria', 'outro'], true)) {
        throw new RuntimeException('Tipo de equipamento inválido.');
    }

    if (!in_array($estado, ['operacional', 'avariado', 'manutencao', 'inativo'], true)) {
        throw new RuntimeException('Estado de equipamento inválido.');
    }

    if ($serie !== '' && mb_strlen($serie) > 80) {
        throw new RuntimeException('O número de série não pode exceder 80 caracteres.');
    }

    if ($instalado !== '' && !data_valida($instalado)) {
        throw new RuntimeException('Data de instalação inválida.');
    }

    if ($serie !== '') {
        $duplicado = Database::scalar(
            'SELECT COUNT(*) FROM equipamentos WHERE numero_serie = :serie AND id <> :id',
            ['serie' => $serie, 'id' => $id]
        );

        if ((int) $duplicado > 0) {
            throw new RuntimeException('Já existe um equipamento com o número de série ' . $serie . '.');
        }
    }

    $dados = [
        'designacao'  => $designacao,
        'tipo'        => $tipo,
        'serie'       => $serie !== '' ? $serie : null,
        'estado'      => $estado,
        'instalado'   => $instalado !== '' ? $instalado : null,
        'notas'       => $notas !== '' ? mb_substr($notas, 0, 2000) : null,
    ];

    if ($id > 0) {
        $existe = Database::scalar('SELECT COUNT(*) FROM equipamentos WHERE id = :id', ['id' => $id]);

        if ((int) $existe === 0) {
            throw new RuntimeException('Equipamento não encontrado.');
        }

        Database::execute(
            'UPDATE equipamentos
                SET designacao = :designacao, tipo = :tipo, numero_serie = :serie,
                    estado = :estado, instalado_em = :instalado, notas = :notas
              WHERE id = :id',
            $dados + ['id' => $id]
        );

        Auth::audit('equipamento_actualizar', 'equipamentos', $id, $dados);
        flash('sucesso', 'Equipamento actualizado.');
    } else {
        Database::execute(
            'INSERT INTO equipamentos (designacao, tipo, numero_serie, estado, instalado_em, notas)
             VALUES (:designacao, :tipo, :serie, :estado, :instalado, :notas)',
            $dados
        );

        $novoId = (int) Database::pdo()->lastInsertId();

        Auth::audit('equipamento_criar', 'equipamentos', $novoId, $dados);
        flash('sucesso', 'Equipamento registado com sucesso.');
    }
} catch (Throwable $e) {
    flash('erro', $e->getMessage());
}

redirect('/equipamentos.php');
