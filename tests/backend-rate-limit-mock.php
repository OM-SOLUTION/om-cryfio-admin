<?php

header('Content-Type: application/json');

if ($_SERVER['REQUEST_URI'] === '/api/v1/admin/whoami') {
    echo json_encode(array(
        'success' => true,
        'status' => 200,
        'data' => array('keyname' => 'owner', 'scopes' => array()),
    ));
    return;
}

if (str_starts_with($_SERVER['REQUEST_URI'], '/api/v1/admin/accounts')) {
    http_response_code(429);
    header('Retry-After: 60');
    echo json_encode(array('success' => false));
    return;
}

http_response_code(404);
echo json_encode(array('success' => false));