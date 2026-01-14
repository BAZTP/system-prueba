<?php
require_once __DIR__."/../config/db.php";
require_once __DIR__."/_json.php";

$show_id = intval($_POST['show_id'] ?? 0);
$name = trim($_POST['customer_name'] ?? '');
$email = trim($_POST['customer_email'] ?? '');
$seat_ids_raw = $_POST['seat_ids'] ?? '';

if($show_id<=0) json_out(["ok"=>false,"error"=>"show_id inválido"],400);
if(trim($seat_ids_raw)==='') json_out(["ok"=>false,"error"=>"Selecciona asientos"],400);

$seat_ids = array_values(array_filter(array_map('intval', explode(',', $seat_ids_raw))));
$seat_ids = array_unique($seat_ids);
if(count($seat_ids)===0) json_out(["ok"=>false,"error"=>"Asientos inválidos"],400);
if(count($seat_ids)>8) json_out(["ok"=>false,"error"=>"Máximo 8 asientos por compra"],400);

$mysqli->begin_transaction();
try{
  // precio show
  $st = $mysqli->prepare("SELECT base_price_cents, room_id FROM shows WHERE id=? AND status='active' FOR UPDATE");
  $st->bind_param("i",$show_id);
  $st->execute();
  $show = $st->get_result()->fetch_assoc();
  if(!$show) throw new Exception("Función no disponible");

  $base = (int)$show['base_price_cents'];
  $room_id = (int)$show['room_id'];

  // validar seats pertenecen a la sala
  $in = implode(',', array_fill(0, count($seat_ids), '?'));
  $types = str_repeat('i', count($seat_ids)+1);
  $sql = "SELECT id FROM seats WHERE room_id=? AND id IN ($in)";
  $stmt = $mysqli->prepare($sql);
  $bind = array_merge([$room_id], $seat_ids);

  // bind_param dinámico
  $refs = [];
  $refs[] = &$types;
  foreach($bind as $k=>$v){ $refs[] = &$bind[$k]; }
  call_user_func_array([$stmt,'bind_param'], $refs);
  $stmt->execute();
  $valid = [];
  $res = $stmt->get_result();
  while($r=$res->fetch_assoc()) $valid[] = (int)$r['id'];
  if(count($valid) !== count($seat_ids)) throw new Exception("Uno o más asientos no pertenecen a la sala");

  // verificar ocupados (paid/pending)
  $sql = "
    SELECT os.seat_id
    FROM order_seats os
    JOIN orders o ON o.id=os.order_id
    WHERE o.show_id=? AND o.status IN ('paid','pending') AND os.seat_id IN ($in)
    FOR UPDATE
  ";
  $types2 = "i" . str_repeat('i', count($seat_ids));
  $stmt = $mysqli->prepare($sql);
  $bind2 = array_merge([$show_id], $seat_ids);
  $refs = [];
  $refs[] = &$types2;
  foreach($bind2 as $k=>$v){ $refs[] = &$bind2[$k]; }
  call_user_func_array([$stmt,'bind_param'], $refs);
  $stmt->execute();
  $res = $stmt->get_result();
  if($res->num_rows > 0) throw new Exception("Asiento(s) ya ocupados, recarga y elige otros.");

  // crear order
  $code = strtoupper(bin2hex(random_bytes(6))); // 12 chars
  $total = $base * count($seat_ids);

  $stmt = $mysqli->prepare("INSERT INTO orders(order_code, customer_name, customer_email, show_id, total_cents, status) VALUES(?,?,?,?,?, 'pending')");
  $stmt->bind_param("sssii", $code, $name, $email, $show_id, $total);
  if(!$stmt->execute()) throw new Exception($stmt->error);
  $order_id = (int)$mysqli->insert_id;

  // insertar seats
  $stmt = $mysqli->prepare("INSERT INTO order_seats(order_id, seat_id, price_cents) VALUES(?,?,?)");
  foreach($seat_ids as $sid){
    $stmt->bind_param("iii", $order_id, $sid, $base);
    if(!$stmt->execute()) throw new Exception($stmt->error);
  }

  $mysqli->commit();
  json_out(["ok"=>true, "order_id"=>$order_id, "order_code"=>$code, "total_cents"=>$total]);
}catch(Throwable $e){
  $mysqli->rollback();
  json_out(["ok"=>false,"error"=>$e->getMessage()],400);
}
