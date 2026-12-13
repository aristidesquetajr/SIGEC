<?php

declare(strict_types=1);

namespace App\Services;

use App\Auth;
use App\Database;
use RuntimeException;
use Throwable;

/**
 * Gestão de tarifas (preço por kWh com vigência).
 */
final class TarifaService
{
    /**
     * Cria uma tarifa e, se indicado, fecha a vigência da tarifa anterior.
     */
    public static function criar(
        string $nome,
        float $preco,
        string $inicio,
        ?string $fim,
        int $utilizadorId
    ): int {
        $nome = trim($nome);

        if ($nome === '' || mb_strlen($nome) > 100) {
            throw new RuntimeException('Indique um nome válido para a tarifa.');
        }

        if ($preco <= 0) {
            throw new RuntimeException('O preço por kWh tem de ser superior a zero.');
        }

        if (!data_valida($inicio)) {
            throw new RuntimeException('Data de início de vigência inválida.');
        }

        if ($fim !== null && $fim !== '') {
            if (!data_valida($fim)) {
                throw new RuntimeException('Data de fim de vigência inválida.');
            }

            if ($fim < $inicio) {
                throw new RuntimeException('O fim da vigência não pode ser anterior ao início.');
            }
        } else {
            $fim = null;
        }

        $sobreposta = Database::fetchOne(
            'SELECT nome FROM tarifas
              WHERE :inicio <= COALESCE(vigencia_fim, \'9999-12-31\')
                AND COALESCE(:fim, \'9999-12-31\') >= vigencia_inicio
              LIMIT 1',
            ['inicio' => $inicio, 'fim' => $fim]
        );

        if ($sobreposta !== null) {
            throw new RuntimeException(
                'O intervalo sobrepõe-se à tarifa «' . $sobreposta['nome'] . '». Ajuste as datas de vigência.'
            );
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();

        try {
            Database::execute(
                'INSERT INTO tarifas (nome, preco_kwh, vigencia_inicio, vigencia_fim, criado_por)
                 VALUES (:nome, :preco, :inicio, :fim, :utilizador)',
                [
                    'nome'       => $nome,
                    'preco'      => $preco,
                    'inicio'     => $inicio,
                    'fim'        => $fim,
                    'utilizador' => $utilizadorId,
                ]
            );

            $id = (int) $pdo->lastInsertId();

            Auth::audit('tarifa_criar', 'tarifas', $id, [
                'nome'       => $nome,
                'preco_kwh'  => $preco,
                'inicio'     => $inicio,
                'fim'        => $fim,
            ]);

            $pdo->commit();

            return $id;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Encerra a vigência de uma tarifa sem fim definido.
     */
    public static function encerrar(int $id, string $fim, int $utilizadorId): void
    {
        $tarifa = Database::fetchOne('SELECT * FROM tarifas WHERE id = :id', ['id' => $id]);

        if ($tarifa === null) {
            throw new RuntimeException('Tarifa não encontrada.');
        }

        if ($tarifa['vigencia_fim'] !== null) {
            throw new RuntimeException('Esta tarifa já tem fim de vigência definido.');
        }

        if (!data_valida($fim)) {
            throw new RuntimeException('Data de fim inválida.');
        }

        if ($fim < (string) $tarifa['vigencia_inicio']) {
            throw new RuntimeException('O fim não pode ser anterior ao início da vigência.');
        }

        Database::execute(
            'UPDATE tarifas SET vigencia_fim = :fim WHERE id = :id',
            ['fim' => $fim, 'id' => $id]
        );

        Auth::audit('tarifa_encerrar', 'tarifas', $id, ['vigencia_fim' => $fim]);
    }
}
