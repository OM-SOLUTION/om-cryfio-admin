<?php

/**
 * Settings of the whole platform, for Owners: for now the maintenance mode, which
 * closes the application while the platform is worked on. The backend keeps the
 * state and records who changed it.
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
$confirmed = array('confirm_maintenance_on', 'confirm_maintenance_off');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($action, $confirmed, true)) {
	try {
		$client = new omcryfioapiclient('owner', $user->login);
		if ($action === 'confirm_maintenance_on') {
			// 'nohtml' drops HTML tags and keeps the rest of a sentence, quotes included.
			$text = trim(GETPOST('message', 'nohtml'));
			$client->enableMaintenance($text === '' ? null : $text);
			setEventMessages($langs->trans('OmCryfioMaintenanceTurnedOn'), null, 'mesgs');
		} else {
			$client->disableMaintenance();
			setEventMessages($langs->trans('OmCryfioMaintenanceTurnedOff'), null, 'mesgs');
		}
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

$maintenance = null;
$error = '';
try {
	$client = new omcryfioapiclient('owner', $user->login);
	$maintenance = $client->getMaintenance();
} catch (OmCryfioBackendException $exception) {
	$error = $exception->reason;
}

// The one action that fits the present state: label, question to confirm, button style.
$actions = array();
$status = '';
$message = '';
if ($maintenance !== null && $maintenance['enabled']) {
	$actions['maintenance_off'] = array('OmCryfioMaintenanceTurnOff', 'OmCryfioMaintenanceTurnOffQuestion', 'default');
	$status = dolGetStatus($langs->trans('OmCryfioMaintenanceOn'), '', '', 'status8', 5);
	$message = (string) ($maintenance['message'] ?? '');
} elseif ($maintenance !== null) {
	$actions['maintenance_on'] = array('OmCryfioMaintenanceTurnOn', 'OmCryfioMaintenanceTurnOnQuestion', 'delete');
	$status = dolGetStatus($langs->trans('OmCryfioMaintenanceOff'), '', '', 'status4', 5);
}

$confirmation = null;
if (isset($actions[$action])) {
	list($label, $question) = $actions[$action];
	$field = $action === 'maintenance_on' ? array('name' => 'message', 'label' => 'OmCryfioMaintenanceMessage') : null;
	$confirmation = array('action' => 'confirm_'.$action, 'title' => $label, 'question' => $question, 'field' => $field);
}

// Hidden while a confirmation is open: it has its own button and Cancel.
$buttons = array();
if ($confirmation === null) {
	foreach ($actions as $name => [$label, , $style]) {
		$buttons[] = dolGetButtonAction('', $langs->trans($label), $style, $pageUrl.'?action='.$name.'&token='.newToken());
	}
}

print load_fiche_titre($title, '', 'title_setup');
omcryfioadmin_render('platform.html.twig', array(
	'error' => $error,
	'status' => $status,
	'message' => $message,
	'buttons' => $buttons,
	'confirmation' => $confirmation,
	'page_url' => $pageUrl,
	'token' => newToken(),
));

$db->close();
