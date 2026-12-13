<?php

declare(strict_types=1);

use App\Auth;
use App\Database;

require __DIR__ . '/../bootstrap.php';

Auth::requireLogin();
csrf_check();

$user = Auth::user();
$actual = (string) ($_POST['actual'] ?? '');
$nova = (string) ($_POST['nova'] ?? '');
$confirmacao = (string) ($_POST['confirmacao'] ?? '');

try {
    if ($actual === '' || $nova === '' || $confirmacao === '') {
        throw new RuntimeException('Preencha todos os campos.');
    }

    if (!password_verify($actual, (string) $user['senha_hash'])) {
        throw new RuntimeException('A palavra-passe actual está incorrecta.');
    }

    if (mb_strlen($nova) < 8) {
        throw new RuntimeException('A nova palavra-passe deve ter pelo menos 8 caracteres.');
    }

    if ($nova !== $confirmacao) {
        throw new RuntimeException('A confirmação não corresponde à nova palavra-passe.');
    }

    if (password_verify($nova, (string) $user['senha_hash'])) {
        throw new RuntimeException('A nova palavra-passe tem de ser diferente da actual.');
    }

    Database::execute(
        'UPDATE utilizadores SET senha_hash = :hash WHERE id = :id',
        ['hash' => password_hash($nova, PASSWORD_BCRYPT), 'id' => Auth::id()]
    );

    Auth::audit('perfil_senha', 'utilizadores', Auth::id());
    flash('sucesso', 'Palavra-passe alterada com sucesso.');
} catch (Throwable $e) {
    flash('erro', $e->getMessage());
}

redirect('/perfil.php');
