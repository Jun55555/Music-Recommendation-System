<?php
session_start();
include 'db.php';

$user_id = $_SESSION['user_id'] ?? 0;
$song_id = intval($_POST['song_id'] ?? 0);

if (!$user_id || !$song_id) exit("error");

// Check if interaction exists
$res = $conn->query("SELECT * FROM song_interactions WHERE user_id=$user_id AND song_id=$song_id");

if($res->num_rows > 0){
    // Fetch current liked status
    $row = $res->fetch_assoc();
    $newLiked = $row['liked'] ? 0 : 1;

    // Update liked status and reset dislike if necessary
    $conn->query("
        UPDATE song_interactions
        SET liked=$newLiked,
            disliked=0
        WHERE user_id=$user_id AND song_id=$song_id
    ");

    // Update likes table
    if($newLiked){
        $conn->query("INSERT IGNORE INTO likes (user_id,song_id) VALUES ($user_id,$song_id)");
        echo 'liked';
    } else {
        $conn->query("DELETE FROM likes WHERE user_id=$user_id AND song_id=$song_id");
        echo 'unliked';
    }

} else {
    // Create new interaction with liked=1
    $conn->query("
        INSERT INTO song_interactions (user_id,song_id,liked,disliked) 
        VALUES ($user_id,$song_id,1,0)
    ");
    $conn->query("INSERT INTO likes (user_id,song_id) VALUES ($user_id,$song_id)");
    echo 'liked';
}
?>
