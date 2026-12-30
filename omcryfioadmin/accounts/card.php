<?php

/**
 * One OM-Cryfio account: its owner, status, storage and signed-in devices.
 * The backend sends nothing about the files themselves.
 */

require_once __DIR__.'/../lib/content.php';
omcryfioadmin_prepare_content_request();

// Load Dolibarr, three folders up from htdocs/custom/omcryfioadmin/accounts.
$res = 0;
if (!$res && file_exists('../../../main.inc.php')) {
	$res = @include '../../../main.inc.php';
}
if (!$res && !empty($_SERVER['DOCUMENT_ROOT']) && file_exists($_SERVER['DOCUMENT_ROOT'].'/main.inc.php')) {
	$res = @include $_SERVER['DOCUMENT_ROOT'].'/main.inc.php';
}
if (!$res) {
	die('Include of main fails');
}

require_once __DIR__.'/../lib/roles.php';
require_once __DIR__.'/../lib/view.php';
require_once __DIR__.'/../lib/accounts.php';
require_once __DIR__.'/../class/omcryfioapiclient.php';

// "companies" holds the names' labels. The center is built without menus, which would otherwise load it.
$langs->loadLangs(array('companies', 'omcryfioadmin@omcryfioadmin'));

if (!isModEnabled('omcryfioadmin')) {
	accessforbidden('Module not enabled');
}
if (omcryfioadmin_role($user) === '') {
	accessforbidden();
}

if (!omcryfioadmin_is_content_request()) {
	omcryfioadmin_print_frame($langs->trans('OmCryfioAccount'), 'user');
}
omcryfioadmin_start_content();

$id = GETPOST('id', 'aZ09');

$account = null;
$error = '';
$connected = false;
try {
	$client = new omcryfioapiclient(omcryfioadmin_role($user), $user->login);
	// Checked first, so that a wrong backend address is not reported as a missing account.
	$client->whoami();
	$connected = true;
	$account = $client->getAccount($id);
} catch (InvalidArgumentException $exception) {
	// The address of the page holds something that is not an account id.
	$error = 'OmCryfioAccountNotFound';
} catch (OmCryfioBackendException $exception) {
	$error = $connected && $exception->httpStatus === 404 ? 'OmCryfioAccountNotFound' : $exception->reason;
}

$title = $langs->trans('OmCryfioAccount');
$status = '';
$details = array();
$storage = array();
$sessions = array();
if ($account !== null) {
	$title = (string) ($account['email'] ?? $title);
	$status = omcryfioadmin_account_status((string) ($account['status'] ?? ''));

	// Plain text: Twig escapes it, which keeps names exactly as their owner wrote them.
	$details = array(
		'OmCryfioAccountUsername' => (string) ($account['username'] ?? ''),
		'Firstname' => (string) ($account['firstName'] ?? ''),
		'Lastname' => (string) ($account['lastName'] ?? ''),
		'OmCryfioAccountCreated' => omcryfioadmin_date($account['createdAt'] ?? null),
		'OmCryfioAccountEmailVerified' => omcryfioadmin_date($account['emailVerifiedAt'] ?? null),
		'OmCryfioAccountActivated' => omcryfioadmin_date($account['activatedAt'] ?? null),
		'OmCryfioAccountLastLogin' => omcryfioadmin_date($account['lastLoginAt'] ?? null),
	);
	// Shown only for an account that is being deleted.
	if (!empty($account['deletionRequestedAt'])) {
		$details['OmCryfioAccountDeletionRequested'] = omcryfioadmin_date($account['deletionRequestedAt']);
	}
	if (!empty($account['purgeScheduledAt'])) {
		$details['OmCryfioAccountPurgeScheduled'] = omcryfioadmin_date($account['purgeScheduledAt']);
	}

	$storage = array(
		'OmCryfioAccountUsed' => omcryfioadmin_size((int) ($account['usedBytes'] ?? 0)),
		'OmCryfioAccountQuota' => omcryfioadmin_size((int) ($account['quotaBytes'] ?? 0)),
	);

	foreach ($account['activeSessions'] ?? array() as $session) {
		$sessions[] = array(
			'device' => (string) ($session['deviceName'] ?? ''),
			'created' => omcryfioadmin_date($session['createdAt'] ?? null),
			'last_activity' => omcryfioadmin_date($session['lastActivityAt'] ?? null),
			'expires' => omcryfioadmin_date($session['expiresAt'] ?? null),
		);
	}
}

$backLink = '<a href="'.dol_buildpath('/omcryfioadmin/accounts/list.php', 1).'">'.$langs->trans('BackToList').'</a>';
print load_fiche_titre(dol_escape_htmltag($title), $backLink, 'user');

omcryfioadmin_render('accounts/card.html.twig', array(
	'error' => $error,
	'status' => $status,
	'details' => $details,
	'storage' => $storage,
	'sessions' => $sessions,
	'suspension_pending' => !empty($account['suspendOnReactivation']),
));

$db->close();
