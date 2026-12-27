<?php

// Vercel terminates TLS before forwarding the request to PHP.
if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? null) === 'https') {
    $_SERVER['HTTPS'] = 'on';
}

$temporaryPath = sys_get_temp_dir() . '/alka-tech';

if (! is_dir($temporaryPath) && ! mkdir($temporaryPath, 0700, true) && ! is_dir($temporaryPath)) {
    throw new RuntimeException('Unable to create Laravel temporary directory.');
}

foreach ([
    'APP_PACKAGES_CACHE' => $temporaryPath . '/packages.php',
    'APP_SERVICES_CACHE' => $temporaryPath . '/services.php',
    'VIEW_COMPILED_PATH' => $temporaryPath,
    'LOG_CHANNEL' => 'stderr',
] as $name => $value) {
    $_ENV[$name] ??= $_SERVER[$name] ?? (getenv($name) ?: $value);
}

require __DIR__ . '/../public/index.php';
