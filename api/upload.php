<?php
header("Content-Type: application/json; charset=utf-8");
ini_set('display_errors', '0');

function out($arr, $code = 200) {
  http_response_code($code);
  echo json_encode($arr, JSON_UNESCAPED_UNICODE);
  exit;
}

$host = "127.0.0.1";
$user = "rudycc";
$pass = "GHJnjrjk24";
$db   = "rudycc";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) out(["ok"=>false, "error"=>"DB connection failed"], 500);
$conn->set_charset("utf8mb4");

// storage папка (в корені сайту)
$storageDir = dirname(__DIR__) . "/storage";
if (!is_dir($storageDir)) @mkdir($storageDir, 0755, true);

/**
 * MODE B: додати 1 файл до існуючої людини (class.js)
 * POST: person_id, type=photo|doc, FILE: file
 */
if (isset($_POST["person_id"]) && isset($_POST["type"]) && isset($_FILES["file"])) {
  $person_id = intval($_POST["person_id"]);
  $type = trim($_POST["type"]);

  if ($person_id <= 0) out(["ok"=>false, "error"=>"bad person_id"], 400);
  if ($type !== "photo" && $type !== "doc") out(["ok"=>false, "error"=>"bad type"], 400);

  if (!is_uploaded_file($_FILES["file"]["tmp_name"])) out(["ok"=>false, "error"=>"no file"], 400);

  $orig = $_FILES["file"]["name"] ?? "file";
  $ext  = pathinfo($orig, PATHINFO_EXTENSION);
  $ext  = $ext ? strtolower($ext) : "dat";

  $safe = ($type === "photo" ? "photo_" : "doc_") . time() . "_" . bin2hex(random_bytes(4)) . "." . $ext;
  $dest = $storageDir . "/" . $safe;

  if (!move_uploaded_file($_FILES["file"]["tmp_name"], $dest)) {
    out(["ok"=>false, "error"=>"file upload failed"], 500);
  }

  $pathForBrowser = "storage/" . $safe;

  if ($type === "photo") {
    $st = $conn->prepare("UPDATE people SET photo=? WHERE id=?");
    if (!$st) out(["ok"=>false, "error"=>"prepare failed"], 500);
    $st->bind_param("si", $pathForBrowser, $person_id);
    if (!$st->execute()) out(["ok"=>false, "error"=>"update photo failed"], 500);
    $st->close();
    out(["ok"=>true, "path"=>$pathForBrowser]);
  }

  // doc
  $st = $conn->prepare("INSERT INTO documents (person_id, file_path) VALUES (?, ?)");
  if (!$st) out(["ok"=>false, "error"=>"prepare failed"], 500);
  $st->bind_param("is", $person_id, $pathForBrowser);
  if (!$st->execute()) out(["ok"=>false, "error"=>"insert doc failed"], 500);
  $doc_id = $st->insert_id;
  $st->close();

  out(["ok"=>true, "doc_id"=>$doc_id, "path"=>$pathForBrowser]);
}

/**
 * MODE A: створити людину + (опційно) фото + docs[]
 * POST: name, class, birth_date, address, phone, email, notes
 * FILES: photo, docs[]
 */
$name       = trim($_POST["name"] ?? "");
$class      = trim($_POST["class"] ?? "");
$birth_date = trim($_POST["birth_date"] ?? "");
$address    = trim($_POST["address"] ?? "");
$phone      = trim($_POST["phone"] ?? "");
$email      = trim($_POST["email"] ?? "");
$notes      = trim($_POST["notes"] ?? "");

if ($name === "" || $class === "") out(["ok"=>false, "error"=>"name/class required"], 400);

if ($birth_date === "") $birth_date = null;
else {
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $birth_date)) {
    out(["ok"=>false, "error"=>"birth_date format must be YYYY-MM-DD"], 400);
  }
}

$photoPath = null;

// Фото
if (isset($_FILES["photo"]) && is_uploaded_file($_FILES["photo"]["tmp_name"])) {
  $ext = pathinfo($_FILES["photo"]["name"], PATHINFO_EXTENSION);
  $ext = $ext ? strtolower($ext) : "jpg";
  $safe = "photo_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $ext;

  $dest = $storageDir . "/" . $safe;
  if (!move_uploaded_file($_FILES["photo"]["tmp_name"], $dest)) {
    out(["ok"=>false, "error"=>"photo upload failed"], 500);
  }
  $photoPath = "storage/" . $safe;
}

// Створюємо людину (НОВІ КОЛОНКИ)
$stmt = $conn->prepare("
  INSERT INTO people (name, class, birth_date, photo, address, phone, email, notes)
  VALUES (?, ?, ?, ?, ?, ?, ?, ?)
");
if (!$stmt) out(["ok"=>false, "error"=>"prepare failed"], 500);

$stmt->bind_param(
  "ssssssss",
  $name,
  $class,
  $birth_date,
  $photoPath,
  $address,
  $phone,
  $email,
  $notes
);

if (!$stmt->execute()) {
  out(["ok"=>false, "error"=>"insert person failed"], 500);
}
$person_id = $stmt->insert_id;
$stmt->close();

// Документи (можна кілька) — поле в HTML: docs[]
if (isset($_FILES["docs"]) && isset($_FILES["docs"]["tmp_name"]) && is_array($_FILES["docs"]["tmp_name"])) {
  $count = count($_FILES["docs"]["tmp_name"]);
  for ($i = 0; $i < $count; $i++) {
    if (!is_uploaded_file($_FILES["docs"]["tmp_name"][$i])) continue;

    $orig = $_FILES["docs"]["name"][$i] ?? "file";
    $ext  = pathinfo($orig, PATHINFO_EXTENSION);
    $ext  = $ext ? strtolower($ext) : "dat";

    $safe = "doc_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $ext;
    $dest = $storageDir . "/" . $safe;

    if (!move_uploaded_file($_FILES["docs"]["tmp_name"][$i], $dest)) continue;

    $filePath = "storage/" . $safe;

    $st2 = $conn->prepare("INSERT INTO documents (person_id, file_path) VALUES (?, ?)");
    if ($st2) {
      $st2->bind_param("is", $person_id, $filePath);
      $st2->execute();
      $st2->close();
    }
  }
}

out(["ok"=>true, "person_id"=>$person_id]);
