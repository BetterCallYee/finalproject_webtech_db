<?php
// public/api/contact.php
require_once __DIR__.'/../../inc/util.php';
require_once __DIR__.'/../../inc/db.php';

/**
 * คำนวณ base path ของโฟลเดอร์ /public แบบอัตโนมัติ
 * จาก /public/api/contact.php  ->  ได้ /public
 */
$base = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');

// ---- ตรวจ CSRF ----
if (($_POST['csrf'] ?? '') !== ($_SESSION['csrf'] ?? '')) {
  header("Location: {$base}/contact.php"); exit;
}

// ---- รับค่า ----
$name    = trim($_POST['name']    ?? '');
$email   = trim($_POST['email']   ?? '');
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');
$pageUrl = trim($_POST['page_url']?? '');
$ua      = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
$ip      = $_SERVER['REMOTE_ADDR'] ?? '';

// ---- ตรวจความถูกต้อง ----
if (!$name || !$email || !$subject || !$message || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
  header("Location: {$base}/contact.php"); exit;
}

// ---- บันทึก DB ----
$st = $pdo->prepare("
  INSERT INTO contact_issue (name,email,subject,message,page_url,user_agent,ip_addr)
  VALUES (?,?,?,?,?,?,INET6_ATON(?))
");
$st->execute([$name,$email,$subject,$message,$pageUrl,$ua,$ip]);
$id = $pdo->lastInsertId();

// ---- Redirect เสมอเมื่อ form ส่ง redirect=1 (ไม่โชว์ JSON) ----
if (!empty($_POST['redirect'])) {
  header("Location: {$base}/contact_success.php?id=".$id);
  exit;
}

// ถ้าถูกเรียกแบบ API เท่านั้นถึงจะได้ JSON
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['ok'=>true,'id'=>$id,'message'=>'รับเรื่องเรียบร้อย']);
