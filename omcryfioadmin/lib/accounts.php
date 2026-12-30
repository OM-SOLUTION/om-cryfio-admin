<?php

/**
 * How the account pages show what the backend sends.
 */

/** The account statuses of the backend, with the Dolibarr badge of each one. */
const OMCRYFIOADMIN_ACCOUNT_STATUSES = array(
	'PENDING_REGISTRATION' => 'status0',
	'ACTIVE' => 'status4',
	'SUSPENDED' => 'status8',
	'DELETION_PENDING' => 'status1',
);

/**
 * The actions the backend allows on an account in its present state, by name:
 * the label of the button, the question to confirm and the button's style.
 */
function omcryfioadmin_account_actions(array $account): array
{
	$status = $account['status'] ?? '';
	$planned = !empty($account['suspendOnReactivation']);
	$actions = array();

	if ($status === 'ACTIVE') {
		$actions['suspend'] = array('OmCryfioSuspend', 'OmCryfioSuspendQuestion', 'delete');
	} elseif ($status === 'DELETION_PENDING' && !$planned) {
		// It only takes effect if the owner cancels the deletion.
		$actions['suspend'] = array('OmCryfioSuspend', 'OmCryfioSuspendLaterQuestion', 'delete');
	} elseif ($status === 'SUSPENDED') {
		$actions['reactivate'] = array('OmCryfioReactivate', 'OmCryfioReactivateQuestion', 'default');
	} elseif ($status === 'DELETION_PENDING') {
		$actions['reactivate'] = array('OmCryfioCancelSuspension', 'OmCryfioCancelSuspensionQuestion', 'default');
	}
	if (!empty($account['activeSessions'])) {
		$actions['signout'] = array('OmCryfioSignOutAll', 'OmCryfioSignOutAllQuestion', 'default');
	}

	return $actions;
}

/**
 * Returns the badge of a status, as HTML.
 */
function omcryfioadmin_account_status(string $status): string
{
	global $langs;

	if (!isset(OMCRYFIOADMIN_ACCOUNT_STATUSES[$status])) {
		// A status added to the backend later is shown as it is, escaped.
		return dol_escape_htmltag($status);
	}
	return dolGetStatus($langs->trans('OmCryfioAccountStatus'.$status), '', '', OMCRYFIOADMIN_ACCOUNT_STATUSES[$status], 5);
}

/**
 * Returns a date of the backend in the user's format and time zone, or '' if it
 * is not set.
 */
function omcryfioadmin_date(?string $date): string
{
	if ($date === null || $date === '') {
		return '';
	}
	// The backend can send nanoseconds, which PHP cannot read.
	$timestamp = strtotime(preg_replace('/\.\d+/', '', $date));
	return $timestamp === false ? '' : dol_print_date($timestamp, 'dayhour', 'tzuserrel');
}

/**
 * Returns a size in the largest unit that keeps it above 1. Dolibarr's
 * dol_print_size() stops at kilobytes, too small for storage quotas.
 */
function omcryfioadmin_size(int $bytes): string
{
	global $langs;

	$units = array('b', 'Kb', 'Mb', 'Gb', 'Tb');
	$value = $bytes;
	$unit = 0;
	while ($value >= 1024 && $unit < count($units) - 1) {
		$value /= 1024;
		$unit++;
	}
	return round($value, 1).' '.$langs->trans($units[$unit]);
}
