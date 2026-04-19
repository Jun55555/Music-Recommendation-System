<?php
session_start();
include '../db.php';

if(!isset($_SESSION['user_id'])) exit;

$user_id = $_SESSION['user_id'];
$song_id = intval($_POST['song_id']);

$check = $conn->query("SELECT liked FROM song_interactions WHERE user_id=$user_id AND song_id=$song_id");

if($check->num_rows){
    $row = $check->fetch_assoc();
    $new = $row['liked'] ? 0 : 1;
    $conn->query("UPDATE song_interactions SET liked=$new WHERE user_id=$user_id AND song_id=$song_id");
    echo $new ? 'liked' : 'unliked';
}else{
    $conn->query("
    INSERT INTO song_interactions (user_id, song_id, liked)
    VALUES ($user_id, $song_id, 1)
    ");
    echo 'liked';
}
