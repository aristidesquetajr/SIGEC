<?php

declare(strict_types=1);

namespace App\Services;

use App\Database;

/**
 * Consultas para relatórios mensais e comparações de consumo.
 */
final class RelatorioService
{
    /**
     * Períodos com totais (fechados usam demonstrativos; abertos são calculados ao vivo).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function periodosComResumo(): array
    {
        return Database::fetchAll(
            "SELECT p.*,
                    (SELECT COUNT(*) FROM demonstrativos d WHERE d.periodo_id = p.id) AS total_unidades,
                    (SELECT COALESCE(SUM(d.consumo_kwh), 0) FROM demonstrativos d WHERE d.periodo_id = p.id) AS consumo_total,
                    (SELECT COALESCE(SUM(d.valor), 0) FROM demonstrativos d WHERE d.periodo_id = p.id) AS valor_total
               FROM periodos p
              ORDER BY p.data_inicio DESC"
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function demonstrativos(int $periodoId, ?int $unidadeId = null): array
    {
        $sql = 'SELECT d.*, u.codigo AS unidade_codigo, u.designacao AS unidade_designacao,
                       p.referencia, p.data_inicio, p.data_fim, p.estado AS periodo_estado
                  FROM demonstrativos d
                  JOIN unidades u ON u.id = d.unidade_id
                  JOIN periodos p ON p.id = d.periodo_id
                 WHERE d.periodo_id = :periodo';
        $params = ['periodo' => $periodoId];

        if ($unidadeId !== null) {
            $sql .= ' AND d.unidade_id = :unidade';
            $params['unidade'] = $unidadeId;
        }

        $sql .= ' ORDER BY u.codigo';

        return Database::fetchAll($sql, $params);
    }

    /**
     * Histórico de períodos fechados (mais antigo primeiro, para gráficos).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function historico(?int $unidadeId = null, int $limite = 6): array
    {
        $limite = max(1, min(24, $limite));

        $sql = "SELECT p.id, p.referencia, p.data_inicio, p.data_fim,
                       SUM(d.consumo_kwh) AS consumo_total,
                       SUM(d.valor) AS valor_total
                  FROM periodos p
                  JOIN demonstrativos d ON d.periodo_id = p.id
                 WHERE p.estado = 'fechado'";
        $params = [];

        if ($unidadeId !== null) {
            $sql .= ' AND d.unidade_id = :unidade';
            $params['unidade'] = $unidadeId;
        }

        $sql .= " GROUP BY p.id, p.referencia, p.data_inicio, p.data_fim
                  ORDER BY p.data_inicio DESC
                  LIMIT {$limite}";

        return array_reverse(Database::fetchAll($sql, $params));
    }

    /**
     * Consumo por unidade num período (aberto calculado ao vivo).
     *
     * @param array<string, mixed> $periodo
     * @return array<int, array<string, mixed>>
     */
    public static function consumoPeriodo(array $periodo, ?int $unidadeId = null): array
    {
        if ($periodo['estado'] === 'fechado') {
            return self::demonstrativos((int) $periodo['id'], $unidadeId);
        }

        $preview = ConsumoService::previewPeriodo($periodo, $unidadeId);
        $linhas = [];

        foreach ($preview as $linha) {
            if ($linha['unidade'] === null || !$linha['com_leitura']) {
                continue;
            }

            $linhas[] = [
                'unidade_id'       => (int) $linha['unidade']['id'],
                'unidade_codigo'   => (string) $linha['unidade']['codigo'],
                'unidade_designacao' => (string) $linha['unidade']['designacao'],
                'consumo_kwh'      => (float) $linha['total'],
                'negativo'         => (bool) $linha['negativo'],
                'segmentos'        => $linha['segmentos'],
            ];
        }

        return $linhas;
    }

    /**
     * Exporta linhas de um período em CSV.
     *
     * @param array<int, array<string, mixed>> $linhas
     */
    public static function csv(array $linhas, string $referencia): string
    {
        $saida = fopen('php://temp', 'r+');

        if ($saida === false) {
            return '';
        }

        fputcsv($saida, ['Período', 'Unidade', 'Designação', 'Consumo (kWh)', 'Preço (Kz/kWh)', 'Valor (Kz)'], ';');

        foreach ($linhas as $linha) {
            fputcsv($saida, [
                $referencia,
                $linha['unidade_codigo'] ?? '',
                $linha['unidade_designacao'] ?? '',
                number_format((float) ($linha['consumo_kwh'] ?? 0), 2, ',', '.'),
                isset($linha['preco_kwh']) ? number_format((float) $linha['preco_kwh'], 2, ',', '.') : '',
                isset($linha['valor']) ? number_format((float) $linha['valor'], 2, ',', '.') : '',
            ], ';');
        }

        rewind($saida);
        $conteudo = stream_get_contents($saida);
        fclose($saida);

        return $conteudo === false ? '' : $conteudo;
    }
}
