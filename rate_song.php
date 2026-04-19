<?php
session_start();
include 'db.php';

if(!isset($_SESSION['user_id'])){
    echo "Login to rate";
    exit;
}

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $user_id = $_SESSION['user_id'];
    $song_id = $_POST['song_id'] ?? 0;
    $rating = $_POST['rating'] ?? 0;

    if(!$song_id || $rating < 1 || $rating > 5){
        echo "Invalid rating";
        exit;
    }

    // Insert or update rating (safe without UNIQUE constraint)
    $check = $conn->prepare("SELECT id FROM ratings WHERE user_id=? AND song_id=? LIMIT 1");
    $check->bind_param("ii", $user_id, $song_id);
    $check->execute();
    $res = $check->get_result();

    if ($res && $res->num_rows > 0) {
        $stmt = $conn->prepare("UPDATE ratings SET rating=? WHERE user_id=? AND song_id=?");
        $stmt->bind_param("iii", $rating, $user_id, $song_id);
    } else {
        $stmt = $conn->prepare("INSERT INTO ratings (user_id, song_id, rating) VALUES (?,?,?)");
        $stmt->bind_param("iii", $user_id, $song_id, $rating);
    }

    if ($stmt->execute()) {
        echo "Rated successfully";
    } else {
        echo "Error: " . $stmt->error;
    }
}
?>
