<?php
session_start();
include 'db.php';

if(!isset($_SESSION['user_id'])) die("Not logged in");
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $playlist_id = intval($_POST['playlist_id']);
    $song_id = intval($_POST['song_id']);
    $user_id = $_SESSION['user_id'];

    // Make sure user owns the playlist
    $check = $conn->query("SELECT 1 FROM playlists WHERE id=$playlist_id AND user_id=$user_id");
    if($check->num_rows == 0) die("Access denied.");

$stmt = $conn->prepare("DELETE FROM playlist_items WHERE playlist_id=? AND song_id=?");
    $stmt->bind_param("ii", $playlist_id, $song_id);
    $stmt->execute();
    echo "Song removed from playlist!";
}
?>
