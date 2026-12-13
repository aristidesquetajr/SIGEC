<?php

declare(strict_types=1);

use App\Auth;

require __DIR__ . '/bootstrap.php';

if (Auth::check()) {
    redirect('/dashboard.php');
}

$erro = '';
$email = '';

$estadoLogin = $_SESSION['_login'] ?? ['tentativas' => 0, 'bloqueado_ate' => 0];
$agora = time();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $email = mb_strtolower(input('email'));
    $senha = (string) ($_POST['senha'] ?? '');

    if (($estadoLogin['bloqueado_ate'] ?? 0) > $agora) {
        $erro = 'Demasiadas tentativas falhadas. Aguarde ' . (int) (($estadoLogin['bloqueado_ate'] - $agora)) . ' segundo(s).';
    } elseif ($email === '' || $senha === '') {
        $erro = 'Preencha o e-mail e a palavra-passe.';
    } elseif (Auth::attempt($email, $senha)) {
        unset($_SESSION['_login']);
        redirect('/dashboard.php');
    } else {
        $estadoLogin['tentativas'] = (int) ($estadoLogin['tentativas'] ?? 0) + 1;

        if ($estadoLogin['tentativas'] >= 5) {
            $estadoLogin['tentativas'] = 0;
            $estadoLogin['bloqueado_ate'] = $agora + 60;
            $erro = 'Demasiadas tentativas falhadas. Aguarde 60 segundos.';
        } else {
            $erro = 'Credenciais inválidas. Tentativa ' . $estadoLogin['tentativas'] . ' de 5.';
        }

        $_SESSION['_login'] = $estadoLogin;
    }
}
?>
<!doctype html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b1220">
    <title>Entrar — SIGEC</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="login-page">
    <section class="login-art">
        <div class="login-art__brand">
            <span class="brand__mark">S</span>
            <span>
                <strong>SIGEC</strong>
                <small>Energia comunitária</small>
            </span>
        </div>

        <div class="login-art__copy">
            <h1>Consumos claros.<br><em>Custos justos.</em></h1>
            <p>
                Registo de leituras, cálculo verificável de consumos, alertas de anomalias
                e demonstrativos simulados para a instalação solar partilhada da comunidade.
            </p>
            <div class="login-art__points">
                <span class="login-art__point"><b>01</b> Leituras validadas</span>
                <span class="login-art__point"><b>02</b> Troca de contador</span>
                <span class="login-art__point"><b>03</b> Alertas automáticos</span>
                <span class="login-art__point"><b>04</b> Períodos fechados</span>
            </div>
        </div>

        <p class="login-art__point">Projecto académico · Dados fictícios · PHP + MySQL</p>
    </section>

    <section class="login-form-side">
        <div class="login-card">
            <h2>Entrar no SIGEC</h2>
            <p>Acesse com o perfil atribuído à sua função na comunidade.</p>

            <?php if ($erro !== ''): ?>
                <div class="alert alert--erro login-error" role="alert">
                    <span><?= e($erro) ?></span>
                </div>
            <?php elseif (isset($_GET['saiu'])): ?>
                <div class="alert alert--sucesso login-error" role="status">
                    <span>Sessão terminada com sucesso.</span>
                </div>
            <?php endif; ?>

            <form method="post" action="/login.php" data-once>
                <?= csrf_field() ?>

                <div class="field">
                    <label for="email">E-mail</label>
                    <input id="email" name="email" type="email" value="<?= e($email) ?>"
                           placeholder="nome@sigec.ao" autocomplete="username" required autofocus>
                </div>

                <div class="field">
                    <label for="senha">Palavra-passe</label>
                    <input id="senha" name="senha" type="password" placeholder="••••••••"
                           autocomplete="current-password" required>
                </div>

                <button class="btn btn--primary btn--block" type="submit">Entrar</button>
            </form>

            <div class="login-card__foot">
                <p><strong>Contas de demonstração</strong> (dados fictícios):</p>
                <div class="demo-users">
                    <code><b>admin@sigec.ao</b> · Admin@123 · administrador</code>
                    <code><b>tecnico@sigec.ao</b> · Tecnico@123 · técnico</code>
                    <code><b>gestor@sigec.ao</b> · Gestor@123 · gestor</code>
                    <code><b>consumidor@sigec.ao</b> · Consumidor@123 · consumidor</code>
                </div>
            </div>
        </div>
    </section>
</body>
</html>
