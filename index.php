<?php

declare(strict_types=1);

// Redirect root project access to public login (environment-agnostic).
$base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
header('Location: ' . $base . '/login', true, 302);
exit;
