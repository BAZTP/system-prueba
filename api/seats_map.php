<?php
require_once __DIR__."/../config/db.php";
require_once __DIR__."/_json.php";

$show_id = (int)($_GET['show_id'] ?? 0);
if ($show_id <= 0) json_out(["ok"=>false, "error"=>"show_id inválido"], 400);

// 1) Obtener room_id del show
$stmt = $mysqli->prepare("SELECT room_id FROM shows WHERE id=? LIMIT 1");
$stmt->bind_param("i", $show_id);
$stmt->execute();
$s = $stmt->get_result()->fetch_assoc();
if (!$s) json_out(["ok"=>false, "error"=>"Show no existe"], 404);

$room_id = (int)$s['room_id'];

// 2) Listar asientos de la sala
$seats = [];
$stmt = $mysqli->prepare("
  SELECT id, seat_row, seat_col, seat_label, is_disabled
  FROM seats
  WHERE room_id=?
  ORDER BY seat_row, seat_col
");
$stmt->bind_param("i", $room_id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) $seats[] = $row;

// 3) Asientos ocupados: órdenes paid o pending para ese show
$occupied = [];
$stmt = $mysqli->prepare("
  SELECT os.seat_id
  FROM order_seats os
  JOIN orders o ON o.id = os.order_id
  WHERE o.show_id=? AND o.status IN ('paid','pending')
");
$stmt->bind_param("i", $show_id);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) $occupied[] = (int)$r['seat_id'];

json_out([
  "ok"=>true,
  "room_id"=>$room_id,
  "seats"=>$seats,
  "occupied"=>$occupied
]);
