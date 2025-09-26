<?php
// functions.php
function db() {
  static $pdo=null;
  if(!$pdo){
    $pdo = new PDO("mysql:host=127.0.0.1;dbname=parking_db;charset=utf8mb4","root","Yeedbpassforpark",[
      PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC
    ]);
  }
  return $pdo;
}

/**
 * calc_price — คำนวนค่าจอดจาก rate_plan ตาม lot+vehicle_type และช่วงเวลา
 * กฎใหม่: คิดค่าจอดเป็นรายชั่วโมง (ปัดขึ้น) พร้อมเพดานรายวันซึ่ง "รีเซ็ต" ทุก 12:00 น.
 * เมื่อแตะเพดานของวันนั้นแล้ว ชั่วโมงที่เหลือจนถึงเที่ยงถัดไปจะไม่ถูกคิดเงินเพิ่ม
 */
function calc_price(int $lot_id, string $vehicle_type, string $start_dt, string $end_dt): array {
  $pdo = db();
  $st = $pdo->prepare("SELECT hourly_rate, daily_max FROM rate_plan WHERE lot_id=? AND vehicle_type=? LIMIT 1");
  $st->execute([$lot_id, $vehicle_type]);
  $rate = $st->fetch();
  if(!$rate){ return ['ok'=>false,'msg'=>'Rate plan not found']; }

  try {
    $start = new DateTimeImmutable($start_dt);
    $end   = new DateTimeImmutable($end_dt);
  } catch (Exception $e) {
    return ['ok'=>false,'msg'=>'Invalid datetime format'];
  }

  if($end <= $start){ return ['ok'=>false,'msg'=>'End time must be after start time']; }

  $hourly = (float)$rate['hourly_rate'];
  $dmax   = (float)$rate['daily_max'];

  $totalSeconds = $end->getTimestamp() - $start->getTimestamp();
  $totalHours   = (int)ceil($totalSeconds/3600);

  $segments   = [];
  $amount     = 0.0;
  $hoursLeft  = $totalHours;
  $current    = $start;

  while ($current < $end) {
    $reset = $current->setTime(12, 0, 0);
    if ($current >= $reset) {
      $reset = $reset->modify('+1 day');
    }

    $periodEnd = $reset < $end ? $reset : $end;
    $seconds   = max(0, $periodEnd->getTimestamp() - $current->getTimestamp());

    if ($seconds <= 0) {
      $current = $current->modify('+1 minute');
      continue;
    }

    $rawHours     = $seconds / 3600;
    $roundedHours = (int)ceil($rawHours);
    if ($roundedHours < 1) {
      $roundedHours = 1;
    }

    $billableHours = $hoursLeft > 0 ? min($hoursLeft, $roundedHours) : 0;
    $hoursLeft    -= $billableHours;

    $baseAmount = $billableHours * $hourly;
    $segmentAmount = $billableHours > 0 ? min($baseAmount, $dmax) : 0.0;

    $amount += $segmentAmount;

    $segments[] = [
      'start'          => $current->format('Y-m-d H:i'),
      'end'            => $periodEnd->format('Y-m-d H:i'),
      'raw_hours'      => round($rawHours, 2),
      'billable_hours' => $billableHours,
      'amount'         => $segmentAmount,
      'capped'         => $billableHours > 0 && $baseAmount > $dmax,
    ];

    $current = $periodEnd;
  }

  return [
    'ok'          => true,
    'hours'       => $totalHours,
    'hourly_rate' => $hourly,
    'daily_max'   => $dmax,
    'amount'      => round($amount, 2),
    'segments'    => $segments,
    'note'        => 'Daily cap resets at 12:00 (noon).',
  ];
}

/** หาช่องว่าง lot นั้น ๆ (คืน spot_id) */
function find_free_spot(int $lot_id): ?int {
  $pdo = db();
  $st = $pdo->prepare("SELECT spot_id FROM spot WHERE lot_id=? AND status='free' ORDER BY spot_id LIMIT 1");
  $st->execute([$lot_id]);
  $row = $st->fetch();
  return $row ? (int)$row['spot_id'] : null;
}

/** guard ผู้ใช้ล็อกอิน (ใช้ session driver_id) */
function require_login() {
  session_start();
  if(empty($_SESSION['driver_id'])){
    header("Location: login.php"); // ทำแบบที่คุณมีอยู่แล้ว
    exit;
  }
}
