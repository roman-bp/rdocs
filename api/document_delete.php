<?php
header("Content-Type: application/json; charset=utf-8");
ini_set('display_errors', '0');

function out($ok, $arr = []) {
  echo json_encode(array_merge(["ok"=>$ok], $arr), JSON_UNESCAPED_UNICODE);
  exit;
}

$host="127.0.0.1"; $user="rudycc"; $pass="GHJnjrjk24"; $db="rudycc";
$conn = new mysqli($host,$user,$pass,$db);
if ($conn->connect_error) out(false, ["error"=>"DB connect error"]);
$conn->set_charset("utf8mb4");

$doc_id = intval($_POST["doc_id"] ?? 0);
if ($doc_id<=0) out(false, ["error"=>"doc_id required"]);

// взять путь
$stmt = $conn->prepare("SELECT file_path FROM documents WHERE id=?");
$stmt->bind_param("i", $doc_id);
$stmt->execute();
$r = $stmt->get_result();
$row = $r ? $r->fetch_assoc() : null;
if (!$row) out(false, ["error"=>"doc not found"]);

$path = $row["file_path"] ?? "";

// удалить запись
$stmt2 = $conn->prepare("DELETE FROM documents WHERE id=?");
$stmt2->bind_param("i", $doc_id);
$stmt2->execute();

// удалить файл
$base = realpath(__DIR__ . "/..");
if (strpos($path, "storage/") === 0) {
  $full = $base . "/" . $path;
  if (file_exists($full)) @unlink($full);
}

out(true);
