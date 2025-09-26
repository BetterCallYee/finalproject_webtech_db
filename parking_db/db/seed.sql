USE parking_db;

INSERT INTO location (name) VALUES ('Central Plaza'), ('Airport T1');

INSERT INTO lot (location_id, name) VALUES
(1, 'Central Plaza Lot A'),
(1, 'Central Plaza Lot B'),
(2, 'Airport T1 Lot A'),
(2, 'Airport T1 Lot B');

DELIMITER $$
DROP PROCEDURE IF EXISTS seed_spots $$
CREATE PROCEDURE seed_spots()
BEGIN
  DECLARE l INT DEFAULT 1;
  WHILE l <= 4 DO
    DECLARE i INT DEFAULT 1;
    WHILE i <= 25 DO
      INSERT INTO spot (lot_id, label, status) VALUES (l, LPAD(i,2,'0'), 'free');
      SET i = i + 1;
    END WHILE;
    SET l = l + 1;
  END WHILE;
END $$
DELIMITER ;
CALL seed_spots();
DROP PROCEDURE IF EXISTS seed_spots;

INSERT INTO rate_plan (lot_id, vehicle_type, hourly_rate, daily_max) VALUES
(1,'motorcycle',20,120),(1,'car',30,200),(1,'van',40,350),
(2,'motorcycle',20,120),(2,'car',30,200),(2,'van',40,350),
(3,'motorcycle',20,120),(3,'car',30,200),(3,'van',40,350),
(4,'motorcycle',20,120),(4,'car',30,200),(4,'van',40,350);

-- sample states
UPDATE spot SET status='occupied' WHERE lot_id=1 AND spot_id % 5=0;
UPDATE spot SET status='reserved' WHERE lot_id=2 AND spot_id % 7=0;
UPDATE spot SET status='maintenance' WHERE lot_id=3 AND spot_id % 11=0;
