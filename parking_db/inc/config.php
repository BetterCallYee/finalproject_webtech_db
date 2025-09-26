<?php
return [
  'db' => [
    'host' => '127.0.0.1',
    'port' => 3306,
    'name' => 'parking_db',
    'user' => 'root',
    'pass' => 'Yeedbpassforpark',
    'charset' => 'utf8mb4',
  ],
  'app' => [
    'base_url' => '', // e.g., '/parking-mvp/public'
    'hold_minutes' => 10,
    'session_name' => 'PARKSESS',
  ]
];
