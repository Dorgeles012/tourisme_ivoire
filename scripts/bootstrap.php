<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/backend/helpers/env.php';

load_env(dirname(__DIR__) . '/.env');

/** Build the configured PDO connection for CLI scripts. */
function script_database_connection(): PDO
{
    $config = require dirname(__DIR__) . '/backend/config/database.php';

    return new PDO(
        $config['dsn'],
        $config['username'],
        $config['password'],
        $config['options']
    );
}

/** Read a required, non-empty value from an interactive terminal. */
function prompt_required(string $label): string
{
    while (true) {
        fwrite(STDOUT, $label);
        $value = trim((string) fgets(STDIN));
        if ($value !== '') {
            return $value;
        }
        fwrite(STDERR, "Cette valeur est obligatoire.\n");
    }
}

/** Read a password without echoing it when the terminal supports stty. */
function prompt_password(string $label): string
{
    fwrite(STDOUT, $label);
    $canHide = DIRECTORY_SEPARATOR !== '\\' && function_exists('shell_exec');
    if ($canHide) {
        shell_exec('stty -echo 2>/dev/null');
    }
    try {
        $password = rtrim((string) fgets(STDIN), "\r\n");
    } finally {
        if ($canHide) {
            shell_exec('stty echo 2>/dev/null');
            fwrite(STDOUT, "\n");
        }
    }
    return $password;
}
