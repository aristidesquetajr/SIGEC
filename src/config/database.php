<?php
/**
 * SIGEC — configuração da base de dados.
 * Os valores vêm das variáveis de ambiente definidas no docker-compose.
 */
return [
    'host'     => getenv('DB_HOST') ?: 'db',
    'port'     => getenv('DB_PORT') ?: '3306',
    'database' => getenv('DB_DATABASE') ?: 'sigec',
    'username' => getenv('DB_USERNAME') ?: 'sigec',
    'password' => getenv('DB_PASSWORD') ?: 'sigec',
    'charset'  => 'utf8mb4',
];
