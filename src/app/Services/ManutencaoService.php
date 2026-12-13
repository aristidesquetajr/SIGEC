<?php

declare(strict_types=1);

namespace App\Services;

use App\Auth;
use App\Database;
use RuntimeException;
use Throwable;

/**
 * Registo e ciclo de vida das manutenções.
 */
final class ManutencaoService
{
    public static function criar(
        int $equipamentoId,
        string $tipo,
        string $dataInicio,
        ?string $responsavel,
        string $descricao,
        int $utilizadorId
    ): int {
        $equipamento = Database::fetchOne('SELECT * FROM equipamentos WHERE id = :id', ['id' => $equipamentoId]);

        if ($equipamento === null) {
            throw new RuntimeException('Equipamento não encontrado.');
        }

        if (!in_array($tipo, ['preventiva', 'corretiva'], true)) {
            throw new RuntimeException('Tipo de manutenção inválido.');
        }

        if (!data_valida($dataInicio)) {
            throw new RuntimeException('Data de início inválida.');
        }

        $descricao = trim($descricao);

        if ($descricao === '') {
            throw new RuntimeException('Descreva a intervenção a realizar.');
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();

        try {
            Database::execute(
                'INSERT INTO manutencoes
                    (equipamento_id, tipo, data_inicio, descricao, estado, responsavel, registado_por)
                 VALUES
                    (:equipamento, :tipo, :inicio, :descricao, \'aberta\', :responsavel, :utilizador)',
                [
                    'equipamento' => $equipamentoId,
                    'tipo'        => $tipo,
                    'inicio'      => $dataInicio,
                    'descricao'   => mb_substr($descricao, 0, 2000),
                    'responsavel' => $responsavel !== null && trim($responsavel) !== ''
                        ? mb_substr(trim($responsavel), 0, 120)
                        : null,
                    'utilizador'  => $utilizadorId,
                ]
            );

            $id = (int) $pdo->lastInsertId();

            Auth::audit('manutencao_criar', 'manutencoes', $id, [
                'equipamento_id' => $equipamentoId,
                'tipo'           => $tipo,
                'data_inicio'    => $dataInicio,
            ]);

            $pdo->commit();

            return $id;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function iniciar(int $id, int $utilizadorId): void
    {
        $manutencao = Database::fetchOne('SELECT * FROM manutencoes WHERE id = :id', ['id' => $id]);

        if ($manutencao === null) {
            throw new RuntimeException('Manutenção não encontrada.');
        }

        if ($manutencao['estado'] !== 'aberta') {
            throw new RuntimeException('Só é possível iniciar manutenções no estado «Aberta».');
        }

        Database::execute(
            "UPDATE manutencoes SET estado = 'em_curso' WHERE id = :id",
            ['id' => $id]
        );

        Database::execute(
            "UPDATE equipamentos SET estado = 'manutencao' WHERE id = :equipamento AND estado <> 'inativo'",
            ['equipamento' => (int) $manutencao['equipamento_id']]
        );

        Auth::audit('manutencao_iniciar', 'manutencoes', $id);
    }

    public static function concluir(int $id, ?float $custo, int $utilizadorId): void
    {
        $manutencao = Database::fetchOne('SELECT * FROM manutencoes WHERE id = :id', ['id' => $id]);

        if ($manutencao === null) {
            throw new RuntimeException('Manutenção não encontrada.');
        }

        if ($manutencao['estado'] === 'concluida') {
            throw new RuntimeException('Esta manutenção já está concluída.');
        }

        if ($custo !== null && $custo < 0) {
            throw new RuntimeException('O custo não pode ser negativo.');
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();

        try {
            Database::execute(
                "UPDATE manutencoes
                    SET estado = 'concluida', data_fim = CURDATE(), custo = :custo
                  WHERE id = :id",
                ['custo' => $custo, 'id' => $id]
            );

            $outras = (int) Database::scalar(
                "SELECT COUNT(*) FROM manutencoes
                  WHERE equipamento_id = :equipamento AND id <> :id AND estado <> 'concluida'",
                ['equipamento' => (int) $manutencao['equipamento_id'], 'id' => $id]
            );

            if ($outras === 0) {
                Database::execute(
                    "UPDATE equipamentos SET estado = 'operacional'
                      WHERE id = :equipamento AND estado IN ('avariado', 'manutencao')",
                    ['equipamento' => (int) $manutencao['equipamento_id']]
                );
            }

            Auth::audit('manutencao_concluir', 'manutencoes', $id, [
                'custo' => $custo,
            ]);

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
