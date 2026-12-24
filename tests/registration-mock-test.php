<?php

require_once __DIR__.'/../omcryfioadmin/class/omcryfioapiclient.php';

// These values apply only to this test process.
putenv('OMCRYFIO_API_BASE_URL=http://127.0.0.1:8099/api/v1/admin');
putenv('OMCRYFIO_API_OWNER_KEY='.str_repeat('x', 40));

try {
    $client = new omcryfioapiclient('owner', 'erp-test');

    $generated = $client->changeInviteCode();
    if (($generated['inviteCode'] ?? null) !== 'GENERATED_TEST_CODE') {
        throw new RuntimeException('Generated-code request failed.');
    }
    echo "PASS: request to generate an invite code", PHP_EOL;

    $custom = $client->changeInviteCode('TEST_INVITE_42');
    if (($custom['inviteCode'] ?? null) !== 'TEST_INVITE_42') {
        throw new RuntimeException('Custom-code request failed.');
    }
    echo "PASS: request to set an invite code", PHP_EOL;
} catch (Throwable $exception) {
    fwrite(STDERR, 'FAIL: '.$exception->getMessage().PHP_EOL);
    exit(1);
}