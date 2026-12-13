<?php

declare(strict_types=1);

namespace App;

/**
 * Autenticação, sessão, autorização por perfil e auditoria.
 */
final class Auth
{
    /** @var array<string, mixed>|null */
    private static ?array $cache = null;

    /**
     * Tenta autenticar um utilizador activo.
     */
    public static function attempt(string $email, string $senha): bool
    {
        $email = mb_strtolower(trim($email));

        $utilizador = Database::fetchOne(
            'SELECT * FROM utilizadores WHERE email = :email AND ativo = 1 LIMIT 1',
            ['email' => $email]
        );

        if ($utilizador === null || !password_verify($senha, (string) $utilizador['senha_hash'])) {
            return false;
        }

        // Prevenir fixação de sessão.
        session_regenerate_id(true);
        $_SESSION['utilizador_id'] = (int) $utilizador['id'];
        self::$cache = null;

        Database::execute(
            'UPDATE utilizadores SET ultimo_acesso = NOW() WHERE id = :id',
            ['id' => (int) $utilizador['id']]
        );

        self::audit('login', 'utilizadores', (int) $utilizador['id']);

        return true;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $id = (int) ($_SESSION['utilizador_id'] ?? 0);

        if ($id <= 0) {
            return null;
        }

        $utilizador = Database::fetchOne(
            'SELECT u.*, un.codigo AS unidade_codigo, un.designacao AS unidade_designacao
               FROM utilizadores u
               LEFT JOIN unidades un ON un.id = u.unidade_id
              WHERE u.id = :id
              LIMIT 1',
            ['id' => $id]
        );

        if ($utilizador === null || (int) $utilizador['ativo'] !== 1) {
            self::logout(false);

            return null;
        }

        self::$cache = $utilizador;

        return $utilizador;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): int
    {
        return (int) (self::user()['id'] ?? 0);
    }

    public static function perfil(): string
    {
        return (string) (self::user()['perfil'] ?? '');
    }

    public static function is(string ...$perfis): bool
    {
        $perfil = self::perfil();

        return $perfil !== '' && in_array($perfil, $perfis, true);
    }

    public static function requireLogin(): void
    {
        if (self::check()) {
            return;
        }

        flash('aviso', 'Inicie sessão para continuar.');
        redirect('/login.php');
    }

    /**
     * @param list<string> $perfis
     */
    public static function requireRole(array $perfis): void
    {
        self::requireLogin();

        if (!self::is(...$perfis)) {
            flash('erro', 'Não tem permissão para acessar esta área.');
            redirect('/dashboard.php');
        }
    }

    public static function logout(bool $auditar = true): void
    {
        if ($auditar && isset($_SESSION['utilizador_id'])) {
            self::audit('logout', 'utilizadores', (int) $_SESSION['utilizador_id']);
        }

        $_SESSION = [];
        self::$cache = null;

        if (ini_get('session.use_cookies')) {
            $parametros = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                [
                    'expires'  => time() - 42000,
                    'path'     => $parametros['path'],
                    'domain'   => $parametros['domain'],
                    'secure'   => (bool) $parametros['secure'],
                    'httponly' => (bool) $parametros['httponly'],
                    'samesite' => $parametros['samesite'] ?? 'Lax',
                ]
            );
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    /**
     * Regista uma acção na auditoria. Falhas de auditoria não interrompem o fluxo.
     *
     * @param array<string, mixed>|string|null $detalhe
     */
    public static function audit(
        string $acao,
        string $entidade,
        ?int $entidadeId = null,
        array|string|null $detalhe = null
    ): void {
        try {
            $utilizadorId = (int) ($_SESSION['utilizador_id'] ?? 0);

            if (is_array($detalhe)) {
                $detalhe = json_encode($detalhe, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }

            Database::execute(
                'INSERT INTO auditoria (utilizador_id, acao, entidade, entidade_id, detalhe, ip)
                 VALUES (:utilizador_id, :acao, :entidade, :entidade_id, :detalhe, :ip)',
                [
                    'utilizador_id' => $utilizadorId > 0 ? $utilizadorId : null,
                    'acao'          => $acao,
                    'entidade'      => $entidade,
                    'entidade_id'   => $entidadeId,
                    'detalhe'       => $detalhe,
                    'ip'            => $_SERVER['REMOTE_ADDR'] ?? null,
                ]
            );
        } catch (\Throwable $e) {
            error_log('SIGEC: falha ao registar auditoria — ' . $e->getMessage());
        }
    }
}
