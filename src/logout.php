<?php

declare(strict_types=1);

use App\Auth;

require __DIR__ . '/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_check();
}

Auth::logout();

redirect('/login.php?saiu=1');
