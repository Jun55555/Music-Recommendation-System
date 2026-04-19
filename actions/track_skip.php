<?php
session_start();
include '../db.php';

if(!isset($_SESSION['user_id'])) exit;

$user_id = $_SESSION['user_id'];
$song_id = intval($_POST['song_id']);

$conn->query("
INSERT INTO song_interactions (user_id, song_id, skipped)
VALUES ($user_id, $song_id, 1)
ON DUPLICATE KEY UPDATE skipped = 1
");
