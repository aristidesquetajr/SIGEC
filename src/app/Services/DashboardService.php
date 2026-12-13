<?php

declare(strict_types=1);

namespace App\Services;

use App\Database;

/**
 * Consultas agregadas para o dashboard.
 */
final class DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public static function resumoGeral(): array
    {
        [$inicioMes, $fimMes] = mes_corrente();

        $periodo = ConsumoService::periodoCorrente();
        $total = ConsumoService::totalPeriodo($periodo);

        return [
            'unidades'          => (int) Database::scalar('SELECT COUNT(*) FROM unidades WHERE ativo = 1'),
            'contadores'        => (int) Database::scalar("SELECT COUNT(*) FROM contadores WHERE estado = 'ativo'"),
            'leituras_mes'      => (int) Database::scalar(
                'SELECT COUNT(*) FROM leituras WHERE data_leitura BETWEEN :inicio AND :fim',
                ['inicio' => $inicioMes, 'fim' => $fimMes]
            ),
            'alertas'           => (int) Database::scalar('SELECT COUNT(*) FROM alertas WHERE resolvido = 0'),
            'producao_mes'      => (float) Database::scalar(
                'SELECT COALESCE(SUM(energia_kwh), 0) FROM producoes
                  WHERE data BETWEEN :inicio AND :fim AND indisponivel = 0',
                ['inicio' => $inicioMes, 'fim' => $fimMes]
            ),
            'periodo'           => $periodo,
            'consumo_total'     => $total['total'],
            'unidades_com_leitura' => $total['unidades'],
            'anomalias'         => $total['anomalias'],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function ultimasLeituras(int $limite = 8, ?int $unidadeId = null): array
    {
        $limite = max(1, min(50, $limite));

        $sql = "SELECT l.*, c.numero_serie, u.codigo AS unidade_codigo, u.designacao AS unidade_designacao
                  FROM leituras l
                  JOIN contadores c ON c.id = l.contador_id
                  JOIN unidades u ON u.id = c.unidade_id";
        $params = [];

        if ($unidadeId !== null) {
            $sql .= ' WHERE c.unidade_id = :unidade';
            $params['unidade'] = $unidadeId;
        }

        $sql .= " ORDER BY l.data_leitura DESC, l.id DESC LIMIT {$limite}";

        return Database::fetchAll($sql, $params);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function alertasAbertos(int $limite = 5, ?int $unidadeId = null): array
    {
        $limite = max(1, min(50, $limite));

        $sql = "SELECT a.*, u.codigo AS unidade_codigo, c.numero_serie
                  FROM alertas a
                  LEFT JOIN unidades u ON u.id = a.unidade_id
                  LEFT JOIN contadores c ON c.id = a.contador_id
                 WHERE a.resolvido = 0";
        $params = [];

        if ($unidadeId !== null) {
            $sql .= ' AND a.unidade_id = :unidade';
            $params['unidade'] = $unidadeId;
        }

        $sql .= " ORDER BY FIELD(a.severidade, 'alta', 'media', 'baixa'), a.criado_em DESC
                  LIMIT {$limite}";

        return Database::fetchAll($sql, $params);
    }

    /**
     * @return array<string, mixed>
     */
    public static function resumoUnidade(int $unidadeId): array
    {
        $unidade = Database::fetchOne('SELECT * FROM unidades WHERE id = :id', ['id' => $unidadeId]);

        $periodo = ConsumoService::periodoCorrente();
        $consumo = ConsumoService::consumoUnidadePeriodo($unidadeId, $periodo);

        [$inicioMes, $fimMes] = mes_corrente();

        $producao = (float) Database::scalar(
            'SELECT COALESCE(SUM(energia_kwh), 0) FROM producoes
              WHERE data BETWEEN :inicio AND :fim AND indisponivel = 0',
            ['inicio' => $inicioMes, 'fim' => $fimMes]
        );

        return [
            'unidade'       => $unidade,
            'periodo'       => $periodo,
            'consumo'       => $consumo,
            'contadores'    => Database::fetchAll(
                'SELECT c.*,
                        (SELECT l.valor FROM leituras l
                          WHERE l.contador_id = c.id AND l.estado <> \'corrigida\'
                          ORDER BY l.data_leitura DESC, l.id DESC LIMIT 1) AS ultima_leitura,
                        (SELECT l.data_leitura FROM leituras l
                          WHERE l.contador_id = c.id AND l.estado <> \'corrigida\'
                          ORDER BY l.data_leitura DESC, l.id DESC LIMIT 1) AS ultima_data
                   FROM contadores c
                  WHERE c.unidade_id = :unidade
                  ORDER BY c.estado = \'ativo\' DESC, c.data_instalacao DESC, c.id DESC',
                ['unidade' => $unidadeId]
            ),
            'alertas'       => (int) Database::scalar(
                'SELECT COUNT(*) FROM alertas WHERE resolvido = 0 AND unidade_id = :unidade',
                ['unidade' => $unidadeId]
            ),
            'leituras'      => self::ultimasLeituras(8, $unidadeId),
            'demonstrativos' => Database::fetchAll(
                'SELECT d.*, p.referencia, p.data_inicio, p.data_fim
                   FROM demonstrativos d
                   JOIN periodos p ON p.id = d.periodo_id
                  WHERE d.unidade_id = :unidade
                  ORDER BY p.data_inicio DESC
                  LIMIT 6',
                ['unidade' => $unidadeId]
            ),
            'producao_mes'  => $producao,
        ];
    }
}
