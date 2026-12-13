<?php

declare(strict_types=1);

namespace App\Services;

use App\Auth;
use App\Database;
use RuntimeException;
use Throwable;

/**
 * Períodos de facturação simulada e demonstrativos.
 *
 * Ciclo de vida: aberto -> em_revisao -> fechado.
 * No fecho é guardado um snapshot da tarifa; alterações posteriores
 * não recalculam períodos fechados (RN-03).
 */
final class PeriodoService
{
    /**
     * @return array<string, mixed>|null
     */
    public static function periodoPorData(string $data): ?array
    {
        return Database::fetchOne(
            'SELECT * FROM periodos
              WHERE :data BETWEEN data_inicio AND data_fim
              ORDER BY data_inicio DESC
              LIMIT 1',
            ['data' => $data]
        );
    }

    public static function criar(
        string $referencia,
        string $dataInicio,
        string $dataFim,
        int $utilizadorId
    ): int {
        $referencia = trim($referencia);

        if ($referencia === '' || mb_strlen($referencia) > 20) {
            throw new RuntimeException('Indique uma referência válida (ex.: 2026-12).');
        }

        if (!data_valida($dataInicio) || !data_valida($dataFim)) {
            throw new RuntimeException('Datas do período inválidas.');
        }

        if ($dataFim < $dataInicio) {
            throw new RuntimeException('A data de fim não pode ser anterior à data de início.');
        }

        $existeReferencia = Database::scalar(
            'SELECT COUNT(*) FROM periodos WHERE referencia = :referencia',
            ['referencia' => $referencia]
        );

        if ((int) $existeReferencia > 0) {
            throw new RuntimeException('Já existe um período com a referência ' . $referencia . '.');
        }

        $sobreposto = Database::fetchOne(
            'SELECT referencia FROM periodos
              WHERE data_inicio <= :fim AND data_fim >= :inicio
              LIMIT 1',
            ['inicio' => $dataInicio, 'fim' => $dataFim]
        );

        if ($sobreposto !== null) {
            throw new RuntimeException('O intervalo sobrepõe-se ao período ' . $sobreposto['referencia'] . '.');
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();

        try {
            Database::execute(
                "INSERT INTO periodos (referencia, data_inicio, data_fim, estado)
                 VALUES (:referencia, :inicio, :fim, 'aberto')",
                [
                    'referencia' => $referencia,
                    'inicio'     => $dataInicio,
                    'fim'        => $dataFim,
                ]
            );

            $id = (int) $pdo->lastInsertId();

            Auth::audit('periodo_criar', 'periodos', $id, [
                'referencia'  => $referencia,
                'data_inicio' => $dataInicio,
                'data_fim'    => $dataFim,
            ]);

            $pdo->commit();

            return $id;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Altera o estado entre aberto e em revisão.
     * O fecho é feito exclusivamente por fechar().
     */
    public static function alterarEstado(int $periodoId, string $novoEstado, int $utilizadorId): void
    {
        $periodo = Database::fetchOne('SELECT * FROM periodos WHERE id = :id', ['id' => $periodoId]);

        if ($periodo === null) {
            throw new RuntimeException('Período não encontrado.');
        }

        $actual = (string) $periodo['estado'];

        $permitidas = [
            'aberto'     => ['em_revisao'],
            'em_revisao' => ['aberto'],
        ];

        if (!isset($permitidas[$actual]) || !in_array($novoEstado, $permitidas[$actual], true)) {
            throw new RuntimeException(sprintf(
                'Transição inválida: %s → %s. Utilize o fecho para concluir o período.',
                rotulo($actual),
                rotulo($novoEstado)
            ));
        }

        Database::execute(
            'UPDATE periodos SET estado = :estado WHERE id = :id',
            ['estado' => $novoEstado, 'id' => $periodoId]
        );

        Auth::audit('periodo_estado', 'periodos', $periodoId, [
            'estado_anterior' => $actual,
            'estado_novo'     => $novoEstado,
        ]);
    }

    /**
     * Tarifa vigente numa data (a mais recente que cobre o dia).
     *
     * @return array<string, mixed>|null
     */
    public static function tarifaVigente(string $data): ?array
    {
        return Database::fetchOne(
            'SELECT * FROM tarifas
              WHERE vigencia_inicio <= :data
                AND (vigencia_fim IS NULL OR vigencia_fim >= :data2)
              ORDER BY vigencia_inicio DESC, id DESC
              LIMIT 1',
            ['data' => $data, 'data2' => $data]
        );
    }

    /**
     * Fecha o período e gera os demonstrativos simulados.
     *
     * @return array{linhas: array<int, array<string, mixed>>, sem_leitura: array<int, string>, tarifa: array<string, mixed>}
     */
    public static function fechar(int $periodoId, int $utilizadorId): array
    {
        $periodo = Database::fetchOne('SELECT * FROM periodos WHERE id = :id', ['id' => $periodoId]);

        if ($periodo === null) {
            throw new RuntimeException('Período não encontrado.');
        }

        if ($periodo['estado'] !== 'em_revisao') {
            throw new RuntimeException('O período tem de estar «Em revisão» antes de ser fechado.');
        }

        $anomalias = (int) Database::scalar(
            "SELECT COUNT(*)
               FROM leituras
              WHERE estado = 'anomala'
                AND data_leitura BETWEEN :inicio AND :fim",
            [
                'inicio' => (string) $periodo['data_inicio'],
                'fim'    => (string) $periodo['data_fim'],
            ]
        );

        if ($anomalias > 0) {
            throw new RuntimeException(sprintf(
                'Existem %d leitura(s) anómala(s) no período. Corrija-as antes de fechar.',
                $anomalias
            ));
        }

        $tarifa = self::tarifaVigente((string) $periodo['data_fim']);

        if ($tarifa === null) {
            throw new RuntimeException('Não existe tarifa vigente para o fim do período. Crie uma tarifa antes de fechar.');
        }

        $preview = ConsumoService::previewPeriodo($periodo);
        $linhas = [];
        $negativas = [];
        $semLeitura = [];

        foreach ($preview as $linha) {
            $unidade = $linha['unidade'];

            if ($unidade === null) {
                continue;
            }

            if ($linha['negativo']) {
                $negativas[] = (string) $unidade['codigo'];
                continue;
            }

            if (!$linha['com_leitura']) {
                $semLeitura[] = (string) $unidade['codigo'];
                continue;
            }

            $consumo = round((float) $linha['total'], 2);
            $preco = (float) $tarifa['preco_kwh'];

            $linhas[] = [
                'unidade_id'  => (int) $unidade['id'],
                'codigo'      => (string) $unidade['codigo'],
                'designacao'  => (string) $unidade['designacao'],
                'consumo_kwh' => $consumo,
                'preco_kwh'   => $preco,
                'valor'       => round($consumo * $preco, 2),
                'segmentos'   => $linha['segmentos'],
            ];
        }

        if ($negativas !== []) {
            throw new RuntimeException(
                'Consumo negativo detectado nas unidades: ' . implode(', ', $negativas)
                . '. Corrija as leituras antes de fechar (RN-02).'
            );
        }

        if ($linhas === []) {
            throw new RuntimeException('Não existem leituras válidas no período para gerar demonstrativos.');
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();

        try {
            foreach ($linhas as $linha) {
                Database::execute(
                    'INSERT INTO demonstrativos
                        (periodo_id, unidade_id, consumo_kwh, preco_kwh, valor)
                     VALUES
                        (:periodo, :unidade, :consumo, :preco, :valor)',
                    [
                        'periodo' => $periodoId,
                        'unidade' => $linha['unidade_id'],
                        'consumo' => $linha['consumo_kwh'],
                        'preco'   => $linha['preco_kwh'],
                        'valor'   => $linha['valor'],
                    ]
                );
            }

            Database::execute(
                "UPDATE periodos
                    SET estado = 'fechado',
                        tarifa_id = :tarifa,
                        preco_kwh_aplicado = :preco,
                        fechado_em = NOW(),
                        fechado_por = :utilizador
                  WHERE id = :id",
                [
                    'tarifa'     => (int) $tarifa['id'],
                    'preco'      => (float) $tarifa['preco_kwh'],
                    'utilizador' => $utilizadorId,
                    'id'         => $periodoId,
                ]
            );

            Auth::audit('periodo_fechar', 'periodos', $periodoId, [
                'referencia' => (string) $periodo['referencia'],
                'preco_kwh'  => (float) $tarifa['preco_kwh'],
                'tarifa_id'  => (int) $tarifa['id'],
                'unidades'   => count($linhas),
                'sem_leitura' => $semLeitura,
            ]);

            $pdo->commit();

            return [
                'linhas'      => $linhas,
                'sem_leitura' => $semLeitura,
                'tarifa'      => $tarifa,
            ];
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
