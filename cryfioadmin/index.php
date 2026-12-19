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

$langs->loadLangs(array('cryfioadmin@cryfioadmin'));

if (!isModEnabled('cryfioadmin')) {
    accessforbidden('Module not enabled');
}
if (!$user->hasRight('cryfioadmin', 'read')) {
    accessforbidden();
}

llxHeader('', $langs->trans('CryfioAdminTitle'));
print load_fiche_titre($langs->trans('CryfioAdminTitle'), '', 'generic');
cryfioadmin_render('home.html.twig');
llxFooter();
$db->close();
