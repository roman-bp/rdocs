<?php
header("Content-Type: application/json; charset=utf-8");
ini_set('display_errors', '1');
error_reporting(E_ALL);

$host = "127.0.0.1";
$user = "rudycc";
$pass = "GHJnjrjk24";
$db   = "rudycc";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
  http_response_code(500);
  echo json_encode(["ok"=>false,"error"=>"DB connect: ".$conn->connect_error], JSON_UNESCAPED_UNICODE);
  exit;
}
$conn->set_charset("utf8mb4");

// 1) люди
$sql = "SELECT id, name, class, birth_date, photo, address, phone, email, notes FROM people ORDER BY id DESC";
$res = $conn->query($sql);
if (!$res) {
  http_response_code(500);
  echo json_encode(["ok"=>false,"error"=>"People query: ".$conn->error], JSON_UNESCAPED_UNICODE);
  exit;
}

$out = [];
while ($p = $res->fetch_assoc()) {
  $pid = (int)$p["id"];

  // 2) документи
  $docs = [];
  $dr = $conn->query("SELECT id, file_path FROM documents WHERE person_id=".$pid." ORDER BY id DESC");
  if (!$dr) {
    http_response_code(500);
    echo json_encode(["ok"=>false,"error"=>"Docs query: ".$conn->error], JSON_UNESCAPED_UNICODE);
    exit;
  }

  while ($d = $dr->fetch_assoc()) {
    $docs[] = ["id" => (int)$d["id"], "path" => $d["file_path"]];
  }

  $p["documents"] = $docs;
  $out[] = $p;
}

echo json_encode($out, JSON_UNESCAPED_UNICODE);
