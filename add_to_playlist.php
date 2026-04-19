<?php
session_start();
include 'db.php';

if(!isset($_SESSION['user_id'])){
    die("You must be logged in to add to playlist.");
}

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $user_id = $_SESSION['user_id'];
    $song_id = intval($_POST['song_id'] ?? 0);
    $playlist_id = intval($_POST['playlist_id'] ?? 0);

    if(!$song_id || !$playlist_id){
        die("Invalid song or playlist.");
    }

    // Enforce ownership: users can only modify their own playlists
    $own = $conn->prepare("SELECT 1 FROM playlists WHERE id=? AND user_id=? LIMIT 1");
    $own->bind_param("ii", $playlist_id, $user_id);
    $own->execute();
    if($own->get_result()->num_rows === 0){
        $own->close();
        http_response_code(403);
        die("Unauthorized playlist access.");
    }
    $own->close();

    // Check if the song is already in the playlist
    $stmt = $conn->prepare("SELECT 1 FROM playlist_items WHERE playlist_id=? AND song_id=?");
    $stmt->bind_param("ii", $playlist_id, $song_id);
    $stmt->execute();
    if($stmt->get_result()->num_rows > 0){
        die("Song already in playlist.");
    }
    $stmt->close();

    // Insert into playlist_items
    $stmt = $conn->prepare("INSERT INTO playlist_items (playlist_id, song_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $playlist_id, $song_id);
    if($stmt->execute()){
        echo "Song added to playlist successfully!";
    } else {
        echo "Failed to add song: ".$stmt->error;
    }
} else {
    die("Invalid request.");
}
?>
