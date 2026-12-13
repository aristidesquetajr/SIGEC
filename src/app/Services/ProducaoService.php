<?php

declare(strict_types=1);

namespace App\Services;

use App\Auth;
use App\Database;
use RuntimeException;
use Throwable;

/**
 * Produção diária simulada da instalação solar.
 */
final class ProducaoService
{
    /**
     * Regista ou actualiza a produção de um dia.
     */
    public static function registar(
        string $data,
        float $energia,
        bool $indisponivel,
        ?string $motivo,
        int $utilizadorId
    ): int {
        if (!data_valida($data)) {
            throw new RuntimeException('Data de produção inválida.');
        }

        if ($data > date('Y-m-d')) {
            throw new RuntimeException('Não é possível registar produção futura.');
        }

        if ($energia < 0) {
            throw new RuntimeException('A energia produzida não pode ser negativa.');
        }

        if ($indisponivel && ($motivo === null || trim($motivo) === '')) {
            throw new RuntimeException('Indique o motivo da indisponibilidade.');
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();

        try {
            $existente = Database::fetchOne('SELECT * FROM producoes WHERE data = :data', ['data' => $data]);

            if ($existente !== null) {
                Database::execute(
                    'UPDATE producoes
                        SET energia_kwh = :energia, indisponivel = :indisponivel,
                            motivo = :motivo, registado_por = :utilizador
                      WHERE id = :id',
                    [
                        'energia'      => $indisponivel ? 0 : $energia,
                        'indisponivel' => $indisponivel ? 1 : 0,
                        'motivo'       => $motivo !== null && trim($motivo) !== '' ? mb_substr(trim($motivo), 0, 255) : null,
                        'utilizador'   => $utilizadorId,
                        'id'           => (int) $existente['id'],
                    ]
                );

                $id = (int) $existente['id'];
                $acao = 'producao_actualizar';
            } else {
                Database::execute(
                    'INSERT INTO producoes (data, energia_kwh, indisponivel, motivo, registado_por)
                     VALUES (:data, :energia, :indisponivel, :motivo, :utilizador)',
                    [
                        'data'         => $data,
                        'energia'      => $indisponivel ? 0 : $energia,
                        'indisponivel' => $indisponivel ? 1 : 0,
                        'motivo'       => $motivo !== null && trim($motivo) !== '' ? mb_substr(trim($motivo), 0, 255) : null,
                        'utilizador'   => $utilizadorId,
                    ]
                );

                $id = (int) $pdo->lastInsertId();
                $acao = 'producao_registar';
            }

            if ($indisponivel) {
                self::abrirAlerta($data, (string) $motivo);
            } else {
                Database::execute(
                    "UPDATE alertas
                        SET resolvido = 1, resolvido_em = NOW(), resolvido_por = :utilizador
                      WHERE tipo = 'falha_producao' AND resolvido = 0
                        AND mensagem LIKE :data",
                    [
                        'utilizador' => $utilizadorId,
                        'data'       => '%' . date('d/m/Y', strtotime($data)) . '%',
                    ]
                );
            }

            Auth::audit($acao, 'producoes', $id, [
                'data'         => $data,
                'energia_kwh'  => $indisponivel ? 0 : $energia,
                'indisponivel' => $indisponivel,
            ]);

            $pdo->commit();

            return $id;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    private static function abrirAlerta(string $data, string $motivo): void
    {
        $etiqueta = date('d/m/Y', strtotime($data));
        $mensagem = mb_substr('Produção indisponível em ' . $etiqueta . ': ' . $motivo, 0, 255);

        $existente = Database::fetchOne(
            "SELECT id FROM alertas
              WHERE tipo = 'falha_producao' AND resolvido = 0 AND mensagem LIKE :data
              ORDER BY id DESC LIMIT 1",
            ['data' => '%' . $etiqueta . '%']
        );

        if ($existente !== null) {
            Database::execute(
                'UPDATE alertas SET mensagem = :mensagem WHERE id = :id',
                ['mensagem' => $mensagem, 'id' => (int) $existente['id']]
            );

            return;
        }

        Database::execute(
            "INSERT INTO alertas (tipo, severidade, mensagem)
             VALUES ('falha_producao', 'media', :mensagem)",
            ['mensagem' => $mensagem]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function doMes(string $inicio, string $fim): array
    {
        return Database::fetchAll(
            'SELECT * FROM producoes
              WHERE data BETWEEN :inicio AND :fim
              ORDER BY data',
            ['inicio' => $inicio, 'fim' => $fim]
        );
    }

    /**
     * @return array{total: float, dias: int, media: float, indisponiveis: int, maximo: float}
     */
    public static function resumo(string $inicio, string $fim): array
    {
        $linha = Database::fetchOne(
            'SELECT COALESCE(SUM(energia_kwh), 0) AS total,
                    COUNT(*) AS dias,
                    COALESCE(AVG(energia_kwh), 0) AS media,
                    SUM(indisponivel = 1) AS indisponiveis,
                    COALESCE(MAX(energia_kwh), 0) AS maximo
               FROM producoes
              WHERE data BETWEEN :inicio AND :fim',
            ['inicio' => $inicio, 'fim' => $fim]
        ) ?? [];

        return [
            'total'         => round((float) ($linha['total'] ?? 0), 2),
            'dias'          => (int) ($linha['dias'] ?? 0),
            'media'         => round((float) ($linha['media'] ?? 0), 2),
            'indisponiveis' => (int) ($linha['indisponiveis'] ?? 0),
            'maximo'        => round((float) ($linha['maximo'] ?? 0), 2),
        ];
    }
}
