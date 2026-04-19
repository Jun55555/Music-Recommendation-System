<?php
session_start();
include 'db.php';

if(!isset($_SESSION['user_id'])){
    die("You must be logged in.");
}

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $user_id = $_SESSION['user_id'];
    $name = trim($_POST['playlist_name'] ?? '');

    if(!$name){
        die("Playlist name is required.");
    }

    // Check if playlist with same name already exists for this user
    $stmt = $conn->prepare("SELECT 1 FROM playlists WHERE user_id=? AND name=?");
    $stmt->bind_param("is", $user_id, $name);
    $stmt->execute();
    if($stmt->get_result()->num_rows > 0){
        die("You already have a playlist with this name.");
    }
    $stmt->close();

    // Insert playlist
    $stmt = $conn->prepare("INSERT INTO playlists (user_id, name) VALUES (?, ?)");
    $stmt->bind_param("is", $user_id, $name);
    if($stmt->execute()){
        echo "Playlist created successfully!";
    } else {
        echo "Failed to create playlist: ".$stmt->error;
    }
} else {
    die("Invalid request.");
}
?>
