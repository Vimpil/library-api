<?php

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

if (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
}

// Build the test database from the migrations before each run.
@unlink(dirname(__DIR__).'/var/test.db');

passthru(sprintf(
    '%s %s doctrine:migrations:migrate --env=test --no-interaction --quiet',
    escapeshellarg(PHP_BINARY),
    escapeshellarg(dirname(__DIR__).'/bin/console'),
), $status);

if (0 !== $status) {
    exit($status);
}
