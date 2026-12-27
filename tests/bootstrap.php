<?php

/*
 * Lets the backend client run without Dolibarr: stands in for the one Dolibarr
 * function that it uses.
 */

function dol_syslog(string $message, int $level = LOG_INFO): void
{
}

require_once __DIR__.'/../omcryfioadmin/class/omcryfioapiclient.php';
