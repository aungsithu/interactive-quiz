<?php
require_once __DIR__ . '/../includes/db.php';

$quiz_id = (int)($_POST['quiz_id'] ?? 0);
if ($quiz_id <= 0) jresp(false, ['error'=>'quiz_id required'], 400);

function gen_pin($len=6){ return str_pad((string)random_int(0, 10**$len-1), $len, '0', STR_PAD_LEFT); }
$pin = gen_pin();

$stmt = $conn->prepare("INSERT INTO sessions (quiz_id, pin_code, state) VALUES (?,?, 'lobby')");
$stmt->bind_param('is', $quiz_id, $pin);
if(!$stmt->execute()) jresp(false, ['error'=>$conn->error], 500);

jresp(true, ['pin'=>$pin, 'session_id'=>$conn->insert_id]);
