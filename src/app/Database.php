<?php

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;

/**
 * Ligação PDO única (singleton) à base de dados MySQL.
 */
final class Database
{
    private static ?PDO $pdo = null;

    /** @var array<string, string> */
    private static array $config = [];

    /**
     * @param array<string, string> $config
     */
    public static function init(array $config): void
    {
        self::$config = $config;
    }

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $c = self::$config;

        if ($c === []) {
            throw new \RuntimeException('Configuração da base de dados não inicializada.');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $c['host'],
            $c['port'],
            $c['database'],
            $c['charset']
        );

        $tentativas = 0;
        $maxTentativas = 10;

        while (true) {
            try {
                self::$pdo = new PDO($dsn, $c['username'], $c['password'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::ATTR_STRINGIFY_FETCHES  => false,
                ]);

                return self::$pdo;
            } catch (PDOException $e) {
                $tentativas++;

                if ($tentativas >= $maxTentativas) {
                    error_log('SIGEC: falha ao ligar à base de dados: ' . $e->getMessage());
                    throw new \RuntimeException(
                        'Não foi possível ligar à base de dados. Verifique se o serviço "db" está saudável.',
                        0,
                        $e
                    );
                }

                sleep(1);
            }
        }
    }

    /**
     * Executa uma consulta e devolve todas as linhas.
     *
     * @param array<string, mixed> $params
     * @return array<int, array<string, mixed>>
     */
    public static function fetchAll(string $sql, array $params = []): array
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>|null
     */
    public static function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * @param array<string, mixed> $params
     */
    public static function scalar(string $sql, array $params = []): mixed
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchColumn();
    }

    /**
     * @param array<string, mixed> $params
     */
    public static function execute(string $sql, array $params = []): int
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);

        return $stmt->rowCount();
    }
}
