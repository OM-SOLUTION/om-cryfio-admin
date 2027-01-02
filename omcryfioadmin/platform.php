<?php

/**
 * Settings of the whole platform, for Owners: the maintenance mode, which closes the
 * application while the platform is worked on, and who can create an account. The
 * backend keeps both and records who changed them.
 */

// Refuse forms without Dolibarr's token. Must be set before Dolibarr is loaded.
define('CSRFCHECK_WITH_TOKEN', 1);

require_once __DIR__.'/lib/content.php';
omcryfioadmin_prepare_content_request();

// Load Dolibarr. The path depends on where the module is installed.
$res = 0;
if (!$res && file_exists('../../main.inc.php')) {
	$res = @include '../../main.inc.php';
}
if (!$res && file_exists('../main.inc.php')) {
	$res = @include '../main.inc.php';
}
if (!$res && !empty($_SERVER['DOCUMENT_ROOT']) && file_exists($_SERVER['DOCUMENT_ROOT'].'/main.inc.php')) {
	$res = @include $_SERVER['DOCUMENT_ROOT'].'/main.inc.php';
}
if (!$res) {
	die('Include of main fails');
}

require_once __DIR__.'/lib/roles.php';
require_once __DIR__.'/lib/view.php';
require_once __DIR__.'/lib/accounts.php'; // For omcryfioadmin_date().
require_once __DIR__.'/lib/platform.php';
require_once __DIR__.'/class/omcryfioapiclient.php';

$langs->loadLangs(array('omcryfioadmin@omcryfioadmin'));

if (!isModEnabled('omcryfioadmin')) {
	accessforbidden('Module not enabled');
}
if (omcryfioadmin_role($user) !== 'owner') {
	accessforbidden();
}

$action = GETPOST('action', 'aZ09');
$pageUrl = dol_buildpath('/omcryfioadmin/platform.php', 1);


/*
 * Actions
 */

// Only a posted form runs an action: a link only asks for the confirmation.
// Dolibarr empties a post whose token is wrong, so nothing runs then.
$confirmed = str_starts_with($action, 'confirm_') ? substr($action, strlen('confirm_')) : '';
$known = array_merge(array('maintenance_on', 'maintenance_off', 'registration_code'), array_keys(OMCRYFIOADMIN_REGISTRATION_ACTIONS));
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($confirmed, $known, true)) {
	try {
		$client = new omcryfioapiclient('owner', $user->login);
		if ($confirmed === 'maintenance_on') {
			// 'nohtml' drops HTML tags and keeps the rest of a sentence, quotes included.
			$text = trim(GETPOST('message', 'nohtml'));
			$client->enableMaintenance($text === '' ? null : $text);
			$message = 'OmCryfioMaintenanceTurnedOn';
		} elseif ($confirmed === 'maintenance_off') {
			$client->disableMaintenance();
			$message = 'OmCryfioMaintenanceTurnedOff';
		} elseif ($confirmed === 'registration_code') {
			// Without a code to set, the backend generates a random one.
			$client->changeInviteCode();
			$message = 'OmCryfioInviteCodeGenerated';
		} else {
			$client->changeRegistrationMode(OMCRYFIOADMIN_REGISTRATION_ACTIONS[$confirmed]);
			$message = 'OmCryfioRegistrationChanged';
		}
		setEventMessages($langs->trans($message), null, 'mesgs');
	} catch (OmCryfioBackendException $exception) {
		setEventMessages($langs->trans($exception->reason), null, 'errors');
	}
	// Redirected so that reloading the page cannot repeat the action.
	header('Location: '.$pageUrl);
	exit;
}


/*
 * View
 */

$title = $langs->trans('OmCryfioPlatformSettings');
if (!omcryfioadmin_is_content_request()) {
	omcryfioadmin_print_frame($title, 'title_setup');
}
omcryfioadmin_start_content();

$maintenance = array();
$registration = array();
$actions = array();
$error = '';
try {
	$client = new omcryfioapiclient('owner', $user->login);
	$state = $client->getMaintenance();
	$settings = $client->getRegistrationSettings();

	$maintenance = array(
		'status' => dolGetStatus($langs->trans($state['enabled'] ? 'OmCryfioMaintenanceOn' : 'OmCryfioMaintenanceOff'), '', '', $state['enabled'] ? 'status8' : 'status4', 5),
		'message' => $state['enabled'] ? (string) ($state['message'] ?? '') : '',
		'actions' => omcryfioadmin_maintenance_actions($state),
	);
	$registration = array(
		'mode' => omcryfioadmin_registration_mode($settings['mode']),
		'code' => $settings['mode'] === 'INVITE_ONLY' ? (string) ($settings['inviteCode'] ?? '') : '',
		'updated' => omcryfioadmin_date($settings['updatedAt'] ?? null),
		'actions' => omcryfioadmin_registration_actions($settings),
	);
	$actions = $maintenance['actions'] + $registration['actions'];
} catch (OmCryfioBackendException $exception) {
	$error = $exception->reason;
}

// A link asking for something the present state does not allow just shows the page.
$confirmation = null;
if (isset($actions[$action])) {
	list($label, $question) = $actions[$action];
	$field = $action === 'maintenance_on' ? array('name' => 'message', 'label' => 'OmCryfioMaintenanceMessage') : null;
	$confirmation = array('action' => 'confirm_'.$action, 'title' => $label, 'question' => $question, 'field' => $field);
}

// Hidden while a confirmation is open: it has its own button and Cancel.
if ($error === '') {
	$maintenance['buttons'] = $confirmation === null ? omcryfioadmin_platform_buttons($maintenance['actions'], $pageUrl) : array();
	$registration['buttons'] = $confirmation === null ? omcryfioadmin_platform_buttons($registration['actions'], $pageUrl) : array();
}

print load_fiche_titre($title, '', 'title_setup');
omcryfioadmin_render('platform.html.twig', array(
	'error' => $error,
	'maintenance' => $maintenance,
	'registration' => $registration,
	'confirmation' => $confirmation,
	'page_url' => $pageUrl,
	'token' => newToken(),
));

$db->close();
