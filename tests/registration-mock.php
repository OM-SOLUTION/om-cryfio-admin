<?php


header('Content-Type: application/json');

$body = json_decode(file_get_contents('php://input'), true);

if (
    $_SERVER['REQUEST_METHOD'] !== 'PUT'
    || $_SERVER['REQUEST_URI'] !== '/api/v1/admin/registration/invite-code'
    || !is_array($body)
    || !array_key_exists('inviteCode', $body)
) {
    http_response_code(400);
    echo json_encode(array('success' => false));
    return;
}

$code = $body['inviteCode'] ?? 'GENERATED_TEST_CODE';

echo json_encode(array(
    'success' => true,
    'data' => array(
        'mode' => 'INVITE_ONLY',
        'inviteCode' => $code,
    ),
));