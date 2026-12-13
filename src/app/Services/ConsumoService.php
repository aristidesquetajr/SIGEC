<?php

declare(strict_types=1);

namespace App\Services;

use App\Database;

/**
 * Cálculo de consumos.
 *
 * Fórmula do período para uma unidade:
 *
 *   consumo(u, p) = Σ  (leitura_final(c) − leitura_base(c))
 *                  c ∈ contadores activos em p
 *
 * leitura_base(c) = última leitura válida antes do início do período;
 *                   se não existir, a leitura inicial do contador.
 *
 * Com troca de contador, cada contador contribui com o seu troço:
 *   troço antigo = leitura_final_antigo − última leitura antes do período
 *   troço novo   = leitura_final_novo   − leitura_inicial_novo
 *
 * Um troço negativo nunca é aceite como crédito: é sinalizado como anomalia.
 */
final class ConsumoService
{
    /**
     * Última leitura não corrigida de um contador (opcionalmente até uma data).
     *
     * @return array<string, mixed>|null
     */
    public static function ultimaLeitura(int $contadorId, ?string $ateData = null, ?int $excluirId = null): ?array
    {
        $sql = "SELECT * FROM leituras
                 WHERE contador_id = :contador
                   AND estado <> 'corrigida'";
        $params = ['contador' => $contadorId];

        if ($ateData !== null) {
            $sql .= ' AND data_leitura <= :ate';
            $params['ate'] = $ateData;
        }

        if ($excluirId !== null) {
            $sql .= ' AND id <> :excluir';
            $params['excluir'] = $excluirId;
        }

        $sql .= ' ORDER BY data_leitura DESC, id DESC LIMIT 1';

        return Database::fetchOne($sql, $params);
    }

    /**
     * Última leitura não corrigida estritamente antes de uma data.
     *
     * @return array<string, mixed>|null
     */
    public static function ultimaLeituraAntes(int $contadorId, string $data): ?array
    {
        return Database::fetchOne(
            "SELECT * FROM leituras
              WHERE contador_id = :contador
                AND estado <> 'corrigida'
                AND data_leitura < :data
              ORDER BY data_leitura DESC, id DESC
              LIMIT 1",
            ['contador' => $contadorId, 'data' => $data]
        );
    }

    /**
     * Leitura anterior a uma leitura concreta (para correcções auditadas).
     *
     * @return array<string, mixed>|null
     */
    public static function leituraAnterior(int $contadorId, string $data, int $idReferencia): ?array
    {
        return Database::fetchOne(
            "SELECT * FROM leituras
              WHERE contador_id = :contador
                AND estado <> 'corrigida'
                AND id <> :id
                AND (data_leitura < :data OR (data_leitura = :data2 AND id < :id2))
              ORDER BY data_leitura DESC, id DESC
              LIMIT 1",
            [
                'contador' => $contadorId,
                'data'     => $data,
                'data2'    => $data,
                'id'       => $idReferencia,
                'id2'      => $idReferencia,
            ]
        );
    }

    /**
     * Leitura seguinte a uma leitura concreta.
     *
     * @return array<string, mixed>|null
     */
    public static function leituraPosterior(int $contadorId, string $data, int $idReferencia): ?array
    {
        return Database::fetchOne(
            "SELECT * FROM leituras
              WHERE contador_id = :contador
                AND estado <> 'corrigida'
                AND id <> :id
                AND (data_leitura > :data OR (data_leitura = :data2 AND id > :id2))
              ORDER BY data_leitura ASC, id ASC
              LIMIT 1",
            [
                'contador' => $contadorId,
                'data'     => $data,
                'data2'    => $data,
                'id'       => $idReferencia,
                'id2'      => $idReferencia,
            ]
        );
    }

    /**
     * Última leitura não corrigida dentro de um intervalo fechado.
     *
     * @return array<string, mixed>|null
     */
    public static function ultimaLeituraEntre(int $contadorId, string $inicio, string $fim): ?array
    {
        return Database::fetchOne(
            "SELECT * FROM leituras
              WHERE contador_id = :contador
                AND estado <> 'corrigida'
                AND data_leitura BETWEEN :inicio AND :fim
              ORDER BY data_leitura DESC, id DESC
              LIMIT 1",
            [
                'contador' => $contadorId,
                'inicio'   => $inicio,
                'fim'      => $fim,
            ]
        );
    }

