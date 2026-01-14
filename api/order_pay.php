<?php
require_once __DIR__."/../config/db.php";
require_once __DIR__."/_json.php";

$order_code = trim($_POST['order_code'] ?? '');
if($order_code==='') json_out(["ok"=>false,"error"=>"order_code requerido"],400);

$stmt = $mysqli->prepare("UPDATE orders SET status='paid', paid_at=NOW() WHERE order_code=? AND status='pending'");
$stmt->bind_param("s",$order_code);
$stmt->execute();

if($stmt->affected_rows<=0){
  // puede ya estar paid
  $st = $mysqli->prepare("SELECT status FROM orders WHERE order_code=? LIMIT 1");
  $st->bind_param("s",$order_code);
  $st->execute();
  $o = $st->get_result()->fetch_assoc();
  if(!$o) json_out(["ok"=>false,"error"=>"Orden no existe"],404);
  if($o['status']==='paid') json_out(["ok"=>true,"status"=>"paid"]);
  json_out(["ok"=>false,"error"=>"No se puede pagar (estado: ".$o['status'].")"],400);
}

json_out(["ok"=>true,"status"=>"paid"]);
