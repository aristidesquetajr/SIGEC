<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

if (App\Auth::check()) {
    redirect('/dashboard.php');
}

redirect('/login.php');
