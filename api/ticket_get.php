<?php
require_once __DIR__."/../config/db.php";
require_once __DIR__."/_json.php";

$code = trim($_GET['order_code'] ?? '');
if($code==='') json_out(["ok"=>false,"error"=>"order_code requerido"],400);

$stmt = $mysqli->prepare("
  SELECT o.order_code, o.customer_name, o.customer_email, o.total_cents, o.status, o.created_at, o.paid_at,
         s.show_time, s.base_price_cents,
         m.title AS movie_title,
         r.name AS room_name
  FROM orders o
  JOIN shows s ON s.id=o.show_id
  JOIN movies m ON m.id=s.movie_id
  JOIN rooms r ON r.id=s.room_id
  WHERE o.order_code=? LIMIT 1
");
$stmt->bind_param("s",$code);
$stmt->execute();
$o = $stmt->get_result()->fetch_assoc();
if(!$o) json_out(["ok"=>false,"error"=>"Ticket no existe"],404);

$seats = [];
$st = $mysqli->prepare("
  SELECT se.seat_label
  FROM order_seats os
  JOIN seats se ON se.id=os.seat_id
  JOIN orders o ON o.id=os.order_id
  WHERE o.order_code=?
  ORDER BY se.seat_row, se.seat_col
");
$st->bind_param("s",$code);
$st->execute();
$res = $st->get_result();
while($r=$res->fetch_assoc()) $seats[] = $r['seat_label'];

json_out(["ok"=>true,"ticket"=>["order"=>$o, "seats"=>$seats]]);
