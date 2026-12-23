<?php

require_once __DIR__.'/../omcryfioadmin/class/omcryfioapiclien.php';

function checkWhoami(string $role): void
{
    $client = new omcryfioapiclien($role, 'erp-test');
    $result = $client->whoami();

    if (($result['keyname'] ?? null) !== $role) {
        throw new RuntimeException("Unexpected key name for $role.");
    }

    if (($result['actingUser'] ?? null) !== 'erp-test') {
        throw new RuntimeException("Unexpected acting user for $role.");
    }

    echo "PASS: $role key", PHP_EOL;
}

try {
    checkWhoami('admin');
    checkWhoami('owner');

    // This changes the key only inside this PHP process.
    putenv('OMCRYFIO_API_ADMIN_KEY='.str_repeat('x', 40));

    try {
        $client = new omcryfioapiclien('admin', 'erp-test');
        $client->whoami();
        throw new LogicException('Invalid key was accepted.');
    } catch (RuntimeException $exception) {
        if ($exception->getMessage() !== 'The backend returned HTTP 403.') {
            throw $exception;
        }

        echo "PASS: invalid key rejected", PHP_EOL;
    }
} catch (Throwable $exception) {
    fwrite(STDERR, 'FAIL: '.$exception->getMessage().PHP_EOL);
    exit(1);
}