<?php

/*
 * Runs the backend client against a real backend, with the settings of README
 * step 9. It only reads. Use a development backend.
 */

require_once __DIR__ . '/bootstrap.php';

foreach (array('admin', 'owner') as $role) {
    $client = OmCryfioBackend::forUser(new User($role));
    check($role . ' key', $client->whoami()['key_name'] === $role);
}

// From here the keys are changed, only inside this PHP process.
$localConfig = Dotenv\Dotenv::createArrayBacked(dirname(__DIR__))->safeLoad();

$ownerKey = getenv('OMCRYFIO_ADMIN_KEY_OWNER');
if ($ownerKey === false) {
    $ownerKey = $localConfig['OMCRYFIO_ADMIN_KEY_OWNER'] ?? '';
}

$adminKey = getenv('OMCRYFIO_ADMIN_KEY_ADMIN');
if ($adminKey === false) {
    $adminKey = $localConfig['OMCRYFIO_ADMIN_KEY_ADMIN'] ?? '';
}

putenv('OMCRYFIO_ADMIN_KEY_OWNER=' . $adminKey);
putenv('OMCRYFIO_ADMIN_KEY_ADMIN=' . $ownerKey);
foreach (array('admin', 'owner') as $role) {
    // Not whoami(): any other call must be stopped by the key check too.
    check('swapped keys stopped for ' . $role, backendFailure(
            fn() => OmCryfioBackend::forUser(new User($role))->get('/accounts')
        ) === OmCryfioBackendException::WRONG_KEY);
}

putenv('OMCRYFIO_ADMIN_KEY_ADMIN=' . str_repeat('x', 40));
check('invalid key refused', backendFailure(
        fn() => OmCryfioBackend::forUser(new User('admin'))->whoami()
    ) === OmCryfioBackendException::REFUSED);
