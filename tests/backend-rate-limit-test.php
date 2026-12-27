<?php

require_once __DIR__.'/bootstrap.php';

putenv('OMCRYFIO_BACKEND_URL=http://127.0.0.1:8100/api/v1/admin');
putenv('OMCRYFIO_ADMIN_KEY_OWNER='.str_repeat('x', 40));

try {
    $client = OmCryfioBackend::forUser(new User('owner'));
    $client->get('/accounts');

    throw new LogicException('The rate limit was not reported.');
} catch (OmCryfioBackendException $exception) {
    check('rate limit reason', $exception->reason === OmCryfioBackendException::RATE_LIMITED);
    check('HTTP status', $exception->httpStatus === 429);
    check('Retry-After', $exception->retryAfter === '60');
}