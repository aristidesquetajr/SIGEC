<?php

declare(strict_types=1);

namespace App\Services;

use App\Auth;
use App\Database;
use RuntimeException;
use Throwable;

/**
 * Cadastro e substituição de contadores.
 *
 * RN-05: na substituição registam-se a leitura final do contador antigo
 * e a leitura inicial do novo, mantendo a cadeia entre ambos.
 */
final class ContadorService
{
    public static function criar(
        int $unidadeId,
        string $numeroSerie,
        float $leituraInicial,
        string $dataInstalacao,
        int $utilizadorId
    ): int {
        $unidade = Database::fetchOne('SELECT * FROM unidades WHERE id = :id', ['id' => $unidadeId]);

        if ($unidade === null || (int) $unidade['ativo'] !== 1) {
            throw new RuntimeException('Unidade consumidora inválida ou inactiva.');
        }

        $numeroSerie = trim($numeroSerie);

        if ($numeroSerie === '') {
            throw new RuntimeException('Indique o número de série do contador.');
        }

        if (mb_strlen($numeroSerie) > 60) {
            throw new RuntimeException('O número de série não pode exceder 60 caracteres.');
        }

        if (!data_valida($dataInstalacao)) {
            throw new RuntimeException('Data de instalação inválida.');
        }

        if ($dataInstalacao > date('Y-m-d')) {
            throw new RuntimeException('A data de instalação não pode ser futura.');
        }

        if ($leituraInicial < 0) {
            throw new RuntimeException('A leitura inicial não pode ser negativa.');
        }

        $existe = Database::scalar(
            'SELECT COUNT(*) FROM contadores WHERE numero_serie = :serie',
            ['serie' => $numeroSerie]
        );

        if ((int) $existe > 0) {
            throw new RuntimeException('Já existe um contador com o número de série ' . $numeroSerie . '.');
        }

        $activo = Database::scalar(
            "SELECT COUNT(*) FROM contadores WHERE unidade_id = :unidade AND estado = 'ativo'",
            ['unidade' => $unidadeId]
        );

        if ((int) $activo > 0) {
            throw new RuntimeException('A unidade já tem um contador activo. Utilize a operação «Substituir contador».');
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();

        try {
            Database::execute(
                'INSERT INTO contadores
                    (unidade_id, numero_serie, leitura_inicial, data_instalacao, estado)
                 VALUES
                    (:unidade, :serie, :inicial, :instalacao, :estado)',
                [
                    'unidade'    => $unidadeId,
                    'serie'      => $numeroSerie,
                    'inicial'    => $leituraInicial,
                    'instalacao' => $dataInstalacao,
                    'estado'     => 'ativo',
                ]
            );

            $id = (int) $pdo->lastInsertId();

            Auth::audit('contador_criar', 'contadores', $id, [
                'unidade_id'      => $unidadeId,
                'numero_serie'    => $numeroSerie,
                'leitura_inicial' => $leituraInicial,
                'data_instalacao' => $dataInstalacao,
            ]);

            $pdo->commit();

            return $id;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Substitui um contador activo, registando a leitura final e a inicial.
     *
     * @return array{contador_novo: int, leitura_final: int, mensagem: string}
     */
    public static function substituir(
        int $contadorAntigoId,
        string $novaSerie,
        float $novaLeituraInicial,
        string $dataSubstituicao,
        float $leituraFinal,
        int $utilizadorId
    ): array {
        $antigo = Database::fetchOne(
            'SELECT c.*, u.codigo AS unidade_codigo, u.designacao AS unidade_designacao
               FROM contadores c
               JOIN unidades u ON u.id = c.unidade_id
              WHERE c.id = :id
              LIMIT 1',
            ['id' => $contadorAntigoId]
        );

        if ($antigo === null) {
            throw new RuntimeException('Contador antigo não encontrado.');
        }

        if ($antigo['estado'] !== 'ativo') {
            throw new RuntimeException('O contador seleccionado já foi substituído.');
        }

        if (!data_valida($dataSubstituicao)) {
            throw new RuntimeException('Data de substituição inválida.');
        }

        if ($dataSubstituicao > date('Y-m-d')) {
            throw new RuntimeException('A data de substituição não pode ser futura.');
        }

        if ($dataSubstituicao < (string) $antigo['data_instalacao']) {
            throw new RuntimeException('A substituição não pode ser anterior à instalação do contador antigo.');
        }

        $novaSerie = trim($novaSerie);

        if ($novaSerie === '') {
            throw new RuntimeException('Indique o número de série do novo contador.');
        }

        if ($novaSerie === (string) $antigo['numero_serie']) {
            throw new RuntimeException('O novo contador não pode ter o mesmo número de série do antigo.');
        }

        if ($novaLeituraInicial < 0) {
            throw new RuntimeException('A leitura inicial do novo contador não pode ser negativa.');
        }

        $existe = Database::scalar(
            'SELECT COUNT(*) FROM contadores WHERE numero_serie = :serie',
            ['serie' => $novaSerie]
        );

        if ((int) $existe > 0) {
            throw new RuntimeException('Já existe um contador com o número de série ' . $novaSerie . '.');
        }

        $ultima = ConsumoService::ultimaLeitura($contadorAntigoId);
        $base = $ultima !== null ? (float) $ultima['valor'] : (float) $antigo['leitura_inicial'];

        if ($ultima !== null && $dataSubstituicao < (string) $ultima['data_leitura']) {
            throw new RuntimeException(sprintf(
                'A data de substituição (%s) é anterior à última leitura do contador (%s).',
                fmt_data($dataSubstituicao),
                fmt_data((string) $ultima['data_leitura'])
            ));
        }

        if ($leituraFinal < $base) {
            throw new RuntimeException(sprintf(
                'A leitura final (%s) é inferior à última leitura (%s). A substituição geraria consumo negativo (RN-02).',
                fmt_kwh($leituraFinal),
                fmt_kwh($base)
            ));
        }

        $periodo = PeriodoService::periodoPorData($dataSubstituicao);

        if ($periodo !== null && $periodo['estado'] === 'fechado') {
            throw new RuntimeException('O período ' . $periodo['referencia'] . ' está fechado. Não é possível substituir contadores nesse intervalo.');
        }

        $consumoFinal = round($leituraFinal - $base, 2);

        $pdo = Database::pdo();
        $pdo->beginTransaction();

        try {
            // Evita duplicar a leitura se já existir uma leitura idêntica no mesmo dia.
            $reutilizar = $ultima !== null
                && (string) $ultima['data_leitura'] === $dataSubstituicao
                && abs((float) $ultima['valor'] - $leituraFinal) < 0.005;

            if ($reutilizar) {
                $leituraFinalId = (int) $ultima['id'];
            } else {
                Database::execute(
                    'INSERT INTO leituras
                        (contador_id, periodo_id, data_leitura, valor, estado, consumo_kwh, observacao, registado_por)
                     VALUES
                        (:contador, :periodo, :data, :valor, :estado, :consumo, :observacao, :utilizador)',
                    [
                        'contador'   => $contadorAntigoId,
                        'periodo'    => $periodo !== null ? (int) $periodo['id'] : null,
                        'data'       => $dataSubstituicao,
                        'valor'      => $leituraFinal,
                        'estado'     => 'valida',
                        'consumo'    => $consumoFinal,
                        'observacao' => 'Leitura final do contador antigo — substituição (RN-05)',
                        'utilizador' => $utilizadorId,
                    ]
                );

                $leituraFinalId = (int) $pdo->lastInsertId();

                LeituraService::verificarLimite($antigo, $consumoFinal, $leituraFinalId);
            }

            Database::execute(
                "UPDATE contadores
                    SET estado = 'substituido', data_remocao = :data
                  WHERE id = :id",
                ['data' => $dataSubstituicao, 'id' => $contadorAntigoId]
            );

            Database::execute(
                'INSERT INTO contadores
                    (unidade_id, numero_serie, leitura_inicial, data_instalacao, estado, contador_anterior_id)
                 VALUES
                    (:unidade, :serie, :inicial, :instalacao, :estado, :anterior)',
                [
                    'unidade'    => (int) $antigo['unidade_id'],
                    'serie'      => $novaSerie,
                    'inicial'    => $novaLeituraInicial,
                    'instalacao' => $dataSubstituicao,
                    'estado'     => 'ativo',
                    'anterior'   => $contadorAntigoId,
                ]
            );

            $novoId = (int) $pdo->lastInsertId();

            Auth::audit('contador_substituir', 'contadores', $contadorAntigoId, [
                'contador_antigo'   => $contadorAntigoId,
                'contador_novo'     => $novoId,
                'leitura_final'     => $leituraFinal,
                'leitura_inicial'   => $novaLeituraInicial,
                'data_substituicao' => $dataSubstituicao,
            ]);

            $pdo->commit();

            return [
                'contador_novo' => $novoId,
                'leitura_final' => $leituraFinalId,
                'mensagem'      => sprintf(
                    'Contador substituído. Troço antigo: %s; novo contador inicia em %s.',
                    fmt_kwh($consumoFinal),
                    fmt_kwh($novaLeituraInicial)
                ),
            ];
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
