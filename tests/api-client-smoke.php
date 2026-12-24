<?php

require_once __DIR__ . '/../omcryfioadmin/class/omcryfioapiclient.php';

function checkWhoami(string $role): void
{
    $client = new omcryfioapiclient($role, 'erp-test');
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


    $admin = new omcryfioapiclient('admin', 'erp-test');
    $owner = new omcryfioapiclient('owner', 'erp-test');

    $settings = $owner->getRegistrationSettings();

    if (!in_array($settings['mode'], array('OPEN', 'INVITE_ONLY', 'CLOSED'), true)) {
        throw new RuntimeException('Unexpected registration mode.');
    }

    echo "PASS: owner can read registration settings", PHP_EOL;
    $currentCode = $settings['inviteCode'] ?? null;

    if ($currentCode !== null && $currentCode !== '') {
        $updated = $owner->changeInviteCode($currentCode);

        if (($updated['inviteCode'] ?? null) !== $currentCode) {
            throw new RuntimeException('The invite code response did not match.');
        }

        echo "PASS: owner can update the invite code", PHP_EOL;
    } else {
        echo "SKIP: invite code update (no existing code)", PHP_EOL;
    }

    try {
        $admin->getRegistrationSettings();
        throw new LogicException('Admin could read registration settings.');
    } catch (RuntimeException $exception) {
        if ($exception->getMessage() !== 'The backend returned HTTP 403.') {
            throw $exception;
        }

        echo "PASS: admin cannot read registration settings", PHP_EOL;
    }

    try {
        $owner->changeRegistrationMode('INVALID');
        throw new LogicException('Invalid registration mode was accepted.');
    } catch (InvalidArgumentException $exception) {
        echo "PASS: invalid registration mode rejected", PHP_EOL;
    }
    // Send the current mode back; this leaves the setting unchanged.
    $updated = $owner->changeRegistrationMode($settings['mode']);

    if (($updated['mode'] ?? null) !== $settings['mode']) {
        throw new RuntimeException('The registration mode response did not match.');
    }

    echo "PASS: owner can send registration mode", PHP_EOL;

    try {
        $admin->changeRegistrationMode($settings['mode']);
        throw new LogicException('Admin could change registration mode.');
    } catch (RuntimeException $exception) {
        if ($exception->getMessage() !== 'The backend returned HTTP 403.') {
            throw $exception;
        }

        echo "PASS: admin cannot change registration mode", PHP_EOL;
    }

    try {
        $owner->changeInviteCode('bad!');
        throw new LogicException('Invalid invite code was accepted.');
    } catch (InvalidArgumentException $exception) {
        echo "PASS: invalid invite code rejected", PHP_EOL;
    }
    foreach (array('admin' => $admin, 'owner' => $owner) as $role => $client) {
        $page = $client->listAccounts(null, null, 0, 10);

        if (($page['page'] ?? null) !== 0 || ($page['size'] ?? null) !== 10) {
            throw new RuntimeException("Unexpected pagination for $role.");
        }

        echo "PASS: $role can list accounts", PHP_EOL;
    }

    $active = $admin->listAccounts(null, 'ACTIVE', 0, 10);

    foreach ($active['items'] as $account) {
        if (($account['status'] ?? null) !== 'ACTIVE') {
            throw new RuntimeException('The status filter returned a non-active account.');
        }
    }

    echo "PASS: active account filter", PHP_EOL;

    $page = $admin->listAccounts(null, null, 0, 10);

    if (count($page['items']) > 0) {
        $accountId = $page['items'][0]['id'];
        $details = $admin->getAccount($accountId);

        if (($details['id'] ?? null) !== $accountId) {
            throw new RuntimeException('The account detail ID does not match.');
        }

        echo "PASS: account details", PHP_EOL;
    } else {
        echo "SKIP: account details (no accounts in the backend)", PHP_EOL;
    }

    try {
        $admin->getAccount('not-a-uuid');
        throw new LogicException('Invalid account ID was accepted.');
    } catch (InvalidArgumentException $exception) {
        echo "PASS: invalid account ID rejected", PHP_EOL;
    }
    // This changes the key only inside this PHP process.
    putenv('OMCRYFIO_API_ADMIN_KEY=' . str_repeat('x', 40));

    try {
        $client = new omcryfioapiclient('admin', 'erp-test');
        $client->whoami();
        throw new LogicException('Invalid key was accepted.');
    } catch (RuntimeException $exception) {
        if ($exception->getMessage() !== 'The backend returned HTTP 403.') {
            throw $exception;
        }

        echo "PASS: invalid key rejected", PHP_EOL;
    }
} catch (Throwable $exception) {
    fwrite(STDERR, 'FAIL: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}