    /**
     * Troço de consumo de um contador dentro de um período.
     *
     * @return array{
     *   contador: array<string, mixed>,
     *   base: array{valor: float, data: string, origem: string, leitura_id: int|null},
     *   final: array{valor: float, data: string, leitura_id: int},
     *   consumo: float,
     *   negativo: bool,
     *   inicio_efetivo: string,
     *   fim_efetivo: string
     * }|null
     */
    public static function segmentoContador(int $contadorId, string $inicio, string $fim): ?array
    {
        $contador = Database::fetchOne(
            'SELECT c.*, u.codigo AS unidade_codigo, u.designacao AS unidade_designacao
               FROM contadores c
               JOIN unidades u ON u.id = c.unidade_id
              WHERE c.id = :id
              LIMIT 1',
            ['id' => $contadorId]
        );

        if ($contador === null) {
            return null;
        }

        $instalacao = (string) $contador['data_instalacao'];
        $remocao = $contador['data_remocao'] !== null ? (string) $contador['data_remocao'] : null;

        // Contador ainda não existia, ou já tinha sido removido antes do período.
        if ($instalacao > $fim) {
            return null;
        }

        if ($remocao !== null && $remocao < $inicio) {
            return null;
        }

        $inicioEfetivo = max($inicio, $instalacao);
        $fimEfetivo = $remocao !== null ? min($fim, $remocao) : $fim;

        if ($inicioEfetivo > $fimEfetivo) {
            return null;
        }

        $leituraBase = self::ultimaLeituraAntes($contadorId, $inicioEfetivo);

        if ($leituraBase !== null) {
            $base = [
                'valor'      => (float) $leituraBase['valor'],
                'data'       => (string) $leituraBase['data_leitura'],
                'origem'     => 'leitura',
                'leitura_id' => (int) $leituraBase['id'],
            ];
        } else {
            $base = [
                'valor'      => (float) $contador['leitura_inicial'],
                'data'       => $instalacao,
                'origem'     => 'inicial',
                'leitura_id' => null,
            ];
        }

        $leituraFinal = self::ultimaLeituraEntre($contadorId, $inicioEfetivo, $fimEfetivo);

        if ($leituraFinal === null) {
            return null;
        }

        $consumo = round((float) $leituraFinal['valor'] - $base['valor'], 2);

        return [
            'contador'       => $contador,
            'base'           => $base,
            'final'          => [
                'valor'      => (float) $leituraFinal['valor'],
                'data'       => (string) $leituraFinal['data_leitura'],
                'leitura_id' => (int) $leituraFinal['id'],
            ],
            'consumo'        => $consumo,
            'negativo'       => $consumo < 0,
            'inicio_efetivo' => $inicioEfetivo,
            'fim_efetivo'    => $fimEfetivo,
        ];
    }

    /**
     * Consumo de uma unidade num período, somando os troços de todos os
     * contadores que estiveram activos no intervalo.
     *
     * @param array<string, mixed> $periodo
     * @return array{
     *   unidade: array<string, mixed>|null,
     *   total: float,
     *   segmentos: array<int, array<string, mixed>>,
     *   negativo: bool,
     *   com_leitura: bool
     * }
     */
    public static function consumoUnidadePeriodo(int $unidadeId, array $periodo): array
    {
        $unidade = Database::fetchOne('SELECT * FROM unidades WHERE id = :id', ['id' => $unidadeId]);

        $contadores = Database::fetchAll(
            'SELECT * FROM contadores WHERE unidade_id = :unidade ORDER BY data_instalacao, id',
            ['unidade' => $unidadeId]
        );

        $inicio = (string) $periodo['data_inicio'];
        $fim = (string) $periodo['data_fim'];

        $total = 0.0;
        $negativo = false;
        $comLeitura = false;
        $segmentos = [];

        foreach ($contadores as $contador) {
            $segmento = self::segmentoContador((int) $contador['id'], $inicio, $fim);

            if ($segmento === null) {
                continue;
            }

            $comLeitura = true;
            $total += $segmento['negativo'] ? 0.0 : $segmento['consumo'];
            $negativo = $negativo || $segmento['negativo'];
            $segmentos[] = $segmento;
        }

        return [
            'unidade'    => $unidade,
            'total'      => round($total, 2),
            'segmentos'  => $segmentos,
            'negativo'   => $negativo,
            'com_leitura' => $comLeitura,
        ];
    }

    /**
     * Pré-visualização do consumo de todas as unidades de um período.
     *
     * @param array<string, mixed> $periodo
     * @return array<int, array<string, mixed>>
     */
    public static function previewPeriodo(array $periodo, ?int $apenasUnidadeId = null): array
    {
        $sql = 'SELECT * FROM unidades WHERE ativo = 1';
        $params = [];

        if ($apenasUnidadeId !== null) {
            $sql .= ' AND id = :id';
            $params['id'] = $apenasUnidadeId;
        }

        $sql .= ' ORDER BY codigo';

        $unidades = Database::fetchAll($sql, $params);
        $linhas = [];

        foreach ($unidades as $unidade) {
            $linhas[] = self::consumoUnidadePeriodo((int) $unidade['id'], $periodo);
        }

        return $linhas;
    }

    /**
     * Período aberto/em revisão mais recente ou, na falta dele, o mês corrente.
     *
     * @return array<string, mixed>
     */
    public static function periodoCorrente(): array
    {
        $periodo = Database::fetchOne(
            "SELECT * FROM periodos
              WHERE estado IN ('aberto', 'em_revisao')
              ORDER BY data_inicio DESC
              LIMIT 1"
        );

        if ($periodo !== null) {
            return $periodo;
        }

        [$inicio, $fim] = mes_corrente();

        return [
            'id'             => null,
            'referencia'     => date('Y-m'),
            'data_inicio'    => $inicio,
            'data_fim'       => $fim,
            'estado'         => 'aberto',
            'tarifa_id'      => null,
            'preco_kwh_aplicado' => null,
        ];
    }

    /**
     * Consumo corrente de uma unidade (período aberto ou mês corrente).
     *
     * @return array<string, mixed>
     */
    public static function consumoUnidadeAtual(int $unidadeId): array
    {
        return self::consumoUnidadePeriodo($unidadeId, self::periodoCorrente());
    }

    /**
     * Total de consumo de um período (só unidades com leituras).
     *
     * @param array<string, mixed> $periodo
     * @return array{total: float, unidades: int, anomalias: int}
     */
    public static function totalPeriodo(array $periodo): array
    {
        $linhas = self::previewPeriodo($periodo);
        $total = 0.0;
        $comLeitura = 0;
        $anomalias = 0;

        foreach ($linhas as $linha) {
            if ($linha['com_leitura']) {
                $total += (float) $linha['total'];
                $comLeitura++;
            }

            if ($linha['negativo']) {
                $anomalias++;
            }
        }

        return [
            'total'     => round($total, 2),
            'unidades'  => $comLeitura,
            'anomalias' => $anomalias,
        ];
    }
}
