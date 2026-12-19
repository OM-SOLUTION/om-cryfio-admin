<?php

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

require_once __DIR__ . '/lib/view.php';

$langs->loadLangs(array('omcryfioadmin@omcryfioadmin'));

if (!isModEnabled('omcryfioadmin')) {
    accessforbidden('Module not enabled');
}
if (!$user->hasRight('omcryfioadmin', 'read')) {
    accessforbidden();
}

llxHeader('', $langs->trans('OmCryfioAdminTitle'));
print load_fiche_titre($langs->trans('OmCryfioAdminTitle'), '', 'generic');
omcryfioadmin_render('home.html.twig');
llxFooter();
$db->close();
