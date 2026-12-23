<?php

use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

require_once __DIR__.'/../vendor/autoload.php';

/**
 * Prints a Twig template from the templates folder.
 */
function omcryfioadmin_render(string $template, array $context = array()): void
{
	global $langs;

	// Built once per request and reused.
	static $twig = null;
	if ($twig === null) {
		$twig = new Environment(
			new FilesystemLoader(__DIR__.'/../templates'),
			array('strict_variables' => true)
		);

		// Dolibarr already escapes translations, so Twig must not do it again.
		// Only ever pass trans() a language key, never user input.
		$translate = static fn (string $key): string => $langs->trans($key);
		$twig->addFunction(new TwigFunction('trans', $translate, array('is_safe' => array('html'))));
	}

	print $twig->render($template, $context);
}
