<?php
session_start();
include 'db.php';

// Only allow logged-in users
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit;
}

$user_id  = intval($_SESSION['user_id']); // ensure it's integer
$username = $_SESSION['username'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>User Dashboard</title>
    <style>
        :root{
            --bg-1:#0f1218;
            --bg-2:#151a23;
            --card:#1b2230;
            --text:#e9eef6;
            --muted:#9aa6b2;
            --accent:#2ed573;
            --danger:#ff5c5c;
        }
        body{
            margin:0;
            font-family:'Poppins', 'Segoe UI', sans-serif;
            background:radial-gradient(1200px 600px at 20% -10%, #1b2333 0%, #0f1218 60%);
            color:var(--text);
        }
        .page{
            max-width:980px;
            margin:0 auto;
            padding:24px 20px 48px;
        }
        .header{
            display:grid;
            grid-template-columns:auto 1fr auto;
            align-items:center;
            gap:12px;
            padding:14px 16px;
            background:linear-gradient(135deg, rgba(255,255,255,.05), rgba(255,255,255,.02));
            border:1px solid rgba(255,255,255,.08);
            border-radius:16px;
            box-shadow:0 14px 40px rgba(0,0,0,.35);
        }
        .header-title{
            text-align:center;
            margin:0;
            font-size:20px;
            letter-spacing:.4px;
            color:var(--text);
        }
        .home-button{
            display:inline-block;
            text-decoration:none;
            padding:8px 14px;
            border-radius:999px;
            border:1px solid rgba(255,255,255,.12);
            color:var(--text);
            background:transparent;
        }
        nav{
            margin-top:14px;
        }
        nav ul{
            list-style:none;
            padding:0;
            display:flex;
            justify-content:flex-end;
            gap:10px;
            margin:0;
        }
        nav ul li a{
            color:var(--text);
            text-decoration:none;
            padding:8px 12px;
            border-radius:999px;
            border:1px solid rgba(255,255,255,.12);
            display:inline-block;
        }
        nav ul li a:hover{
            border-color:rgba(255,255,255,.25);
        }
        section{
            margin-top:18px;
            background:linear-gradient(160deg, rgba(255,255,255,.06), rgba(255,255,255,.02));
            padding:18px;
            border-radius:16px;
            border:1px solid rgba(255,255,255,.08);
            box-shadow:0 18px 44px rgba(0,0,0,.35);
        }
        h2{
            margin:0 0 10px 0;
            font-size:18px;
        }
        table{
            width:100%;
            border-collapse:collapse;
            margin-top:8px;
        }
        th, td{
            padding:10px;
            border-bottom:1px solid rgba(255,255,255,.08);
            text-align:left;
        }
        th{
            color:var(--muted);
            font-weight:500;
        }
        button{
            padding:6px 10px;
            border-radius:999px;
            border:1px solid rgba(255,255,255,.12);
            background:transparent;
            color:var(--text);
            cursor:pointer;
        }
        h3{
            display:flex;
            justify-content:space-between;
            align-items:center;
            margin:14px 0 6px;
        }
        h3 button{
            color:var(--danger);
            border-color:rgba(255,92,92,.6);
        }
        ul{
            list-style:none;
            padding:0;
            margin:10px 0 0;
        }
        li{
            padding:8px 10px;
            border-radius:10px;
            border:1px solid rgba(255,255,255,.08);
            background:rgba(255,255,255,.02);
            display:flex;
            justify-content:space-between;
            align-items:center;
            gap:10px;
            margin-bottom:8px;
        }
    </style>
</head>
<body>
<div class="page">
<div class="header">
    <a href="index.php" class="home-button">Home</a>
    <h1 class="header-title">Welcome, <?= htmlspecialchars($username) ?></h1>
    <div></div>
</div>

<nav>
    <ul>
        <li><a href="auth/logout.php">Logout</a></li>
    </ul>
</nav>

<!-- Liked Songs Section -->
<section id="liked">
    <h2>Liked Songs</h2>
    <?php
    $liked_songs = $conn->query("
        SELECT s.id, s.title, s.song_file, a.name AS artist
        FROM likes l
        JOIN songs s ON l.song_id = s.id
        JOIN artists a ON s.artist_id = a.id
        WHERE l.user_id = $user_id
    ");

    if ($liked_songs && $liked_songs->num_rows > 0) {
        echo "<table>
                <tr><th>Title</th><th>Artist</th><th>Action</th></tr>";
        while ($song = $liked_songs->fetch_assoc()) {
            echo "<tr>
                    <td>{$song['title']}</td>
                    <td>{$song['artist']}</td>
                    <td>
                        <button onclick=\"unlikeSong({$song['id']})\">Unlike</button>
                    </td>
                  </tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No liked songs yet.</p>";
    }
    ?>
</section>

<!-- Ratings Section -->
<section id="ratings">
    <h2>Ratings</h2>
    <?php
    $ratings = $conn->query("
        SELECT s.title, a.name AS artist, r.rating
        FROM ratings r
        JOIN songs s ON r.song_id = s.id
        JOIN artists a ON s.artist_id = a.id
        WHERE r.user_id = $user_id
    ");

    if ($ratings && $ratings->num_rows > 0) {
        echo "<table>
                <tr><th>Song</th><th>Artist</th><th>Rating</th></tr>";
        while ($row = $ratings->fetch_assoc()) {
            echo "<tr>
                    <td>{$row['title']}</td>
                    <td>{$row['artist']}</td>
                    <td>{$row['rating']}</td>
                  </tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No ratings yet.</p>";
    }
    ?>
</section>

<!-- Playlists Section -->
<section id="playlists">
    <h2>Your Playlists</h2>
    <?php
    $playlists = $conn->query("SELECT id, name FROM playlists WHERE user_id=$user_id");

    if ($playlists && $playlists->num_rows > 0) {
        while ($pl = $playlists->fetch_assoc()) {
            echo "<h3>{$pl['name']} 
                    <button onclick=\"deletePlaylist({$pl['id']})\">Delete Playlist</button>
                  </h3>";

            $songs = $conn->query("
                SELECT s.id, s.title, a.name AS artist
                FROM playlist_items ps
                JOIN songs s ON ps.song_id = s.id
                JOIN artists a ON s.artist_id = a.id
                WHERE ps.playlist_id={$pl['id']}
            ");

            if ($songs && $songs->num_rows > 0) {
                echo "<ul>";
                while ($s = $songs->fetch_assoc()) {
                    echo "<li>{$s['title']} ({$s['artist']})
                            <button onclick=\"removeFromPlaylist({$pl['id']}, {$s['id']})\">Remove</button>
                          </li>";
                }
                echo "</ul>";
            } else {
                echo "<p>Playlist is empty.</p>";
            }
        }
    } else {
        echo "<p>No playlists yet.</p>";
    }
    ?>
</section>

<script>
function unlikeSong(song_id){
    fetch('unlike_song.php', {
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'song_id=' + song_id
    }).then(res => res.text())
      .then(msg => alert(msg));
}

function removeFromPlaylist(playlist_id, song_id){
    fetch('remove_from_playlist.php', {
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'playlist_id=' + playlist_id + '&song_id=' + song_id
    }).then(res => res.text())
      .then(msg => alert(msg));
}

function deletePlaylist(playlist_id){
    if (!confirm("Are you sure you want to delete this playlist?")) return;
    fetch('delete_playlist.php', {
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'playlist_id=' + playlist_id
    }).then(res => res.text())
      .then(msg => {
          alert(msg);
          location.reload();
      });
}
</script>

</div>
</body>
</html>
