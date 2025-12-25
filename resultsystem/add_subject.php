<?php
session_start();
include "db_connect.php";

$data = json_decode(file_get_contents('php://input'), true);
header('Content-Type: text/plain');

$name = trim($data['name'] ?? '');
$faculty = $data['faculty'] ?? '';

if(!$name || !$faculty) exit('Invalid input');

// optional: prevent duplicate
$check = $pdo->prepare("SELECT * FROM subjects WHERE name=? AND faculty=?");
$check->execute([$name, $faculty]);
if($check->rowCount()) exit("Subject already exists");

$stmt = $pdo->prepare("INSERT INTO subjects(name,faculty) VALUES(?,?)");
$stmt->execute([$name,$faculty]);

// log
$logStmt = $pdo->prepare("INSERT INTO activity_log(user_type,user_id,activity,created_at) VALUES('admin',NULL,?,NOW())");
$logStmt->execute(["Added subject $name ($faculty)"]);

echo "Subject added";
