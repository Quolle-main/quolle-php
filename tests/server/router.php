<?php
// A stand-in API for the wire tests: records what arrived, answers as told.
$dir = getenv('QUOLLE_TEST_DIR');
file_put_contents("$dir/seen.json", json_encode([
    'method' => $_SERVER['REQUEST_METHOD'],
    'uri' => $_SERVER['REQUEST_URI'],
    'type' => $_SERVER['CONTENT_TYPE'] ?? null,
    'auth' => $_SERVER['HTTP_AUTHORIZATION'] ?? null,
    'accept' => $_SERVER['HTTP_ACCEPT'] ?? null,
    'post' => $_POST,
    'raw' => file_get_contents('php://input'),
    'files' => array_map(static fn ($f) => [
        'name' => $f['name'], 'type' => $f['type'], 'content' => file_get_contents($f['tmp_name']),
    ], $_FILES),
]));
[$status, $type, $body, $base64] = json_decode(file_get_contents("$dir/reply.json"), true) + [3 => false];
http_response_code($status);
header("Content-Type: $type");
// A binary body travels base64 in reply.json: JSON can't carry arbitrary bytes.
echo $base64 ? base64_decode($body) : $body;
