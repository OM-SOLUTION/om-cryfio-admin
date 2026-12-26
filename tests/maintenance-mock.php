<?php

/*
 * Stands in for the backend's maintenance endpoints. Its key is always the Owner's.
 */

/** Answers in the backend's envelope. */
function reply(int $status, ?array $data = null): void
{
	http_response_code($status);
	header('Content-Type: application/json');
	echo json_encode(array('success' => $status < 400, 'status' => $status, 'data' => $data));
}

$request = $_SERVER['REQUEST_METHOD'].' '.$_SERVER['REQUEST_URI'];

if ($request === 'GET /api/v1/admin/whoami') {
	reply(200, array('keyname' => 'owner', 'scopes' => array('OPS_MAINTENANCE')));
} elseif ($request === 'GET /api/v1/admin/maintenance') {
	reply(200, array('enabled' => false, 'message' => null));
} elseif ($request === 'POST /api/v1/admin/maintenance') {
	$body = json_decode(file_get_contents('php://input'), true);
	reply(($body['message'] ?? null) === 'Planned maintenance' ? 200 : 400);
} elseif ($request === 'DELETE /api/v1/admin/maintenance') {
	reply(200);
} else {
	reply(404);
}
