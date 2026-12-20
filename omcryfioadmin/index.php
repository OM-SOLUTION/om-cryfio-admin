<?php

/**
 * Home page of the module.
 */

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

require_once __DIR__.'/lib/view.php';

$langs->loadLangs(array('omcryfioadmin@omcryfioadmin'));

if (!isModEnabled('omcryfioadmin')) {
	accessforbidden('Module not enabled');
}
// Either role opens the home page.
if (!$user->hasRight('omcryfioadmin', 'admin') && !$user->hasRight('omcryfioadmin', 'owner')) {
	accessforbidden();
}

llxHeader('', $langs->trans('OmCryfioAdminTitle'));
print load_fiche_titre($langs->trans('OmCryfioAdminTitle'), '', 'generic');
omcryfioadmin_render('home.html.twig');
llxFooter();
$db->close();
