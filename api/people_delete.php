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

$id = intval($_POST["id"] ?? 0);
if ($id<=0) out(false, ["error"=>"id required"]);

// 1) собрать пути файлов (docs + photo)
$paths = [];

$res = $conn->query("SELECT file_path FROM documents WHERE person_id=".$id);
if ($res) while($r=$res->fetch_assoc()) if(!empty($r["file_path"])) $paths[]=$r["file_path"];

$res2 = $conn->query("SELECT photo FROM people WHERE id=".$id." LIMIT 1");
if ($res2 && $row=$res2->fetch_assoc()) {
  if (!empty($row["photo"])) $paths[] = $row["photo"];
}

// 2) удалить записи из БД (сначала documents, потом people)
$conn->query("DELETE FROM documents WHERE person_id=".$id);
$conn->query("DELETE FROM people WHERE id=".$id);

// 3) удалить физические файлы
$base = realpath(__DIR__ . "/..");
foreach ($paths as $p) {
  // только storage/*
  if (strpos($p, "storage/") === 0) {
    $full = $base . "/" . $p;
    if (file_exists($full)) @unlink($full);
  }
}

out(true);
