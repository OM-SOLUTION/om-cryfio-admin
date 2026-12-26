<?php

/*
 * Stands in for the backend's registration endpoints. Its key is always the Owner's.
 */

/** Answers in the backend's envelope. */
function reply(int $status, ?array $data = null): void
{
	http_response_code($status);
	header('Content-Type: application/json');
	echo json_encode(array('success' => $status < 400, 'status' => $status, 'data' => $data));
}

$request = $_SERVER['REQUEST_METHOD'].' '.$_SERVER['REQUEST_URI'];
$body = json_decode(file_get_contents('php://input'), true);

if ($request === 'GET /api/v1/admin/whoami') {
	reply(200, array('keyname' => 'owner', 'scopes' => array('REGISTRATION_MANAGE')));
} elseif ($request !== 'PUT /api/v1/admin/registration/invite-code') {
	reply(404);
} elseif (!is_array($body) || !array_key_exists('inviteCode', $body)) {
	reply(400);
} else {
	reply(200, array('mode' => 'INVITE_ONLY', 'inviteCode' => $body['inviteCode'] ?? 'GENERATED_TEST_CODE'));
}
