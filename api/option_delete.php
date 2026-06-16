<?php
require_once __DIR__ . '/../includes/db.php';
$oid = (int)($_POST['option_id'] ?? 0);
if($oid<=0) jresp(false,['error'=>'option_id required'],400);
$conn->query("DELETE FROM options WHERE id=$oid");
jresp(true);
