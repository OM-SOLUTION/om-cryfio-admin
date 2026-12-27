<?php

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$path = $_SERVER['REQUEST_URI'];

// The client checks its key before the first call.
if ($_SERVER['REQUEST_URI'] === '/api/v1/admin/whoami') {
    echo json_encode(array(
        'success' => true,
        'data' => array('keyname' => 'owner', 'scopes' => array()),
    ));
    return;
}

if ($path !== '/api/v1/admin/maintenance') {
    http_response_code(404);
    echo json_encode(array('success' => false));
    return;
}

if ($method === 'GET') {
    echo json_encode(array(
        'success' => true,
        'data' => array('enabled' => false),
    ));
    return;
}

if ($method === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true);

    if (!is_array($body) || ($body['message'] ?? null) !== 'Planned maintenance') {
        http_response_code(400);
        echo json_encode(array('success' => false));
        return;
    }
} elseif ($method !== 'DELETE') {
    http_response_code(405);
    echo json_encode(array('success' => false));
    return;
}

echo json_encode(array('success' => true));