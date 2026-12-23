<?php

/**
 * First-time setup: shows the QR code, checks the first code from the app, then
 * shows the recovery codes once. Every signed-in user may open it.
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
$userId = $user->id;

// Nothing to set up if the code check is already passed.
if (omcryfioadmin_is_verified($user)) {
	omcryfioadmin_redirect(DOL_URL_ROOT.'/index.php');
}
// Otherwise someone knowing only the password could link their own phone.
if ($twoFactor->isActivated($userId)) {
	omcryfioadmin_redirect(dol_buildpath('/omcryfioadmin/twofactor/verify.php', 1));
}

$error = '';
if (GETPOST('action', 'aZ09') === 'activate') {
	$recoveryCodes = $twoFactor->activate($userId, GETPOST('code'));
	if ($recoveryCodes !== null) {
		omcryfioadmin_mark_verified($user);
		omcryfioadmin_twofactor_page('twofactor/recovery_codes.html.twig', array(
			'codes' => $recoveryCodes,
			'continue_url' => DOL_URL_ROOT.'/index.php',
		));
		exit;
	}
	$error = 'OmCryfio2faWrongCode';
}
// The lock message is more useful than "wrong code".
if ($twoFactor->isLocked($userId)) {
	$error = 'OmCryfio2faLocked';
}

omcryfioadmin_twofactor_page('twofactor/setup.html.twig', $twoFactor->startEnrolment($user) + array(
	'error' => $error,
	'action_url' => dol_buildpath('/omcryfioadmin/twofactor/setup.php', 1),
));
