<?php
require_once __DIR__."/../config/db.php";
require_once __DIR__."/_json.php";

$id = intval($_GET['id'] ?? 0);
$stmt = $mysqli->prepare("
  SELECT s.id, s.movie_id, s.room_id, s.show_time, s.base_price_cents, s.status,
         m.title AS movie_title, m.duration_min, m.rating,
         r.name AS room_name, r.rows_count, r.cols_count
  FROM shows s
  JOIN movies m ON m.id=s.movie_id
  JOIN rooms r ON r.id=s.room_id
  WHERE s.id=? LIMIT 1
");
$stmt->bind_param("i",$id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
if(!$row) json_out(["ok"=>false,"error"=>"Función no existe"],404);

json_out(["ok"=>true,"show"=>$row]);
