<?php

declare(strict_types=1);

use App\Auth;

/**
 * Funções utilitárias partilhadas por todas as páginas.
 */

function e(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return;
    }

    $token = (string) ($_POST['_csrf'] ?? '');

    if ($token === '' || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('Sessão expirada ou pedido inválido. Recarregue a página e tente novamente.');
    }
}

/**
 * @param 'sucesso'|'erro'|'info'|'aviso' $tipo
 */
function flash(string $tipo, string $mensagem): void
{
    $_SESSION['_flash'][] = ['tipo' => $tipo, 'mensagem' => $mensagem];
}

/**
 * @return array<int, array{tipo: string, mensagem: string}>
 */
function flashes(): array
{
    $lista = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);

    return is_array($lista) ? $lista : [];
}

function redirect(string $destino): never
{
    header('Location: ' . $destino);
    exit;
}

function input(string $chave, string $padrao = ''): string
{
    $valor = $_POST[$chave] ?? $_GET[$chave] ?? $padrao;

    return is_string($valor) ? trim($valor) : $padrao;
}

function input_int(string $chave, int $padrao = 0): int
{
    $valor = $_POST[$chave] ?? $_GET[$chave] ?? $padrao;

    return is_numeric($valor) ? (int) $valor : $padrao;
}

function input_float(string $chave, float $padrao = 0.0): float
{
    $valor = $_POST[$chave] ?? $_GET[$chave] ?? $padrao;

    if (!is_string($valor) && !is_numeric($valor)) {
        return $padrao;
    }

    return (float) str_replace(',', '.', (string) $valor);
}

function data_valida(string $data): bool
{
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $data);

    return $dt !== false && $dt->format('Y-m-d') === $data;
}

function fmt_numero(mixed $valor, int $decimais = 2): string
{
    return number_format((float) $valor, $decimais, ',', '.');
}

function fmt_kwh(mixed $valor): string
{
    return fmt_numero($valor, 2) . ' kWh';
}

function fmt_kz(mixed $valor): string
{
    return fmt_numero($valor, 2) . ' Kz';
}

function fmt_data(?string $data): string
{
    if ($data === null || $data === '') {
        return '—';
    }

    $ts = strtotime($data);

    return $ts === false ? e($data) : date('d/m/Y', $ts);
}

function fmt_data_hora(?string $data): string
{
    if ($data === null || $data === '') {
        return '—';
    }

    $ts = strtotime($data);

    return $ts === false ? e($data) : date('d/m/Y H:i', $ts);
}

function slug_estado(string $estado): string
{
    return preg_replace('/[^a-z0-9_]+/', '-', strtolower($estado)) ?? 'neutro';
}

function rotulo(string $valor): string
{
    $mapa = [
        'administrador'     => 'Administrador',
        'tecnico'           => 'Técnico',
        'gestor'            => 'Gestor financeiro',
        'consumidor'        => 'Consumidor',
        'aberto'            => 'Aberto',
        'em_revisao'        => 'Em revisão',
        'fechado'           => 'Fechado',
        'registada'         => 'Registada',
        'valida'            => 'Válida',
        'anomala'           => 'Anómala',
        'corrigida'         => 'Corrigida',
        'ativo'             => 'Activo',
        'substituido'       => 'Substituído',
        'operacional'       => 'Operacional',
        'avariado'          => 'Avariado',
        'manutencao'        => 'Em manutenção',
        'inativo'           => 'Inactivo',
        'aberta'            => 'Aberta',
        'em_curso'          => 'Em curso',
        'concluida'         => 'Concluída',
        'preventiva'        => 'Preventiva',
        'corretiva'         => 'Correctiva',
        'leitura_incoerente'=> 'Leitura incoerente',
        'consumo_negativo'  => 'Consumo negativo',
        'consumo_excessivo' => 'Consumo excessivo',
        'falha_producao'    => 'Falha de produção',
        'baixa'             => 'Baixa',
        'media'             => 'Média',
        'alta'              => 'Alta',
        'painel'            => 'Painel',
        'inversor'          => 'Inversor',
        'bateria'           => 'Bateria',
        'outro'             => 'Outro',
        'solar'             => 'Solar',
    ];

    return $mapa[$valor] ?? ucfirst(str_replace('_', ' ', $valor));
}

/**
 * Devolve o HTML de um badge colorido para um estado.
 */
function badge(string $valor, ?string $tom = null): string
{
    $tom = $tom ?? tom_estado($valor);

    return '<span class="badge badge--' . e($tom) . '">' . e(rotulo($valor)) . '</span>';
}

function tom_estado(string $estado): string
{
    return match ($estado) {
        'ativo', 'valida', 'operacional', 'concluida', 'fechado', 'resolvido' => 'sucesso',
        'aberto', 'registada', 'aberta', 'baixa'                            => 'info',
        'em_revisao', 'em_curso', 'manutencao', 'media'                     => 'aviso',
        'anomala', 'avariado', 'alta'                                       => 'perigo',
        'substituido', 'corrigida', 'inativo'                               => 'neutro',
        default                                                             => 'neutro',
    };
}

/**
 * Devolve o primeiro dia do mês corrente e o último dia.
 *
 * @return array{0: string, 1: string}
 */
function mes_corrente(): array
{
    return [date('Y-m-01'), date('Y-m-t')];
}

function utilizador_atual(): ?array
{
    return Auth::user();
}
