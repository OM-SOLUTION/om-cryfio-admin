<?php

/*
 * Tests the requests that change the invite code, against registration-mock.php.
 */

require_once __DIR__.'/bootstrap.php';

// These values apply only to this test process.
putenv('OMCRYFIO_BACKEND_URL=http://127.0.0.1:8099');
putenv('OMCRYFIO_ADMIN_KEY_OWNER='.str_repeat('x', 40));
putenv('OMCRYFIO_ADMIN_KEY_ADMIN='.str_repeat('x', 40));

$owner = OmCryfioBackend::forUser(new User('owner'));
check('request to generate an invite code', $owner->changeInviteCode()['inviteCode'] === 'GENERATED_TEST_CODE');
check('request to set an invite code', $owner->changeInviteCode('TEST_INVITE_42')['inviteCode'] === 'TEST_INVITE_42');

// The mock answers with the Owner's key, as if the two keys were swapped.
check('swapped keys stop a change', backendFailure(
	fn () => OmCryfioBackend::forUser(new User('admin'))->changeInviteCode()
) === OmCryfioBackendException::WRONG_KEY);
