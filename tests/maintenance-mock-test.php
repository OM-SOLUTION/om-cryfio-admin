<?php

/*
 * Tests the maintenance requests against maintenance-mock.php.
 */

require_once __DIR__.'/bootstrap.php';

// These values apply only to this test process.
putenv('OMCRYFIO_BACKEND_URL=http://127.0.0.1:8100');
putenv('OMCRYFIO_ADMIN_KEY_OWNER='.str_repeat('x', 40));
putenv('OMCRYFIO_ADMIN_KEY_ADMIN='.str_repeat('x', 40));

$owner = OmCryfioBackend::forUser(new User('owner'));
check('read maintenance', $owner->getMaintenance()['enabled'] === false);
check('request to enable maintenance', backendFailure(fn () => $owner->enableMaintenance('Planned maintenance')) === '');
check('request to disable maintenance', backendFailure(fn () => $owner->disableMaintenance()) === '');

// The mock answers with the Owner's key, as if the two keys were swapped.
check('swapped keys stop a change', backendFailure(
	fn () => OmCryfioBackend::forUser(new User('admin'))->enableMaintenance('Planned maintenance')
) === OmCryfioBackendException::WRONG_KEY);
