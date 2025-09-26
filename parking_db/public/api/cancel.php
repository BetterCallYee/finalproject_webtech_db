<?php
require_once __DIR__.'/../../inc/util.php';
require __DIR__.'/../../inc/db.php';
$action = $_GET['action'] ?? '';
if($action==='expire'){
  $pdo->prepare("UPDATE reservation SET status='expired' WHERE status='hold' AND hold_expires_at < NOW()")->execute();
  echo "done";
} else {
  echo "ok";
}
