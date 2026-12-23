<?php

/**
 * Session and page helpers shared by the two-factor pages and hooks.
 */

require_once __DIR__.'/roles.php';
require_once __DIR__.'/view.php';

/** Session entry holding the id of the user who passed the code check. */
const OMCRYFIOADMIN_2FA_SESSION_KEY = 'omcryfio_2fa_user';

function omcryfioadmin_is_verified(User $user): bool
{
	return !empty($_SESSION[OMCRYFIOADMIN_2FA_SESSION_KEY]) && $_SESSION[OMCRYFIOADMIN_2FA_SESSION_KEY] == $user->id;
}

function omcryfioadmin_mark_verified(User $user): void
{
	// A new session id once access is granted, so an id obtained earlier is useless.
	session_regenerate_id(true);
	$_SESSION[OMCRYFIOADMIN_2FA_SESSION_KEY] = $user->id;
}

function omcryfioadmin_forget_verified(): void
{
	unset($_SESSION[OMCRYFIOADMIN_2FA_SESSION_KEY]);
}

/**
 * Whether $user may open other users' two-factor tabs: Owners and Dolibarr
 * administrators only.
 */
function omcryfioadmin_manages_twofactor(User $user): bool
{
	return $user->admin || omcryfioadmin_role($user) === 'owner';
}

/**
 * Whether $user may reset the two-factor authentication of $target. Nobody resets
 * their own. An Owner cannot reset a Dolibarr administrator, who has more power:
 * together with the password, the reset would hand over that account.
 */
function omcryfioadmin_can_reset(User $user, User $target): bool
{
	if ($user->id == $target->id || !omcryfioadmin_manages_twofactor($user)) {
		return false;
	}

	return $user->admin || !$target->admin;
}

function omcryfioadmin_redirect(string $url): void
{
	header('Location: '.$url);
	// Without this the protected page would still run after the redirect.
	exit;
}

/**
 * Prints a full two-factor page, built like Dolibarr's login screen. There are no
 * menus because every link in them would only lead back here.
 */
function omcryfioadmin_twofactor_page(string $template, array $context = array()): void
{
	global $db, $langs;

	require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';

	// The login screen's background uses the colour of the top menu.
	$headerColor = implode(',', colorStringToArray(getDolGlobalString('THEME_ELDY_TOPMENU_BACK1', '60,70,100')));

	// Dolibarr prints the <head>; the template prints the body.
	top_htmlhead('', $langs->trans('OmCryfio2faTitle'), 0, 0, array(), array(), 1);
	// "+" keeps what the caller passed and only fills in what is missing.
	omcryfioadmin_render($template, $context + array(
		'error' => '',
		'header_color' => $headerColor,
		'token' => newToken(),
		'logout_url' => DOL_URL_ROOT.'/user/logout.php?token='.newToken(),
	));
	print '</html>';
	$db->close();
}
