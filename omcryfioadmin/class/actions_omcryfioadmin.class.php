<?php

require_once __DIR__.'/../lib/twofactor.php';

/**
 * Hooks of the module. Dolibarr finds this class by its file name and calls the
 * method named after each hook. Together they keep a signed-in user on the
 * two-factor pages until a code has been accepted.
 */
class ActionsOmcryfioadmin
{
	/**
	 * Runs once, right after a correct login and password.
	 *
	 * @param array $parameters Extra information from Dolibarr, unused
	 * @param User $object User who just signed in
	 * @param string $action Current action, unused
	 * @param HookManager $hookmanager Caller of the hook, unused
	 * @return int 0 to let Dolibarr carry on
	 */
	public function afterLogin($parameters, &$object, &$action, $hookmanager)
	{
		global $db;

		// A new sign-in always starts unverified.
		omcryfioadmin_forget_verified();
		// Dolibarr commits its login records after this hook, but the redirect stops the script first.
		$db->commit();
		$this->redirectToCodePage();

		return 0;
	}

	/**
	 * Runs on every page of a signed-in user.
	 *
	 * @param array $parameters Extra information from Dolibarr, unused
	 * @param User $object Signed-in user
	 * @param string $action Current action, unused
	 * @param HookManager $hookmanager Caller of the hook, unused
	 * @return int 0 to let Dolibarr carry on
	 */
	public function updateSession($parameters, &$object, &$action, $hookmanager)
	{
		if (!omcryfioadmin_is_verified($object)) {
			$this->redirectToCodePage();
		}

		return 0;
	}

	private function redirectToCodePage(): void
	{
		$codePage = dol_buildpath('/omcryfioadmin/twofactor/verify.php', 1);

		// Pages an unverified user may open. Without them the redirect would loop.
		$allowedPages = array(
			$codePage,
			dol_buildpath('/omcryfioadmin/twofactor/setup.php', 1),
			DOL_URL_ROOT.'/user/logout.php',
		);

		if (!in_array($_SERVER['PHP_SELF'], $allowedPages)) {
			omcryfioadmin_redirect($codePage);
		}
	}
}
