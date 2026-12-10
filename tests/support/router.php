<?php
/**
 * Router of the fake NetLicensing server (php -S). Answers each request with the next queued response and records
 * the request. State lives in the directory named by FAKE_SERVER_DIR.
 */

$dir = getenv('FAKE_SERVER_DIR');

$headers = [];
foreach ($_SERVER as $key => $value) {
    if (str_starts_with($key, 'HTTP_')) {
        $headers[str_replace('_', '-', substr($key, 5))] = $value;
    }
}

file_put_contents($dir . '/requests.jsonl', json_encode([
    'method' => $_SERVER['REQUEST_METHOD'],
    'path' => parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH),
    'query' => (string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY),
    'body' => file_get_contents('php://input'),
    'headers' => $headers,
]) . "\n", FILE_APPEND);

$queueFile = $dir . '/responses.json';
$queue = is_file($queueFile) ? json_decode(file_get_contents($queueFile), true) : [];
$response = array_shift($queue) ?? ['status' => 500, 'contentType' => 'text/plain', 'body' => 'no response queued'];
file_put_contents($queueFile, json_encode($queue));

if (!empty($response['delay'])) {
    usleep((int)($response['delay'] * 1000000));
}

http_response_code($response['status']);
if ($response['contentType'] !== null) {
    header('Content-Type: ' . $response['contentType']);
}
echo $response['body'];
