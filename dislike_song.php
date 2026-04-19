<?php
session_start();
include 'db.php';

$user_id = $_SESSION['user_id'] ?? 0;
$song_id = intval($_POST['song_id'] ?? 0);

if (!$user_id || !$song_id) exit("error");

// Check if interaction exists
$res = $conn->query("SELECT * FROM song_interactions WHERE user_id=$user_id AND song_id=$song_id");

if($res->num_rows > 0){
    // Fetch current disliked status
    $row = $res->fetch_assoc();
    $newDisliked = $row['disliked'] ? 0 : 1;

    // Update disliked status and reset like if necessary
    $conn->query("
        UPDATE song_interactions
        SET disliked=$newDisliked,
            liked=0
        WHERE user_id=$user_id AND song_id=$song_id
    ");

    // Update likes table
    if($newDisliked){
        $conn->query("DELETE FROM likes WHERE user_id=$user_id AND song_id=$song_id");
        echo 'disliked';
    } else {
        echo 'undisliked';
    }

} else {
    // Create new interaction with disliked=1
    $conn->query("
        INSERT INTO song_interactions (user_id,song_id,liked,disliked) 
        VALUES ($user_id,$song_id,0,1)
    ");
    echo 'disliked';
}
?>
