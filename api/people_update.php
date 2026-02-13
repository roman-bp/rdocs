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

$id = intval($_POST["id"] ?? 0);
if ($id <= 0) { echo json_encode(["ok"=>false,"error"=>"id"]); exit; }

$name = trim($_POST["name"] ?? "");
$class = trim($_POST["class"] ?? "");
$birth_date = trim($_POST["birth_date"] ?? ""); // YYYY-MM-DD
$address = trim($_POST["address"] ?? "");
$phone = trim($_POST["phone"] ?? "");
$email = trim($_POST["email"] ?? "");
$notes = trim($_POST["notes"] ?? "");

// Якщо дата пуста — пишемо NULL
$birth_date_sql = ($birth_date === "") ? null : $birth_date;

// Фото (опційно)
$newPhotoPath = null;
if (!empty($_FILES["photo"]) && $_FILES["photo"]["error"] === UPLOAD_ERR_OK) {
  $tmp = $_FILES["photo"]["tmp_name"];
  $orig = $_FILES["photo"]["name"];

  $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
  if (!in_array($ext, ["jpg","jpeg","png","webp"])) {
    echo json_encode(["ok"=>false,"error"=>"bad photo type"]); exit;
  }

  // куди зберігаємо
  $dir = __DIR__ . "/../images";
  if (!is_dir($dir)) @mkdir($dir, 0775, true);

  $fname = "p_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $ext;
  $dest = $dir . "/" . $fname;

  if (!move_uploaded_file($tmp, $dest)) {
    echo json_encode(["ok"=>false,"error"=>"photo move"]); exit;
  }

  $newPhotoPath = "images/" . $fname;
}

// UPDATE
if ($newPhotoPath !== null) {
  $stmt = $conn->prepare("UPDATE people SET name=?, class=?, birth_date=?, address=?, phone=?, email=?, notes=?, photo=? WHERE id=?");
  $stmt->bind_param("ssssssssi", $name, $class, $birth_date_sql, $address, $phone, $email, $notes, $newPhotoPath, $id);
} else {
  $stmt = $conn->prepare("UPDATE people SET name=?, class=?, birth_date=?, address=?, phone=?, email=?, notes=? WHERE id=?");
  $stmt->bind_param("sssssssi", $name, $class, $birth_date_sql, $address, $phone, $email, $notes, $id);
}

$ok = $stmt->execute();
$stmt->close();

echo json_encode(["ok"=>$ok], JSON_UNESCAPED_UNICODE);
