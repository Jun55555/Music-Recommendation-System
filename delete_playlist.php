<?php
session_start();
include 'db.php';

if(!isset($_SESSION['user_id'])) die("Unauthorized");

$user_id = $_SESSION['user_id'];
$playlist_id = $_POST['playlist_id'] ?? null;
if(!$playlist_id) die("Playlist ID missing");

// Delete songs from playlist
$conn->query("DELETE FROM playlist_items WHERE playlist_id=$playlist_id AND playlist_id IN (SELECT id FROM playlists WHERE user_id=$user_id)");

// Delete playlist
if($conn->query("DELETE FROM playlists WHERE id=$playlist_id AND user_id=$user_id")){
    echo "Playlist deleted successfully.";
}else{
    echo "Failed to delete playlist: ".$conn->error;
}
?>
