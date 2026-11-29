<?php
// Temporary receiver: stores reference-check results sent from the site itself. Removed after use.
header('Content-Type: text/plain');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SERVER['HTTP_X_GX'] ?? '') !== 'refs') { http_response_code(403); exit('no'); }
$b = file_get_contents('php://input', false, null, 0, 4000000);
if (strlen($b) < 10 || json_decode($b) === null) { http_response_code(400); exit('bad'); }
file_put_contents(__DIR__ . '/refs_res.json', $b);
echo 'ok ' . strlen($b);
