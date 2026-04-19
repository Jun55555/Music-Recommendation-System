<?php
session_start();
include '../db.php';

if(!isset($_SESSION['user_id'])) exit;

$user_id = $_SESSION['user_id'];
$song_id = intval($_POST['song_id']);

$conn->query("
INSERT INTO song_interactions (user_id, song_id, play_count)
VALUES ($user_id, $song_id, 1)
ON DUPLICATE KEY UPDATE play_count = play_count + 1
");
