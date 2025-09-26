<?php
// seed_lots.php — run ONCE then delete/rename.
$pdo = new PDO("mysql:host=127.0.0.1;dbname=parking_db;charset=utf8mb4","root","Yeedbpassforpark",[
  PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC
]);

// --------- ล้างข้อมูลเดิมแบบเคารพ FK (ลูกก่อนพ่อ) ----------
$pdo->beginTransaction();
$pdo->exec("DELETE FROM payment");     // อ้าง ticket
$pdo->exec("DELETE FROM ticket");      // อ้าง spot
$pdo->exec("DELETE FROM reservation"); // ไม่มี FK แต่กันข้อมูลค้าง
$pdo->exec("DELETE FROM spot");        // อ้าง lot
$pdo->exec("DELETE FROM rate_plan");   // อ้าง lot_id ภายในตารางนี้เอง
$pdo->exec("DELETE FROM parking_lot"); // พ่อสุด
$pdo->commit();

// --------- ใส่ข้อมูลใหม่ ----------
$pdo->beginTransaction();

// 2 สถานที่ × 2 ล็อต (รวม 4 ล็อต)
$locations = [
  [
    'address' => 'City Center Parking Hub',
    'lots'    => ['City Center Lot A', 'City Center Lot B'],
  ],
  [
    'address' => 'Airport Express Parking',
    'lots'    => ['Airport Express Lot A', 'Airport Express Lot B'],
  ],
];

$insLot = $pdo->prepare("INSERT INTO parking_lot(lot_name,address_) VALUES(?,?)");
$lotIds = [];
$lots = [];
foreach($locations as $loc){
  foreach($loc['lots'] as $lotName){
    $insLot->execute([$lotName, $loc['address']]);
    $lotIds[] = (int)$pdo->lastInsertId();
    $lots[]   = ['lot_name'=>$lotName, 'address_'=>$loc['address']];
  }
}

// 25 ช่อง/ล็อต พร้อมสถานะตัวอย่าง (ให้เห็นทั้งว่าง/ไม่ว่าง)
$insSpot = $pdo->prepare("INSERT INTO spot(lot_id, spot_number, spot_type, status) VALUES(?,?,?,?)");
foreach($lotIds as $lid){
  for($i=1;$i<=25;$i++){
    $status = $i <= 5 ? 'occ' : 'free';
    $insSpot->execute([$lid, str_pad((string)$i,2,'0',STR_PAD_LEFT), 'standard', $status]);
  }
}

// rate plan พื้นฐาน (ตาม requirement 20/30/40 และเพดาน 120/200/350)
$rates = [
  'motorbike' => [20.00, 120.00],
  'car'       => [30.00, 200.00],
  'van'       => [40.00, 350.00],
];
$insRate = $pdo->prepare(
  "INSERT INTO rate_plan(lot_id, lot_name, vehicle_type, hourly_rate, daily_max) VALUES(?,?,?,?,?)"
);
foreach($lotIds as $idx=>$lid){
  $lotName = $lots[$idx]['lot_name'];
  foreach($rates as $vt=>$arr){
    [$hr,$day] = $arr;
    $insRate->execute([$lid, $lotName, $vt, $hr, $day]);
  }
}

$pdo->commit();
echo "Seed completed: 2 locations, 4 lots (25 spots each), rate plans.\n";
