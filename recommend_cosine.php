<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db.php';
$recommended_song_ids = [];

$is_admin = isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'superadmin'], true);
if (!isset($_SESSION['user_id']) && !($is_admin && isset($_GET['debug']) && $_GET['debug'] === '1' && isset($_GET['user_id']))) {
    echo "<p>Please login to see recommendations.</p>";
    return;
}

$user_id = (int) ($_SESSION['user_id'] ?? 0);
if ($is_admin && isset($_GET['debug']) && $_GET['debug'] === '1' && isset($_GET['user_id'])) {
    $user_id = (int) $_GET['user_id'];
}

// Content-based cosine similarity using genre + artist as features
$genre_weight = 1.0;
$artist_weight = 1.2;
$dislike_penalty = 1.0;
$play_signal_weight = 0.15;
$loop_signal_weight = 0.35;
$skip_signal_penalty = 0.75;

$profile = [];
$excluded_ids = [];

// Likes contribute a base weight
$liked_stmt = $conn->prepare("
    SELECT s.id, s.genre_id, s.artist_id
    FROM likes l
    JOIN songs s ON l.song_id = s.id
    WHERE l.user_id = ?
");
$liked_stmt->bind_param("i", $user_id);
$liked_stmt->execute();
$liked_res = $liked_stmt->get_result();

while ($row = $liked_res->fetch_assoc()) {
    $excluded_ids[] = (int) $row['id'];
    $g = (int) $row['genre_id'];
    $a = (int) $row['artist_id'];

    $g_key = "g:$g";
    $a_key = "a:$a";

    $profile[$g_key] = ($profile[$g_key] ?? 0) + (1.0 * $genre_weight);
    $profile[$a_key] = ($profile[$a_key] ?? 0) + (1.0 * $artist_weight);
}

// Dislikes should both exclude exact songs and reduce similar feature preference
$disliked_stmt = $conn->prepare("
    SELECT s.id, s.genre_id, s.artist_id
    FROM song_interactions si
    JOIN songs s ON si.song_id = s.id
    WHERE si.user_id = ? AND si.disliked = 1
");
$disliked_stmt->bind_param("i", $user_id);
$disliked_stmt->execute();
$disliked_res = $disliked_stmt->get_result();

while ($row = $disliked_res->fetch_assoc()) {
    $excluded_ids[] = (int) $row['id'];
    $g = (int) $row['genre_id'];
    $a = (int) $row['artist_id'];

    $g_key = "g:$g";
    $a_key = "a:$a";

    $profile[$g_key] = ($profile[$g_key] ?? 0) - ($dislike_penalty * $genre_weight);
    $profile[$a_key] = ($profile[$a_key] ?? 0) - ($dislike_penalty * $artist_weight);
}

// Play behavior adds implicit feedback signal
$available_interaction_cols = [];
$cols_res = $conn->query("SHOW COLUMNS FROM song_interactions");
if ($cols_res) {
    while ($c = $cols_res->fetch_assoc()) {
        $available_interaction_cols[$c['Field']] = true;
    }
}

$has_play_count = isset($available_interaction_cols['play_count']);
$has_loop_count = isset($available_interaction_cols['loop_count']);
$has_skipped = isset($available_interaction_cols['skipped']);

if ($has_play_count || $has_loop_count || $has_skipped) {
    $play_col = $has_play_count ? "si.play_count" : "0";
    $loop_col = $has_loop_count ? "si.loop_count" : "0";
    $skip_col = $has_skipped ? "si.skipped" : "0";

    $where_parts = [];
    if ($has_play_count) $where_parts[] = "si.play_count > 0";
    if ($has_loop_count) $where_parts[] = "si.loop_count > 0";
    if ($has_skipped) $where_parts[] = "si.skipped = 1";
    $interaction_filter = implode(" OR ", $where_parts);

    $interaction_stmt = $conn->prepare("
        SELECT s.genre_id, s.artist_id, {$play_col} AS play_count, {$loop_col} AS loop_count, {$skip_col} AS skipped
        FROM song_interactions si
        JOIN songs s ON si.song_id = s.id
        WHERE si.user_id = ? AND ({$interaction_filter})
    ");

    if ($interaction_stmt) {
        $interaction_stmt->bind_param("i", $user_id);
        $interaction_stmt->execute();
        $interaction_res = $interaction_stmt->get_result();

        while ($row = $interaction_res->fetch_assoc()) {
            $g = (int) $row['genre_id'];
            $a = (int) $row['artist_id'];
            $play_count = (int) $row['play_count'];
            $loop_count = (int) $row['loop_count'];
            $skipped = (int) $row['skipped'];

            $g_key = "g:$g";
            $a_key = "a:$a";

            // Cap values so one song cannot dominate the profile excessively.
            $play_boost = min($play_count, 20) * $play_signal_weight;
            $loop_boost = min($loop_count, 20) * $loop_signal_weight;
            $skip_penalty = $skipped ? $skip_signal_penalty : 0.0;
            $interaction_weight = $play_boost + $loop_boost - $skip_penalty;

            if ($interaction_weight !== 0.0) {
                $profile[$g_key] = ($profile[$g_key] ?? 0) + ($interaction_weight * $genre_weight);
                $profile[$a_key] = ($profile[$a_key] ?? 0) + ($interaction_weight * $artist_weight);
            }
        }
    }
}

// Ratings can add extra signal
$rating_stmt = $conn->prepare("
    SELECT s.id, s.genre_id, s.artist_id, r.rating
    FROM ratings r
    JOIN songs s ON r.song_id = s.id
    WHERE r.user_id = ? AND r.rating > 0
");
$rating_stmt->bind_param("i", $user_id);
$rating_stmt->execute();
$rating_res = $rating_stmt->get_result();

while ($row = $rating_res->fetch_assoc()) {
    $excluded_ids[] = (int) $row['id'];
    $g = (int) $row['genre_id'];
    $a = (int) $row['artist_id'];
    $weight = (int) $row['rating'];

    $g_key = "g:$g";
    $a_key = "a:$a";

    $profile[$g_key] = ($profile[$g_key] ?? 0) + ($weight * $genre_weight);
    $profile[$a_key] = ($profile[$a_key] ?? 0) + ($weight * $artist_weight);
}

if (empty($profile)) {
    echo "<p>No recommendations yet. Like, rate, or play some songs.</p>";
    return;
}

$profile_mag = 0.0;
foreach ($profile as $v) {
    $profile_mag += $v * $v;
}
$profile_mag = sqrt($profile_mag);

if ($profile_mag <= 0) {
    echo "<p>No recommendations yet. Like, rate, or play some songs.</p>";
    return;
}

$excluded_ids = array_unique($excluded_ids);
$excluded_ids_list = empty($excluded_ids) ? "0" : implode(',', $excluded_ids);

$songs_sql = "
    SELECT s.id, s.title, s.genre_id, s.artist_id, a.name AS artist
    FROM songs s
    JOIN artists a ON s.artist_id = a.id
    WHERE s.id NOT IN ($excluded_ids_list)
";
$songs_res = $conn->query($songs_sql);

if (!$songs_res || $songs_res->num_rows === 0) {
    echo "<p>No recommendations available.</p>";
    return;
}

$scored = [];
while ($song = $songs_res->fetch_assoc()) {
    $g = (int) $song['genre_id'];
    $a = (int) $song['artist_id'];

    $dot = 0.0;
    $g_key = "g:$g";
    $a_key = "a:$a";

    if (isset($profile[$g_key])) {
        $dot += $profile[$g_key] * $genre_weight;
    }
    if (isset($profile[$a_key])) {
        $dot += $profile[$a_key] * $artist_weight;
    }

    $song_mag = sqrt(($genre_weight * $genre_weight) + ($artist_weight * $artist_weight));
    $sim = ($song_mag > 0) ? $dot / ($profile_mag * $song_mag) : 0.0;

    if ($sim > 0) {
        $song['score'] = $sim;
        $scored[] = $song;
    }
}

usort($scored, function ($a, $b) {
    return $b['score'] <=> $a['score'];
});

if (!empty($randomize_recommendations)) {
    shuffle($scored);
}

echo "<ul class='recommend-list'>";
$limit = 10;
$count = 0;
foreach ($scored as $song) {
    if ($count >= $limit) break;
    $id = (int) $song['id'];
    $title = htmlspecialchars($song['title']);
    $artist = htmlspecialchars($song['artist']);
    $recommended_song_ids[] = $id;
    echo "
        <li>
            <a href='play_song.php?song_id=$id'>
                &#127925; $title - $artist
            </a>
        </li>
    ";
    $count++;
}
echo "</ul>";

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
