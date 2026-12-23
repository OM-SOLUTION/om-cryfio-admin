<?php

/**
 * Returns the user's role: 'owner', 'admin', or '' for neither.
 *
 * Dolibarr keeps the two permissions independent, so this is the one place that
 * says an Owner can do everything an Admin can. Owner is checked first because
 * enabling the module gives Dolibarr administrators both.
 */
function omcryfioadmin_role(User $user): string
{
	if ($user->hasRight('omcryfioadmin', 'owner')) {
		return 'owner';
	}
	if ($user->hasRight('omcryfioadmin', 'admin')) {
		return 'admin';
	}
	return '';
}
