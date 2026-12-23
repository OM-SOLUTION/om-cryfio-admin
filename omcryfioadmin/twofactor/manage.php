<?php

/**
 * "Two-factor" tab of a user's page. On your own tab: new recovery codes and a new
 * phone. Owners and administrators can also open someone else's tab, and reset it
 * once that user has asked for it.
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

require_once DOL_DOCUMENT_ROOT.'/core/lib/usergroups.lib.php';
require_once DOL_DOCUMENT_ROOT.'/user/class/user.class.php';
require_once __DIR__.'/../lib/twofactor.php';
require_once __DIR__.'/../class/omcryfiotwofactor.class.php';

$langs->loadLangs(array('users', 'omcryfioadmin@omcryfioadmin'));

if (!isModEnabled('omcryfioadmin')) {
	accessforbidden('Module not enabled');
}

// The user whose tab is open. $user is the one looking at it.
$object = new User($db);
$id = GETPOSTINT('id');
if ($id <= 0 || $object->fetch($id) <= 0) {
	accessforbidden();
}

$viewerId = (int) $user->id;
$targetId = (int) $object->id;
$isOwnTab = $targetId === $viewerId;

$managesTwoFactor = omcryfioadmin_manages_twofactor($user);
// Your own tab, or an Owner or administrator looking at someone else's.
if (!$isOwnTab && !$managesTwoFactor) {
	accessforbidden();
}
$twoFactor = new OmCryfioTwoFactor($db);
// Nobody is reset without having asked, whoever is looking.
$resetRequest = $twoFactor->resetRequestDate($targetId);
$canReset = $resetRequest !== null && omcryfioadmin_can_reset($user, $object);

$action = GETPOST('action', 'aZ09');
// Hiding a button is not enough: the request itself is checked.
if (in_array($action, array('newcodes', 'confirm_newcodes', 'newphone', 'confirm_newphone')) && !$isOwnTab) {
	accessforbidden();
}
if (in_array($action, array('reset', 'confirm_reset')) && !$canReset) {
	accessforbidden();
}

$pageUrl = dol_buildpath('/omcryfioadmin/twofactor/manage.php', 1).'?id='.$targetId;
$recoveryCodes = null;

// Only a posted form runs an action: a link can never do it, nor put a code in the address.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($action, array('confirm_newcodes', 'confirm_newphone', 'confirm_reset'))) {
	// The code is always the one of the person clicking, also for a reset.
	$code = GETPOST('code', 'alphanohtml');
	$accepted = false;

	if ($action === 'confirm_newcodes') {
		// Shown right away instead of after a redirect: they are never stored.
		$recoveryCodes = $twoFactor->regenerateRecoveryCodes($viewerId, $code);
		$accepted = $recoveryCodes !== null;
	} elseif ($action === 'confirm_newphone') {
		// A recovery code is enough here, for someone whose old phone is gone.
		$accepted = $twoFactor->verify($viewerId, $code);
		if ($accepted) {
			$twoFactor->reset($viewerId);
			// The reset ends every session of the user. This one asked for it, so it
			// is dated as new and stays.
			$_SESSION['dol_logindate'] = dol_now('gmt');
			// The two-factor gate now holds the user on the setup page until the new phone is linked.
			omcryfioadmin_forget_verified();
			omcryfioadmin_redirect(dol_buildpath('/omcryfioadmin/twofactor/setup.php', 1));
		}
	} elseif ($twoFactor->verify($viewerId, $code, false)) {
		$accepted = true;
		$twoFactor->reset($targetId);
		setEventMessages($langs->trans('OmCryfio2faResetDone'), null, 'mesgs');
		omcryfioadmin_redirect($pageUrl);
	}

	if (!$accepted) {
		$error = $twoFactor->isLocked($viewerId) ? 'OmCryfio2faLocked' : 'OmCryfio2faWrongCode';
		setEventMessages($langs->trans($error), null, 'errors');
		omcryfioadmin_redirect($pageUrl);
	}
}


/*
 * View
 */

llxHeader('', $langs->trans('OmCryfio2faTitle'));

// Used by dol_banner_tab(), which reads it as a global.
$form = new Form($db);

print dol_get_fiche_head(user_prepare_head($object), 'omcryfio2fa', $langs->trans('User'), -1, 'user');

$linkback = '';
if ($user->hasRight('user', 'user', 'read') || $user->admin) {
	$linkback = '<a href="'.DOL_URL_ROOT.'/user/list.php?restore_lastsearch_values=1">'.$langs->trans('BackToList').'</a>';
}
// The arrows to the previous and next user only where their tabs can be opened.
dol_banner_tab($object, 'id', $linkback, $managesTwoFactor ? 1 : 0, 'rowid', 'ref');
// Asks for a code before the action runs. The button is named after the action.
$confirmations = array(
	'newcodes' => array('OmCryfio2faNewCodes', 'OmCryfio2faNewCodesQuestion', 'OmCryfio2faYourCode'),
	'newphone' => array('OmCryfio2faNewPhone', 'OmCryfio2faNewPhoneQuestion', 'OmCryfio2faAnyCode'),
	'reset' => array('OmCryfio2faReset', 'OmCryfio2faResetQuestion', 'OmCryfio2faYourCode'),
);
$confirmation = null;
if (isset($confirmations[$action])) {
	list($title, $question, $codeLabel) = $confirmations[$action];
	$confirmation = array('action' => 'confirm_'.$action, 'title' => $title, 'question' => $question, 'code_label' => $codeLabel);
}

$activationDate = $twoFactor->activationDate($targetId);
$isActivated = $activationDate !== null;

omcryfioadmin_render('twofactor/manage.html.twig', array(
	'confirmation' => $confirmation,
	'page_url' => $pageUrl,
	'token' => newToken(),
	'status' => $isActivated
		? dolGetStatus($langs->trans('OmCryfio2faEnabled'), '', '', 'status4', 5)
		: dolGetStatus($langs->trans('OmCryfio2faNotSetUp'), '', '', 'status0', 5),
	'activated_on' => $isActivated ? dol_print_date($activationDate, 'dayhour', 'tzuserrel') : null,
	'reset_requested_on' => $resetRequest !== null ? dol_print_date($resetRequest, 'dayhour', 'tzuserrel') : null,
	// Explains the missing button to someone who could otherwise reset this user.
	'awaiting_request' => $isActivated && $resetRequest === null && omcryfioadmin_can_reset($user, $object),
	'codes_left' => $twoFactor->countRecoveryCodes($targetId),
	'codes_total' => OmCryfioTwoFactor::RECOVERY_CODE_COUNT,
	'codes' => $recoveryCodes,
));

print dol_get_fiche_end();

$buttons = array();
if ($isOwnTab && $isActivated) {
	$buttons[] = dolGetButtonAction('', $langs->trans('OmCryfio2faNewCodes'), 'default', $pageUrl.'&action=newcodes&token='.newToken());
	$buttons[] = dolGetButtonAction('', $langs->trans('OmCryfio2faNewPhone'), 'default', $pageUrl.'&action=newphone&token='.newToken());
}
if ($canReset && $isActivated) {
	$buttons[] = dolGetButtonAction('', $langs->trans('OmCryfio2faReset'), 'delete', $pageUrl.'&action=reset&token='.newToken());
}
// Hidden while the form is open: it has its own button and Cancel.
if ($confirmation === null) {
	omcryfioadmin_render('tabs_action.html.twig', array('buttons' => $buttons));
}

llxFooter();
$db->close();
