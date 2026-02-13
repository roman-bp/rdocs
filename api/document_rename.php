<?php
header("Content-Type: application/json; charset=utf-8");
ini_set('display_errors', '0');

function out($ok, $arr = [], $code = 200) {
  http_response_code($code);
  echo json_encode(array_merge(["ok"=>$ok], $arr), JSON_UNESCAPED_UNICODE);
  exit;
}

$host="127.0.0.1"; 
$user="rudycc"; 
$pass="GHJnjrjk24"; 
$db="rudycc";

$conn = new mysqli($host,$user,$pass,$db);
if ($conn->connect_error) out(false, ["error"=>"DB connect error"], 500);
$conn->set_charset("utf8mb4");

// Вхідні дані
$doc_id = intval($_POST["doc_id"] ?? 0);
$new_name = trim($_POST["new_name"] ?? "");

if ($doc_id <= 0) out(false, ["error"=>"doc_id required"], 400);
if ($new_name === "") out(false, ["error"=>"new_name required"], 400);

// Чистимо ім'я: залишаємо букви/цифри/пробіли/._- і замінюємо пробіли на _
$new_name = preg_replace('/[^\p{L}\p{N}\s\.\_\-]/u', '', $new_name);
$new_name = preg_replace('/\s+/u', '_', $new_name);
$new_name = trim($new_name, "._-");
if ($new_name === "") out(false, ["error"=>"bad new_name"], 400);

// Беремо старий шлях
$stmt = $conn->prepare("SELECT file_path FROM documents WHERE id=? LIMIT 1");
$stmt->bind_param("i", $doc_id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res ? $res->fetch_assoc() : null;
$stmt->close();

if (!$row) out(false, ["error"=>"document not found"], 404);

$oldPath = $row["file_path"] ?? "";
if (strpos($oldPath, "storage/") !== 0) {
  out(false, ["error"=>"only storage/* can be renamed"], 400);
}

// Фізичні шляхи
$baseDir = realpath(__DIR__ . "/.."); // корінь сайту
$oldFull = $baseDir . "/" . $oldPath;

if (!file_exists($oldFull)) {
  out(false, ["error"=>"file not found on disk"], 404);
}

// Розширення беремо зі старого файлу
$ext = pathinfo($oldFull, PATHINFO_EXTENSION);
$targetRel = "storage/" . $new_name . ($ext ? ".".$ext : "");
$targetFull = $baseDir . "/" . $targetRel;

// Якщо файл з таким ім’ям вже є — додаємо _1 _2 ...
if (file_exists($targetFull)) {
  $i = 1;
  while (true) {
    $tryRel = "storage/" . $new_name . "_" . $i . ($ext ? ".".$ext : "");
    $tryFull = $baseDir . "/" . $tryRel;
    if (!file_exists($tryFull)) {
      $targetRel = $tryRel;
      $targetFull = $tryFull;
      break;
    }
    $i++;
    if ($i > 999) out(false, ["error"=>"too many duplicates"], 500);
  }
}

// Переіменування
if (!@rename($oldFull, $targetFull)) {
  out(false, ["error"=>"rename failed"], 500);
}

// Оновлюємо БД
$stmt2 = $conn->prepare("UPDATE documents SET file_path=? WHERE id=?");
$stmt2->bind_param("si", $targetRel, $doc_id);
if (!$stmt2->execute()) {
  // якщо БД не оновилась — пробуємо відкотити назад
  @rename($targetFull, $oldFull);
  out(false, ["error"=>"db update failed"], 500);
}
$stmt2->close();

out(true, ["new_path"=>$targetRel]);
