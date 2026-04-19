<?php
session_start();
include 'db.php';

$user_id = $_SESSION['user_id'] ?? null;
$username = $_SESSION['username'] ?? null;
$search = trim($_GET['q'] ?? '');
$cosine_recommend_html = '';

if($user_id){
    $randomize_recommendations = true;
    ob_start();
    if(!defined('COSINE_RECOMMEND_INCLUDED')){
        define('COSINE_RECOMMEND_INCLUDED', true);
        include 'recommend_cosine.php';
    }
    $cosine_recommend_html = trim(ob_get_clean());
}

// Fetch songs with optional search filter
if($search !== ''){
    $stmt = $conn->prepare("
        SELECT s.*, a.name AS artist, g.name AS genre
        FROM songs s
        JOIN artists a ON s.artist_id = a.id
        JOIN genres g ON s.genre_id = g.id
        WHERE s.title LIKE ? OR a.name LIKE ? OR g.name LIKE ?
        ORDER BY s.title ASC
    ");
    $like = "%$search%";
    $stmt->bind_param("sss", $like, $like, $like);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("
        SELECT s.*, a.name AS artist, g.name AS genre
        FROM songs s
        JOIN artists a ON s.artist_id = a.id
        JOIN genres g ON s.genre_id = g.id
        ORDER BY RAND()
    ");
}

// Fetch liked songs for the logged-in user
$liked_songs = [];
$disliked_songs = [];
if($user_id){
    $res = $conn->query("SELECT song_id FROM likes WHERE user_id=$user_id");
    while($row = $res->fetch_assoc()) $liked_songs[] = $row['song_id'];
    
    // Fetch disliked songs
    $res = $conn->query("SELECT song_id FROM song_interactions WHERE user_id=$user_id AND disliked=1");
    if($res) {
        while($row = $res->fetch_assoc()) $disliked_songs[] = $row['song_id'];
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Music Recommendation System</title>
    <link rel="stylesheet" href="css/style.css">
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
            padding:0;
        }

        .page{
            max-width:980px;
            margin:0 auto;
            padding:24px 20px 48px;
        }

        .header{
            display:grid;
            grid-template-columns:1fr auto 1fr;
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

        .header-spacer{
            height:1px;
        }

        .auth-link{
            display:inline-block;
            padding:8px 12px;
            border-radius:999px;
            border:1px solid rgba(255,255,255,.12);
            color:var(--text);
            text-decoration:none;
            margin-left:8px;
        }

        .auth-link:hover{
            border-color:rgba(255,255,255,.25);
        }

        .section-title{
            margin-top:26px;
            font-size:18px;
        }
        .search-form{
            margin-top:18px;
            display:flex;
            gap:10px;
            flex-wrap:wrap;
        }
        .search-input{
            flex:1;
            min-width:220px;
            padding:10px 14px;
            border-radius:999px;
            border:1px solid rgba(255,255,255,.14);
            background:rgba(255,255,255,.04);
            color:var(--text);
            outline:none;
        }
        .search-input::placeholder{
            color:var(--muted);
        }
        .search-btn{
            padding:10px 16px;
            border-radius:999px;
            border:1px solid rgba(255,255,255,.14);
            background:rgba(255,255,255,.08);
            color:var(--text);
            cursor:pointer;
        }
        .clear-btn{
            display:inline-block;
            padding:10px 16px;
            border-radius:999px;
            border:1px solid rgba(255,255,255,.14);
            color:var(--text);
            text-decoration:none;
            background:rgba(255,255,255,.03);
        }
        .recommendations{
            margin-top:12px;
            margin-bottom:8px;
            padding:14px 16px;
            border-radius:14px;
            border:1px solid rgba(255,255,255,.08);
            background:linear-gradient(160deg, rgba(255,255,255,.05), rgba(255,255,255,.02));
            box-shadow:0 12px 28px rgba(0,0,0,.25);
        }
        .recommend-list{
            margin:0;
            padding-left:18px;
        }
        .recommend-list li{
            margin:8px 0;
        }
        .recommend-list a{
            color:var(--text);
            text-decoration:none;
        }
        .recommend-list a:hover{
            text-decoration:underline;
        }

        .song {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px;
            background: linear-gradient(160deg, rgba(255,255,255,.06), rgba(255,255,255,.02));
            margin-bottom: 12px;
            border-radius: 14px;
            border:1px solid rgba(255,255,255,.08);
            box-shadow:0 12px 28px rgba(0,0,0,.25);
        }
        .song-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .cover {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 10px;
        }
        .play-btn-inline {
            padding: 8px 12px;
            border: none;
            border-radius: 999px;
            background: rgba(255,255,255,.08);
            color: var(--text);
            cursor: pointer;
            border:1px solid rgba(255,255,255,.12);
        }
        .yt-actions{
            display:flex;
            align-items:center;
            gap:10px;
        }
        .yt-btn{
            display:flex;
            align-items:center;
            gap:8px;
            padding:8px 14px;
            border-radius:999px;
            border:1px solid rgba(255,255,255,.12);
            background:linear-gradient(145deg, rgba(255,255,255,.04), rgba(255,255,255,.02));
            font-size:13px;
            letter-spacing:.2px;
            color:#e9eef6;
            cursor:pointer;
            transition:transform .12s ease, box-shadow .2s ease, border-color .2s ease;
            box-shadow:0 6px 18px rgba(0,0,0,.18);
        }
        .yt-btn span{
            font-size:12px;
            opacity:.85;
        }
        .yt-btn:hover{
            transform:translateY(-1px);
            border-color:rgba(255,255,255,.25);
        }
        .icon{
            font-size:15px;
            line-height:1;
        }
        .like-btn .like-outline{
            color:#d9dee6;
            opacity:.8;
        }
        .like-btn.liked{
            color:#2ed573;
            border-color:rgba(46,213,115,.6);
            box-shadow:0 8px 22px rgba(46,213,115,.2);
        }
        .like-btn.liked .like-outline{ display:none; }
        .like-btn.liked .like-filled{ display:inline; }
        .like-filled{ display:none; }
        .dislike-btn .dislike-outline{
            color:#d9dee6;
            opacity:.7;
        }
        .dislike-btn.disliked{
            color:#ff5c5c;
            border-color:rgba(255,92,92,.6);
            box-shadow:0 8px 22px rgba(255,92,92,.18);
        }
        .dislike-btn.disliked .dislike-outline{ display:none; }
        .dislike-btn.disliked .dislike-filled{ display:inline; }
        .dislike-filled{ display:none; }
    </style>
</head>
<body>
<div class="page">
<div class="header">
    <div class="header-spacer"></div>
    <h2 class="header-title">Music Recommendation System</h2>
    <div style="position:relative;">
        <?php if($username): ?>
            <div id="profileMenu" style="cursor:pointer;">
                Welcome, <?= htmlspecialchars($username) ?> &#9662;
            </div>
            <div id="profileDropdown" style="display:none; position:absolute; right:0; background:#333; color:white; border-radius:5px; overflow:hidden; margin-top:5px;">
                <a href="user_dashboard.php" style="display:block; padding:10px; text-decoration:none; color:white;">Dashboard</a>
                <a href="auth/logout.php" style="display:block; padding:10px; text-decoration:none; color:white;">Logout</a>
            </div>
        <?php else: ?>
            <a href="auth/login.php" class="auth-link">Login</a>
            <a href="auth/register.php" class="auth-link">Signup</a>
        <?php endif; ?>
    </div>
</div>

<form class="search-form" method="GET" action="index.php">
    <input
        class="search-input"
        type="text"
        name="q"
        value="<?= htmlspecialchars($search) ?>"
        placeholder="Search by song, artist, or genre"
    >
    <button class="search-btn" type="submit">Search</button>
    <?php if($search !== ''): ?>
        <a class="clear-btn" href="index.php">Clear</a>
    <?php endif; ?>
</form>

<?php if($user_id && strpos($cosine_recommend_html, "<li>") !== false): ?>
<h3 class="section-title">Recommended For You (Based on Your Preferences)</h3>
<div class="recommendations cosine-recommend">
    <?= $cosine_recommend_html ?>
</div>
<?php endif; ?>

<h3 class="section-title"><?= $search !== '' ? 'Search Results' : 'All Songs' ?></h3>
<?php if($result && $result->num_rows > 0): ?>
<?php while($song = $result->fetch_assoc()): ?>
<div class="song" data-id="<?= $song['id'] ?>">
    <div class="song-info">
        <img src="covers/<?= $song['cover_file'] ?: 'default.png' ?>" class="cover" alt="cover">
        <div>
            <div class="song-title"><?= htmlspecialchars($song['title']) ?></div>
            <div class="song-meta"><?= htmlspecialchars($song['artist']) ?> | <?= htmlspecialchars($song['genre']) ?></div>
        </div>
        <!-- Play button now redirects to play_song.php -->
        <button class="play-btn-inline" onclick="window.location.href='play_song.php?song_id=<?= $song['id'] ?>'">▶</button>
    </div>
    <div style="display:flex; gap:5px;">
    <?php if($user_id): ?>
                <div class="yt-actions">
            <button class="yt-btn like-btn <?= in_array($song['id'], $liked_songs) ? 'liked' : '' ?>" aria-pressed="<?= in_array($song['id'], $liked_songs) ? 'true' : 'false' ?>">
                <span class="icon like-outline">&#9825;</span>
                <span class="icon like-filled">&#9829;</span>
                <span>Like</span>
            </button>

            <button class="yt-btn dislike-btn <?= in_array($song['id'], $disliked_songs) ? 'disliked' : '' ?>" aria-pressed="<?= in_array($song['id'], $disliked_songs) ? 'true' : 'false' ?>">
                <span class="icon dislike-outline">&#128078;</span>
                <span class="icon dislike-filled">&#128078;</span>
                <span>Dislike</span>
            </button>
        </div>

    <?php endif; ?>
    </div>
</div>
<?php endwhile; ?>
<?php else: ?>
<p>No songs found for "<?= htmlspecialchars($search) ?>".</p>
<?php endif; ?>

<script>
<?php if($username): ?>
const profileMenu = document.getElementById('profileMenu');
const profileDropdown = document.getElementById('profileDropdown');

profileMenu.addEventListener('click', function(){
    profileDropdown.style.display =
        profileDropdown.style.display === 'block' ? 'none' : 'block';
});

window.addEventListener('click', function(e){
    if(!profileMenu.contains(e.target) && !profileDropdown.contains(e.target)){
        profileDropdown.style.display = 'none';
    }
});
<?php endif; ?>

/* =========================
   LIKE BUTTON (INSTAGRAM STYLE)
========================= */
document.querySelectorAll('.like-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const songDiv = btn.closest('.song');
        const songId = songDiv.dataset.id;
        const dislikeBtn = songDiv.querySelector('.dislike-btn');

        fetch('like_song.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'song_id=' + songId
        })
        .then(res => res.text())
        .then(status => {
            if(status === 'liked'){
                btn.classList.add('liked');
                btn.setAttribute('aria-pressed', 'true');

                if(dislikeBtn){
                    dislikeBtn.classList.remove('disliked');
                    dislikeBtn.setAttribute('aria-pressed', 'false');
                }
            }
            else if(status === 'unliked'){
                btn.classList.remove('liked');
                btn.setAttribute('aria-pressed', 'false');
            }
        });
    });
});

/* =========================
   DISLIKE BUTTON
========================= */
document.querySelectorAll('.dislike-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const songDiv = btn.closest('.song');
        const songId = songDiv.dataset.id;
        const likeBtn = songDiv.querySelector('.like-btn');

        fetch('dislike_song.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'song_id=' + songId
        })
        .then(res => res.text())
        .then(status => {
            if(status === 'disliked'){
                btn.classList.add('disliked');
                btn.setAttribute('aria-pressed', 'true');

                if(likeBtn){
                    likeBtn.classList.remove('liked');
                    likeBtn.setAttribute('aria-pressed', 'false');
                }
            }
            else if(status === 'undisliked'){
                btn.classList.remove('disliked');
                btn.setAttribute('aria-pressed', 'false');
            }
        });
    });
});
</script>
</div>
</body>
</html>






