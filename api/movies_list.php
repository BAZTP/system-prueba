<?php
require_once __DIR__."/../config/db.php";
require_once __DIR__."/_json.php";

$sql = "SELECT id,title,synopsis,duration_min,rating,poster_url FROM movies WHERE status='active' ORDER BY created_at DESC";
$r = $mysqli->query($sql);
$rows = [];
while($row = $r->fetch_assoc()) $rows[] = $row;

json_out(["ok"=>true, "movies"=>$rows]);
