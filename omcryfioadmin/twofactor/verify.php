<?php

/**
 * Code check asked after each sign-in. Every signed-in user may open it, and ask
 * here for a reset when they have no code left.
 */

// Refuse forms without Dolibarr's token. Must be set before Dolibarr is loaded.
define('CSRFCHECK_WITH_TOKEN', 1);

// Load Dolibarr, three folders up from htdocs/custom/omcryfioadmin/twofactor.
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

require_once __DIR__.'/../lib/twofactor.php';
require_once __DIR__.'/../class/omcryfiotwofactor.class.php';

$langs->loadLangs(array('omcryfioadmin@omcryfioadmin'));

if (!isModEnabled('omcryfioadmin')) {
	accessforbidden('Module not enabled');
}

$twoFactor = new OmCryfioTwoFactor($db);
$userId = (int) $user->id;

if (omcryfioadmin_is_verified($user)) {
	omcryfioadmin_redirect(DOL_URL_ROOT.'/index.php');
}
// No app linked yet, so there is no code to ask for.
if (!$twoFactor->isActivated($userId)) {
	omcryfioadmin_redirect(dol_buildpath('/omcryfioadmin/twofactor/setup.php', 1));
}

$pageUrl = dol_buildpath('/omcryfioadmin/twofactor/verify.php', 1);
$action = GETPOST('action', 'aZ09');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'askreset') {
	$twoFactor->requestReset($userId);
	// Redirect so reloading the page does not send the form again.
	omcryfioadmin_redirect($pageUrl);
}

$error = '';
if ($action === 'verify') {
	if ($twoFactor->verify($userId, GETPOST('code', 'alphanohtml'))) {
		omcryfioadmin_mark_verified($user);
		omcryfioadmin_redirect(DOL_URL_ROOT.'/index.php');
	}
	$error = 'OmCryfio2faWrongCode';
}
// The lock message is more useful than "wrong code".
if ($twoFactor->isLocked($userId)) {
	$error = 'OmCryfio2faLocked';
}

$resetRequest = $twoFactor->resetRequestDate($userId);

omcryfioadmin_twofactor_page('twofactor/verify.html.twig', array(
	'error' => $error,
	'action_url' => $pageUrl,
	'reset_requested_on' => $resetRequest !== null ? dol_print_date($resetRequest, 'dayhour', 'tzuserrel') : null,
));
