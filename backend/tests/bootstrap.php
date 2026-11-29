<?php

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

if (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
}

$encryptionSecret = $_ENV['KEY_ENCRYPTION_SECRET'] ?? $_SERVER['KEY_ENCRYPTION_SECRET'] ?? getenv('KEY_ENCRYPTION_SECRET');
if (!\is_string($encryptionSecret) || $encryptionSecret === '') {
    $encryptionSecret = 'dev-key-encryption-secret-change-me';
    $_ENV['KEY_ENCRYPTION_SECRET'] = $encryptionSecret;
    $_SERVER['KEY_ENCRYPTION_SECRET'] = $encryptionSecret;
    putenv('KEY_ENCRYPTION_SECRET='.$encryptionSecret);
}

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}
