<?php

/**
 * List of the OM-Cryfio accounts, searched by email and status. Dolibarr stores
 * no copy of them: every view asks the backend.
 */

require_once __DIR__.'/../lib/content.php';
omcryfioadmin_prepare_content_request();

// Load Dolibarr, three folders up from htdocs/custom/omcryfioadmin/accounts.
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

require_once __DIR__.'/../lib/roles.php';
require_once __DIR__.'/../lib/view.php';
require_once __DIR__.'/../lib/accounts.php';
require_once __DIR__.'/../class/omcryfioapiclient.php';

$langs->loadLangs(array('omcryfioadmin@omcryfioadmin'));

if (!isModEnabled('omcryfioadmin')) {
	accessforbidden('Module not enabled');
}
if (omcryfioadmin_role($user) === '') {
	accessforbidden();
}

$title = $langs->trans('OmCryfioAccounts');
if (!omcryfioadmin_is_content_request()) {
	omcryfioadmin_print_frame($title, 'user');
}
omcryfioadmin_start_content();

// Filters. The "remove filter" button of the list empties them.
$searchEmail = trim(GETPOST('search_email', 'alphanohtml'));
$searchStatus = GETPOST('search_status', 'aZ09');
$removeFilter = GETPOSTISSET('button_removefilter_x');
if ($removeFilter) {
	$searchEmail = '';
	$searchStatus = '';
}
if (!isset(OMCRYFIOADMIN_ACCOUNT_STATUSES[$searchStatus])) {
	$searchStatus = '';
}

// Paging, counted from 0 by Dolibarr and by the backend. The backend gives 100 rows at most.
$limit = GETPOSTINT('limit') > 0 ? GETPOSTINT('limit') : (int) $conf->liste_limit;
$limit = min($limit, 100);
$page = GETPOSTISSET('pageplusone') ? GETPOSTINT('pageplusone') - 1 : GETPOSTINT('page');
// A new search starts on the first page.
if ($page < 0 || $removeFilter || GETPOSTISSET('button_search_x')) {
	$page = 0;
}

$accounts = array();
$total = 0;
$totalPages = 0;
$error = '';
try {
	$client = new omcryfioapiclient(omcryfioadmin_role($user), $user->login);
	$result = $client->listAccounts($searchEmail, $searchStatus !== '' ? $searchStatus : null, $page, $limit);
	$total = (int) ($result['totalItems'] ?? 0);
	$totalPages = (int) ($result['totalPages'] ?? 0);
	foreach ($result['items'] as $item) {
		$accounts[] = array(
			'url' => dol_buildpath('/omcryfioadmin/accounts/card.php', 1).'?id='.urlencode((string) ($item['id'] ?? '')),
			'email' => (string) ($item['email'] ?? ''),
			'status' => omcryfioadmin_account_status((string) ($item['status'] ?? '')),
			'quota' => omcryfioadmin_size((int) ($item['quotaBytes'] ?? 0)),
			'created' => omcryfioadmin_date($item['createdAt'] ?? null),
			'last_login' => omcryfioadmin_date($item['lastLoginAt'] ?? null),
		);
	}
} catch (OmCryfioBackendException $exception) {
	$error = $exception->reason;
}

// Kept by the links that change the page.
$param = '';
if ($searchEmail !== '') {
	$param .= '&search_email='.urlencode($searchEmail);
}
if ($searchStatus !== '') {
	$param .= '&search_status='.urlencode($searchStatus);
}
if ($limit !== (int) $conf->liste_limit) {
	$param .= '&limit='.$limit;
}

$statusOptions = array();
foreach (array_keys(OMCRYFIOADMIN_ACCOUNT_STATUSES) as $status) {
	$statusOptions[$status] = $langs->trans('OmCryfioAccountStatus'.$status);
}

$form = new Form($db);

if ($error !== '') {
	// Without an answer there is no list to show or search: only the title and the reason.
	$titleBar = load_fiche_titre($title, '', 'user');
} else {
	// Dolibarr prints its title and page numbers itself: capture them to place them inside the form.
	ob_start();
	// One row more than the limit tells Dolibarr there is a next page.
	$rowsForPager = $page + 1 < $totalPages ? $limit + 1 : count($accounts);
	print_barre_liste($title, $page, $_SERVER['PHP_SELF'], $param, '', '', '', $rowsForPager, $total, 'user', 0, '', '', $limit);
	$titleBar = ob_get_clean();
}

omcryfioadmin_render('accounts/list.html.twig', array(
	'action_url' => $_SERVER['PHP_SELF'],
	'title_bar' => $titleBar,
	'search_email' => $searchEmail,
	'status_select' => $form->selectarray('search_status', $statusOptions, $searchStatus, 1, 0, 0, '', 0, 0, 0, '', 'maxwidth150'),
	'filter_buttons' => $form->showFilterButtons(),
	'accounts' => $accounts,
	'error' => $error,
));

$db->close();
