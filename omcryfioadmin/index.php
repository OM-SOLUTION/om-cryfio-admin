<?php

/**
 * Home page of the module.
 */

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
// Either role opens the home page.
if (omcryfioadmin_role($user) === '') {
	accessforbidden();
}

$title = $langs->trans('OmCryfioAdminTitle');
if (!omcryfioadmin_is_content_request()) {
	omcryfioadmin_print_frame($title);
}
omcryfioadmin_start_content();

// Connection test: the backend says which key it sees for this user's role.
$connection = array('key_name' => null, 'scopes' => array(), 'error' => '');
try {
	$client = new omcryfioapiclient(omcryfioadmin_role($user), $user->login);
	$identity = $client->whoami();
	$connection['key_name'] = $identity['keyname'];
	$connection['scopes'] = $identity['scopes'];
} catch (OmCryfioBackendException $exception) {
	$connection['error'] = $exception->reason;
}

print load_fiche_titre($title, '', 'generic');
omcryfioadmin_render('home.html.twig', array(
	'connection' => $connection,
	'status' => $connection['error'] === ''
		? dolGetStatus($langs->trans('OmCryfioBackendConnected'), '', '', 'status4', 5)
		: dolGetStatus($langs->trans('OmCryfioBackendNotConnected'), '', '', 'status8', 5),
));
$db->close();
