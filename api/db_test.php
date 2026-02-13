<?php

$host = "127.0.0.1";
$user = "rudycc";
$pass = "GHJnjrjk24";
$db   = "rudycc";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("ERROR");
}

echo "DB_OK";
