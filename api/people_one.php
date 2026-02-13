<?php
header("Content-Type: application/json; charset=utf-8");
ini_set('display_errors', 0);

$host="127.0.0.1";
$user="rudycc";
$pass="GHJnjrjk24";
$db="rudycc";

$conn = new mysqli($host,$user,$pass,$db);
if ($conn->connect_error) { echo json_encode(["ok"=>false,"error"=>"db"]); exit; }
$conn->set_charset("utf8mb4");

$id = intval($_GET["id"] ?? 0);
if ($id <= 0) { echo json_encode(["ok"=>false,"error"=>"id"]); exit; }

$stmt = $conn->prepare("SELECT id, name, class, birth_date, address, phone, email, notes, photo FROM people WHERE id=? LIMIT 1");
$stmt->bind_param("i",$id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res ? $res->fetch_assoc() : null;
$stmt->close();

if (!$row) { echo json_encode(["ok"=>false,"error"=>"notfound"]); exit; }

echo json_encode(["ok"=>true,"person"=>$row], JSON_UNESCAPED_UNICODE);
