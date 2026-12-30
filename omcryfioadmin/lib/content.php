<?php

/**
 * Pages that show backend data open at once and fetch their center afterwards, so
 * that the menus never wait for the backend.
 *
 * The same page answers both requests: first with the frame (menus, title and a
 * loading message), then, with ?part=content, with the center only. The browser
 * talks to Dolibarr alone, which calls the backend.
 */

require_once __DIR__.'/view.php';

/** True on the second request of a page, the one that fetches its center. */
function omcryfioadmin_is_content_request(): bool
{
	return ($_GET['part'] ?? '') === 'content';
}

/**
 * Sets up the second request. Must be called before Dolibarr is loaded: it prints
 * no menus, and must not renew the token of the page that asks.
 */
function omcryfioadmin_prepare_content_request(): void
{
	if (omcryfioadmin_is_content_request()) {
		define('NOREQUIREMENU', 1);
		define('NOTOKENRENEWAL', 1);
	}
}

/**
 * Prints the frame of a page, which content.js then fills. Ends the request.
 */
function omcryfioadmin_print_frame(string $title, string $picto = 'generic'): never
{
	global $db;

	llxHeader('', $title);
	omcryfioadmin_render('content_frame.html.twig', array(
		'title_bar' => load_fiche_titre($title, '', $picto),
		'script_url' => dol_buildpath('/omcryfioadmin/js/content.js', 1),
	));
	llxFooter();
	$db->close();
	exit;
}

/**
 * Marks the answer as a center. Call before asking the backend.
 */
function omcryfioadmin_start_content(): void
{
	// Dolibarr locks the session until a request ends: release it, so that a click
	// on a menu does not wait for the backend.
	session_write_close();
	header('X-Omcryfio-Content: 1');
	header('Cache-Control: no-store');
}
