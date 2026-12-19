<?php

require_once __DIR__.'/../vendor/autoload.php';

function omcryfioadmin_render(string $template, array $context = array()): void
{
	global $langs;

	static $twig = null;
	if ($twig === null) {
		$twig = new \Twig\Environment(
			new \Twig\Loader\FilesystemLoader(__DIR__.'/../templates'),
			array('strict_variables' => true)
		);
		$twig->addFunction(new \Twig\TwigFunction('trans', static fn (string $key): string => $langs->trans($key), array('is_safe' => array('html'))));
	}

	print $twig->render($template, $context);
}
