<?php

declare(strict_types=1);

namespace App\Services;

use App\Auth;
use App\Database;
use RuntimeException;
use Throwable;

/**
 * Registo e correcção de leituras.
 *
 * Regras aplicadas:
 *  - RN-01: a data não pode ser anterior à leitura precedente.
 *  - RN-02: consumo negativo é anomalia, nunca crédito automático.
 *  - RN-04: a correcção mantém o valor anterior e o motivo (auditoria).
 */
final class LeituraService
{
    /**
     * Regista uma leitura e calcula o consumo face à leitura anterior.
     *
     * @return array{id: int, anomala: bool, consumo: float|null, mensagem: string}
     */
    public static function registrar(
        int $contadorId,
        string $data,
        float $valor,
        ?string $observacao,
        int $utilizadorId
    ): array {
        $contador = Database::fetchOne(
            'SELECT c.*, u.codigo AS unidade_codigo, u.designacao AS unidade_designacao
               FROM contadores c
               JOIN unidades u ON u.id = c.unidade_id
              WHERE c.id = :id
              LIMIT 1',
            ['id' => $contadorId]
        );

        if ($contador === null) {
            throw new RuntimeException('Contador não encontrado.');
        }

        if ($contador['estado'] !== 'ativo') {
            throw new RuntimeException('O contador seleccionado já foi substituído. Escolha o contador activo da unidade.');
        }

        if (!data_valida($data)) {
            throw new RuntimeException('Data de leitura inválida.');
        }

        if ($data < (string) $contador['data_instalacao']) {
            throw new RuntimeException('A data da leitura é anterior à instalação do contador.');
        }

        if ($data > date('Y-m-d')) {
            throw new RuntimeException('Não é possível registar leituras com data futura.');
        }

        if ($valor < 0) {
            throw new RuntimeException('O valor da leitura não pode ser negativo.');
        }

        $periodo = PeriodoService::periodoPorData($data);

        if ($periodo !== null && $periodo['estado'] === 'fechado') {
            throw new RuntimeException('O período ' . $periodo['referencia'] . ' está fechado. Não é possível inserir leituras.');
        }

        $ultima = ConsumoService::ultimaLeitura($contadorId);

        // RN-01 — sequência temporal.
        if ($ultima !== null && $data < (string) $ultima['data_leitura']) {
            throw new RuntimeException(sprintf(
                'RN-01: a data %s é anterior à última leitura (%s). Registe primeiro a correcção auditada da leitura existente.',
                fmt_data($data),
                fmt_data((string) $ultima['data_leitura'])
            ));
        }

        $base = $ultima !== null ? (float) $ultima['valor'] : (float) $contador['leitura_inicial'];

        // RN-02 — consumo negativo é anomalia.
        $anomala = $valor < $base;
        $consumo = $anomala ? null : round($valor - $base, 2);
        $estado = $anomala ? 'anomala' : 'valida';
        $observacao = $observacao !== null ? mb_substr(trim($observacao), 0, 255) : null;

        $pdo = Database::pdo();
        $pdo->beginTransaction();

        try {
            Database::execute(
                'INSERT INTO leituras
                    (contador_id, periodo_id, data_leitura, valor, estado, consumo_kwh, observacao, registado_por)
                 VALUES
                    (:contador, :periodo, :data, :valor, :estado, :consumo, :observacao, :utilizador)',
                [
                    'contador'   => $contadorId,
                    'periodo'    => $periodo !== null ? (int) $periodo['id'] : null,
                    'data'       => $data,
                    'valor'      => $valor,
                    'estado'     => $estado,
                    'consumo'    => $consumo,
                    'observacao' => $observacao,
                    'utilizador' => $utilizadorId,
                ]
            );

            $leituraId = (int) $pdo->lastInsertId();

            if ($anomala) {
                self::criarAlerta(
                    (int) $contador['unidade_id'],
                    $contadorId,
                    $leituraId,
                    'consumo_negativo',
                    'alta',
                    sprintf(
                        'Leitura de %s inferior à anterior (%s) no contador %s. Consumo negativo bloqueado; é necessária correcção auditada.',
                        fmt_kwh($valor),
                        fmt_kwh($base),
                        (string) $contador['numero_serie']
                    )
                );
            } else {
                self::verificarLimite($contador, (float) $consumo, $leituraId);
            }

            Auth::audit('leitura_registar', 'leituras', $leituraId, [
                'contador_id' => $contadorId,
                'data'        => $data,
                'valor'       => $valor,
                'estado'      => $estado,
                'consumo'     => $consumo,
            ]);

            $pdo->commit();

            $mensagem = $anomala
                ? 'Leitura registada como ANÓMALA. O consumo não foi calculado e o período fica bloqueado até à correcção.'
                : 'Leitura registada com sucesso. Consumo calculado: ' . fmt_kwh((float) $consumo) . '.';

            return [
                'id'       => $leituraId,
                'anomala'  => $anomala,
                'consumo'  => $consumo,
                'mensagem' => $mensagem,
            ];
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Corrige uma leitura com auditoria (mantém o valor anterior).
     *
     * @return array{id: int, consumo: float, mensagem: string}
     */
    public static function corrigir(
        int $leituraId,
        float $novoValor,
        string $motivo,
        int $utilizadorId
    ): array {
        $alvo = Database::fetchOne(
            'SELECT l.*, c.numero_serie, c.unidade_id, c.leitura_inicial, c.data_instalacao
               FROM leituras l
               JOIN contadores c ON c.id = l.contador_id
              WHERE l.id = :id
              LIMIT 1',
            ['id' => $leituraId]
        );

        if ($alvo === null) {
            throw new RuntimeException('Leitura não encontrada.');
        }

        if ($alvo['estado'] === 'corrigida') {
            throw new RuntimeException('Esta leitura já foi corrigida. Corrija a leitura substituta, se necessário.');
        }

        if ($novoValor < 0) {
            throw new RuntimeException('O valor corrigido não pode ser negativo.');
        }

        $motivo = mb_substr(trim($motivo), 0, 255);

        if ($motivo === '') {
            throw new RuntimeException('RN-04: indique o motivo da correcção. O valor anterior é preservado na auditoria.');
        }

        $data = (string) $alvo['data_leitura'];

        $periodo = $alvo['periodo_id'] !== null
            ? Database::fetchOne('SELECT * FROM periodos WHERE id = :id', ['id' => (int) $alvo['periodo_id']])
            : PeriodoService::periodoPorData($data);

        if ($periodo !== null && $periodo['estado'] === 'fechado') {
            throw new RuntimeException('O período ' . $periodo['referencia'] . ' está fechado. As leituras são imutáveis.');
        }

        $anterior = ConsumoService::leituraAnterior(
            (int) $alvo['contador_id'],
            $data,
            $leituraId
        );

        $base = $anterior !== null ? (float) $anterior['valor'] : (float) $alvo['leitura_inicial'];

        if ($novoValor < $base) {
            throw new RuntimeException(sprintf(
                'A correcção criaria consumo negativo (%s − %s). O valor deve ser igual ou superior à leitura anterior (%s).',
                fmt_kwh($novoValor),
                fmt_kwh($base),
                fmt_kwh($base)
            ));
        }

        $posterior = ConsumoService::leituraPosterior(
            (int) $alvo['contador_id'],
            $data,
            $leituraId
        );

        if ($posterior !== null && $novoValor > (float) $posterior['valor']) {
            throw new RuntimeException(sprintf(
                'A correcção (%s) é superior à leitura seguinte (%s). Corrija primeiro a leitura seguinte ou escolha um valor coerente.',
                fmt_kwh($novoValor),
                fmt_kwh((float) $posterior['valor'])
            ));
        }

        $consumo = round($novoValor - $base, 2);

        $pdo = Database::pdo();
        $pdo->beginTransaction();

        try {
            // RN-04 — preserva o valor anterior e o motivo fica na nova leitura.
            Database::execute(
                "UPDATE leituras SET estado = 'corrigida' WHERE id = :id",
                ['id' => $leituraId]
            );

            Database::execute(
                'INSERT INTO leituras
                    (contador_id, periodo_id, data_leitura, valor, estado, consumo_kwh, observacao,
                     motivo_correcao, corrigida_de_id, registado_por)
                 VALUES
                    (:contador, :periodo, :data, :valor, :estado, :consumo, :observacao,
                     :motivo, :corrigida_de, :utilizador)',
                [
                    'contador'    => (int) $alvo['contador_id'],
                    'periodo'     => $alvo['periodo_id'] !== null ? (int) $alvo['periodo_id'] : null,
                    'data'        => $data,
                    'valor'       => $novoValor,
                    'estado'      => 'valida',
                    'consumo'     => $consumo,
                    'observacao'  => 'Correcção da leitura #' . $leituraId,
                    'motivo'      => $motivo,
                    'corrigida_de' => $leituraId,
                    'utilizador'  => $utilizadorId,
                ]
            );

            $novoId = (int) $pdo->lastInsertId();

            // Recalcula o consumo da leitura seguinte, pois a base mudou.
            if ($posterior !== null) {
                Database::execute(
                    'UPDATE leituras SET consumo_kwh = :consumo WHERE id = :id',
                    [
                        'consumo' => round((float) $posterior['valor'] - $novoValor, 2),
                        'id'      => (int) $posterior['id'],
                    ]
                );
            }

            // Anomalias associadas à leitura antiga ficam resolvidas.
            Database::execute(
                'UPDATE alertas
                    SET resolvido = 1, resolvido_em = NOW(), resolvido_por = :utilizador
                  WHERE leitura_id = :leitura AND resolvido = 0',
                ['utilizador' => $utilizadorId, 'leitura' => $leituraId]
            );

            Auth::audit('leitura_corrigir', 'leituras', $leituraId, [
                'leitura_corrigida_id' => $leituraId,
                'novo_registo_id'      => $novoId,
                'valor_anterior'       => (float) $alvo['valor'],
                'valor_novo'           => $novoValor,
                'motivo'               => $motivo,
                'consumo'              => $consumo,
            ]);

            $pdo->commit();

            return [
                'id'       => $novoId,
                'consumo'  => $consumo,
                'mensagem' => 'Leitura corrigida e auditada. Valor anterior preservado; consumo recalculado: ' . fmt_kwh($consumo) . '.',
            ];
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Cria um alerta de consumo excessivo se o consumo ultrapassar o limite aplicável.
     *
     * @param array<string, mixed> $contador
     */
    public static function verificarLimite(array $contador, float $consumo, int $leituraId): ?int
    {
        if ($consumo <= 0) {
            return null;
        }

        $limite = Database::fetchOne(
            'SELECT * FROM limites_consumo
              WHERE ativo = 1
                AND (unidade_id = :unidade OR unidade_id IS NULL)
              ORDER BY (unidade_id IS NULL) ASC, unidade_id DESC
              LIMIT 1',
            ['unidade' => (int) $contador['unidade_id']]
        );

        if ($limite === null) {
            return null;
        }

        $maximo = (float) $limite['valor_max_kwh'];

        if ($consumo <= $maximo) {
            return null;
        }

        $ambito = $limite['unidade_id'] !== null
            ? 'definido para a unidade ' . (string) ($contador['unidade_codigo'] ?? '')
            : 'global';

        return self::criarAlerta(
            (int) $contador['unidade_id'],
            (int) $contador['id'],
            $leituraId,
            'consumo_excessivo',
            'media',
            sprintf(
                'Consumo de %s acima do limite de %s (%s).',
                fmt_kwh($consumo),
                fmt_kwh($maximo),
                $ambito
            )
        );
    }

    /**
     * Cria um alerta e devolve o respectivo id.
     */
    public static function criarAlerta(
        ?int $unidadeId,
        ?int $contadorId,
        ?int $leituraId,
        string $tipo,
        string $severidade,
        string $mensagem
    ): int {
        $pdo = Database::pdo();

        Database::execute(
            'INSERT INTO alertas (unidade_id, contador_id, leitura_id, tipo, severidade, mensagem)
             VALUES (:unidade, :contador, :leitura, :tipo, :severidade, :mensagem)',
            [
                'unidade'    => $unidadeId,
                'contador'   => $contadorId,
                'leitura'    => $leituraId,
                'tipo'       => $tipo,
                'severidade' => $severidade,
                'mensagem'   => mb_substr($mensagem, 0, 255),
            ]
        );

        return (int) $pdo->lastInsertId();
    }
}
