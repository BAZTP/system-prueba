<?php
require_once __DIR__."/../config/db.php";
require_once __DIR__."/_json.php";

$movie_id = intval($_GET['movie_id'] ?? 0);

$sql = "
  SELECT s.id, s.show_time, s.base_price_cents, s.status,
         m.title AS movie_title, r.name AS room_name, r.rows_count, r.cols_count
  FROM shows s
  JOIN movies m ON m.id=s.movie_id
  JOIN rooms r ON r.id=s.room_id
  WHERE s.status='active' AND s.show_time >= DATE_SUB(NOW(), INTERVAL 2 HOUR)
";
$params=[]; $types="";
if($movie_id>0){
  $sql .= " AND s.movie_id=? ";
  $params[]=$movie_id; $types.="i";
}
$sql .= " ORDER BY s.show_time ASC LIMIT 50";

$stmt = $mysqli->prepare($sql);
if($types) $stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();
$rows=[];
while($row=$res->fetch_assoc()) $rows[]=$row;

json_out(["ok"=>true, "shows"=>$rows]);
