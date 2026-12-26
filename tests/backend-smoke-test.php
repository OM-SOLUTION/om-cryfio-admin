<?php

/*
 * Runs the backend client against a real backend, with the settings of .env.
 * Use a development backend only.
 */

require_once __DIR__.'/bootstrap.php';

$admin = OmCryfioBackend::forUser(new User('admin'));
$owner = OmCryfioBackend::forUser(new User('owner'));

check('admin key', $admin->whoami()['key_name'] === 'admin');
check('owner key', $owner->whoami()['key_name'] === 'owner');

// Accounts
foreach (array('admin' => $admin, 'owner' => $owner) as $role => $client) {
	$page = $client->listAccounts('', '', 0, 10);
	check($role.' can list accounts', $page['page'] === 0 && $page['size'] === 10);
}

$active = $admin->listAccounts('', 'ACTIVE', 0, 10);
check('active account filter', array_diff(array_column($active['items'], 'status'), array('ACTIVE')) === array());

$accounts = $admin->listAccounts('', '', 0, 10)['items'];
if ($accounts) {
	check('account details', $admin->getAccount($accounts[0]['id'])['id'] === $accounts[0]['id']);
} else {
	echo 'SKIP: account details (no accounts in the backend)'.PHP_EOL;
}

check('unknown account', backendFailure(
	fn () => $admin->getAccount('00000000-0000-0000-0000-000000000000')
) === OmCryfioBackendException::NOT_FOUND);
check('invalid account id refused', isInvalidArgument(fn () => $admin->getAccount('not-a-uuid')));

// Keys: changed only inside this PHP process.
putenv('OMCRYFIO_ADMIN_KEY_ADMIN='.str_repeat('x', 40));
check('invalid key refused', backendFailure(
	fn () => OmCryfioBackend::forUser(new User('admin'))->listAccounts()
) === OmCryfioBackendException::REFUSED);
