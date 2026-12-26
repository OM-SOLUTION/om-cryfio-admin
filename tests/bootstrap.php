<?php

/*
 * Lets the backend client run without Dolibarr: stands in for the few parts of
 * Dolibarr that it uses.
 */

class User
{
	public $login = 'erp-test';

	/** @var string */
	private $role;

	public function __construct(string $role)
	{
		$this->role = $role;
	}

	public function hasRight(string $module, string $permission): bool
	{
		return $module === 'omcryfioadmin' && $permission === $this->role;
	}
}

function dol_syslog(string $message, int $level = LOG_INFO): void
{
}

require_once __DIR__.'/../omcryfioadmin/class/omcryfiobackend.class.php';

/** Prints PASS, or stops the test. */
function check(string $what, bool $isTrue): void
{
	if (!$isTrue) {
		fwrite(STDERR, 'FAIL: '.$what.PHP_EOL);
		exit(1);
	}
	echo 'PASS: '.$what.PHP_EOL;
}

/** Returns the reason a call to the backend failed, or an empty string if it worked. */
function backendFailure(callable $call): string
{
	try {
		$call();
	} catch (OmCryfioBackendException $exception) {
		return $exception->reason;
	}
	return '';
}

/** Says whether the client refused a value without calling the backend. */
function isInvalidArgument(callable $call): bool
{
	try {
		$call();
	} catch (InvalidArgumentException $exception) {
		return true;
	}
	return false;
}
