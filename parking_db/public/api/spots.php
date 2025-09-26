<?php
require_once __DIR__.'/../../inc/util.php';
require __DIR__.'/../../inc/db.php';
$lot_id = (int)($_GET['lot_id'] ?? 0);
header('Content-Type: application/json');
$st=$pdo->prepare("SELECT spot_id,label,status FROM spot WHERE lot_id=? ORDER BY label");
$st->execute([$lot_id]);
echo json_encode(['spots'=>$st->fetchAll()]);
