<?php

require_once __DIR__.'/../omcryfioadmin/class/omcryfioapiclient.php';

putenv('OMCRYFIO_API_BASE_URL=http://127.0.0.1:8100/api/v1/admin');
putenv('OMCRYFIO_API_OWNER_KEY='.str_repeat('x', 40));

try {
    $client = new omcryfioapiclient('owner', 'erp-test');

    $state = $client->getMaintenance();
    if ($state['enabled'] !== false) {
        throw new RuntimeException('Unexpected maintenance state.');
    }
    echo "PASS: read maintenance", PHP_EOL;

    $client->enableMaintenance('Planned maintenance');
    echo "PASS: send enable request", PHP_EOL;

    $client->disableMaintenance();
    echo "PASS: send disable request", PHP_EOL;
} catch (Throwable $exception) {
    fwrite(STDERR, 'FAIL: '.$exception->getMessage().PHP_EOL);
    exit(1);
}