<?php

require_once __DIR__.'/bootstrap.php';

putenv('OMCRYFIO_BACKEND_URL=http://127.0.0.1:8100/api/v1/admin');
putenv('OMCRYFIO_ADMIN_KEY_OWNER='.str_repeat('x', 40));

try {
    $client = new omcryfioapiclient('owner', 'erp-test');
    $client->listAccounts();

    throw new LogicException('The rate limit was not reported.');
} catch (OmCryfioBackendException $exception) {
    if (
        $exception->reason !== OmCryfioBackendException::RATE_LIMITED
        || $exception->httpStatus !== 429
        || $exception->retryAfter !== '60'
    ) {
        fwrite(STDERR, 'FAIL: '.$exception->getMessage().PHP_EOL);
        exit(1);
    }
    echo "PASS: rate limit reported with its waiting time", PHP_EOL;
}
