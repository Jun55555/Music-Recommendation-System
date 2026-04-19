<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db.php';

$user_id = $_SESSION['user_id'] ?? null;
$is_admin = isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'superadmin'], true);
if ($is_admin && isset($_GET['debug']) && $_GET['debug'] === '1' && isset($_GET['user_id'])) {
    $user_id = (int) $_GET['user_id'];
}
if (!$user_id) {
    exit("User not logged in.");
}

$user_id = (int) $user_id;

// Content-based filtering using genre + artist overlap
$liked_stmt = $conn->prepare("
    SELECT s.id, s.title, s.genre_id, s.artist_id, a.name AS artist_name, g.name AS genre_name
    FROM likes l
    JOIN songs s ON l.song_id = s.id
    JOIN artists a ON s.artist_id = a.id
    JOIN genres g ON s.genre_id = g.id
    WHERE l.user_id = ?
");
$liked_stmt->bind_param("i", $user_id);
$liked_stmt->execute();
$liked_songs = $liked_stmt->get_result();

$liked_ids = [];
$genre_counts = [];
$artist_counts = [];

while ($row = $liked_songs->fetch_assoc()) {
    $liked_ids[] = (int) $row['id'];

    $g = (int) $row['genre_id'];
    $a = (int) $row['artist_id'];

    $genre_counts[$g] = ($genre_counts[$g] ?? 0) + 1;
    $artist_counts[$a] = ($artist_counts[$a] ?? 0) + 1;
}

if (empty($liked_ids)) {
    exit("<p>No liked songs yet. Like some songs to get recommendations.</p>");
}

$liked_ids_list = implode(',', $liked_ids);

// Pull candidate songs (exclude liked)
$candidate_sql = "
    SELECT s.id, s.title, s.genre_id, s.artist_id, a.name AS artist, g.name AS genre
    FROM songs s
    JOIN artists a ON s.artist_id = a.id
    JOIN genres g ON s.genre_id = g.id
    WHERE s.id NOT IN ($liked_ids_list)
";
$candidates = $conn->query($candidate_sql);

if (!$candidates || $candidates->num_rows === 0) {
    exit("<p>No recommendations available yet.</p>");
}

// Tune these weights to control influence
$genre_weight = 1.0;
$artist_weight = 1.2;

$scored = [];
while ($song = $candidates->fetch_assoc()) {
    $g = (int) $song['genre_id'];
    $a = (int) $song['artist_id'];

    $score = 0.0;
    if (isset($genre_counts[$g])) {
        $score += $genre_weight * $genre_counts[$g];
    }
    if (isset($artist_counts[$a])) {
        $score += $artist_weight * $artist_counts[$a];
    }

    if ($score > 0) {
        $song['score'] = $score;
        $scored[] = $song;
    }
}

usort($scored, function ($a, $b) {
    return $b['score'] <=> $a['score'];
});

echo "<h3>Recommended Songs:</h3>";
if (!empty($scored)) {
    echo "<ul>";
    $limit = 10;
    $count = 0;
    foreach ($scored as $song) {
        if ($count >= $limit) break;
        $title = htmlspecialchars($song['title']);
        $artist = htmlspecialchars($song['artist']);
        $genre = htmlspecialchars($song['genre']);
        echo "<li>{$title} - {$artist} ({$genre})</li>";
        $count++;
    }
    echo "</ul>";
} else {
    echo "<p>No recommendations available. Try liking more songs.</p>";
}

if (isset($_GET['debug']) && $_GET['debug'] === '1') {
    echo "<h4>Debug Scores</h4>";
    echo "<pre>";
    foreach ($scored as $song) {
        $id = (int) $song['id'];
        $title = $song['title'];
        $score = $song['score'];
        echo "song_id={$id} | score={$score} | title={$title}\n";
    }
    echo "</pre>";
}
?>
