<?php

/**
 * What the Platform settings page offers in the present state of the platform.
 *
 * The action functions return, by name: the label of the button, the question to
 * confirm and the button's style.
 */

/** The registration modes of the backend, with the Dolibarr badge of each one. */
const OMCRYFIOADMIN_REGISTRATION_MODES = array(
	'OPEN' => 'status4',
	'INVITE_ONLY' => 'status1',
	'CLOSED' => 'status8',
);

/** The mode that each registration action switches to. */
const OMCRYFIOADMIN_REGISTRATION_ACTIONS = array(
	'registration_open' => 'OPEN',
	'registration_invite' => 'INVITE_ONLY',
	'registration_close' => 'CLOSED',
);

/**
 * Maintenance is either turned on or turned off.
 */
function omcryfioadmin_maintenance_actions(array $maintenance): array
{
	if ($maintenance['enabled']) {
		return array('maintenance_off' => array('OmCryfioMaintenanceTurnOff', 'OmCryfioMaintenanceTurnOffQuestion', 'default'));
	}
	return array('maintenance_on' => array('OmCryfioMaintenanceTurnOn', 'OmCryfioMaintenanceTurnOnQuestion', 'delete'));
}

/**
 * The modes other than the present one, and a new code while the code is in use.
 */
function omcryfioadmin_registration_actions(array $registration): array
{
	// The backend keeps the code when the mode changes, and creates one if there is none.
	$inviteQuestion = empty($registration['inviteCode']) ? 'OmCryfioRegistrationInviteNewCodeQuestion' : 'OmCryfioRegistrationInviteSameCodeQuestion';
	$actions = array(
		'registration_open' => array('OmCryfioRegistrationOpen', 'OmCryfioRegistrationOpenQuestion', 'default'),
		'registration_invite' => array('OmCryfioRegistrationInvite', $inviteQuestion, 'default'),
		'registration_close' => array('OmCryfioRegistrationClose', 'OmCryfioRegistrationCloseQuestion', 'delete'),
	);
	unset($actions[array_search($registration['mode'], OMCRYFIOADMIN_REGISTRATION_ACTIONS, true)]);

	if ($registration['mode'] === 'INVITE_ONLY') {
		$actions['registration_code'] = array('OmCryfioInviteCodeGenerate', 'OmCryfioInviteCodeGenerateQuestion', 'default');
	}
	return $actions;
}

/**
 * Returns the badge of a registration mode, as HTML.
 */
function omcryfioadmin_registration_mode(string $mode): string
{
	global $langs;

	if (!isset(OMCRYFIOADMIN_REGISTRATION_MODES[$mode])) {
		// A mode added to the backend later is shown as it is, escaped.
		return dol_escape_htmltag($mode);
	}
	return dolGetStatus($langs->trans('OmCryfioRegistrationMode'.$mode), '', '', OMCRYFIOADMIN_REGISTRATION_MODES[$mode], 5);
}

/**
 * Returns the buttons of a section, as HTML. Each one only opens its confirmation.
 */
function omcryfioadmin_platform_buttons(array $actions, string $pageUrl): array
{
	global $langs;

	$buttons = array();
	foreach ($actions as $name => [$label, , $style]) {
		$buttons[] = dolGetButtonAction('', $langs->trans($label), $style, $pageUrl.'?action='.$name.'&token='.newToken());
	}
	return $buttons;
}
