<?php
header("Content-Type: application/json; charset=utf-8");
ini_set('display_errors', '0');

function out($ok, $arr = []) {
  echo json_encode(array_merge(["ok"=>$ok], $arr), JSON_UNESCAPED_UNICODE);
  exit;
}

$host = "127.0.0.1";
$user = "rudycc";
$pass = "GHJnjrjk24";
$db   = "rudycc";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) out(false, ["error"=>"DB connect error"]);
$conn->set_charset("utf8mb4");

$name  = trim($_POST["name"] ?? "");
$class = trim($_POST["class"] ?? "");
if ($name === "" || $class === "") out(false, ["error"=>"name і class обовʼязкові"]);

$age     = trim($_POST["age"] ?? "");
$address = trim($_POST["address"] ?? "");
$phone   = trim($_POST["phone"] ?? "");
$email   = trim($_POST["email"] ?? "");
$notes   = trim($_POST["notes"] ?? "");

// Проверяем какие колонки реально существуют в people
$colsRes = $conn->query("SHOW COLUMNS FROM people");
if (!$colsRes) out(false, ["error"=>"Cannot read people columns"]);

$cols = [];
while ($r = $colsRes->fetch_assoc()) $cols[$r["Field"]] = true;

// Строим INSERT только по тем колонкам, которые реально есть
$fields = ["full_name", "department"];
$vals   = [$name, $class];
$types  = "ss";

if (isset($cols["age"]))     { $fields[]="age";     $vals[] = ($age===""? null : intval($age)); $types.="i"; }
if (isset($cols["address"])) { $fields[]="address"; $vals[] = $address; $types.="s"; }
if (isset($cols["phone"]))   { $fields[]="phone";   $vals[] = $phone;   $types.="s"; }
if (isset($cols["email"]))   { $fields[]="email";   $vals[] = $email;   $types.="s"; }
if (isset($cols["notes"]))   { $fields[]="notes";   $vals[] = $notes;   $types.="s"; }

// Плейсхолдеры
$place = implode(",", array_fill(0, count($fields), "?"));
$sql = "INSERT INTO people (".implode(",", $fields).") VALUES ($place)";

$stmt = $conn->prepare($sql);
if (!$stmt) out(false, ["error"=>"Prepare failed"]);

// bind_param требует переменные по ссылке
$bind = [];
$bind[] = $types;

for ($i=0; $i<count($vals); $i++) {
  $bind[] = &$vals[$i];
}

call_user_func_array([$stmt, 'bind_param'], $bind);

if (!$stmt->execute()) out(false, ["error"=>"Execute failed"]);

out(true, ["id"=>$conn->insert_id]);
