<?php
session_start();
include 'db.php';

if(!isset($_SESSION['user_id'])) die("Not logged in");
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $song_id = intval($_POST['song_id']);
    $user_id = $_SESSION['user_id'];

    $stmt = $conn->prepare("DELETE FROM likes WHERE user_id=? AND song_id=?");
    $stmt->bind_param("ii", $user_id, $song_id);
    $stmt->execute();
    echo "Song removed from liked list!";
}
?>
