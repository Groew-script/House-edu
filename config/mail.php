<?php

// House Edu - Configurações de Mail (SMTP) lidas do ficheiro .env
// ATENÇÃO: não deve ser usada com segredos em texto claro sem controlo.

function houseedu_load_env(string $envPath): array
{
    if (!is_readable($envPath)) {
        return [];
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($lines)) {
        return [];
    }

    $data = [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        $pos = strpos($line, '=');
        if ($pos === false) {
            continue;
        }

        $key = trim(substr($line, 0, $pos));
        $val = trim(substr($line, $pos + 1));

        // remove aspas simples/duplas
        if (
            (str_starts_with($val, '"') && str_ends_with($val, '"')) ||
            (str_starts_with($val, "'") && str_ends_with($val, "'"))
        ) {
            $val = substr($val, 1, -1);
        }

        $data[$key] = $val;
    }

    return $data;
}

function houseedu_mail_config(): array
{
    // 1) tenta .env (raiz do projeto)
    $envFile = __DIR__ . '/../.env';
    $env = houseedu_load_env($envFile);

    // 2) permite override por variáveis do sistema se existirem
    $keys = [
        'APP_ENV',
        'MAIL_HOST',
        'MAIL_PORT',
        'MAIL_USERNAME',
        'MAIL_PASSWORD',
        'MAIL_ENCRYPTION',
        'MAIL_FROM_ADDRESS',
        'MAIL_FROM_NAME',
        'MAIL_DEBUG',
    ];

    foreach ($keys as $k) {
        $sys = getenv($k);
        if ($sys !== false && $sys !== '') {
            $env[$k] = $sys;
        }
    }

    return [
        'app_env' => $env['APP_ENV'] ?? 'production',
        'host' => $env['MAIL_HOST'] ?? '',
        'port' => (int)($env['MAIL_PORT'] ?? 587),
        'username' => $env['MAIL_USERNAME'] ?? '',
        'password' => $env['MAIL_PASSWORD'] ?? '',
        'encryption' => strtolower($env['MAIL_ENCRYPTION'] ?? 'tls'),
        'from_address' => $env['MAIL_FROM_ADDRESS'] ?? 'noreply@houseedu.com',
        'from_name' => $env['MAIL_FROM_NAME'] ?? 'House Edu',
        'debug' => (int)($env['MAIL_DEBUG'] ?? 0),
    ];
}

?>

