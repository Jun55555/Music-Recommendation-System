<?php
session_start();
include 'db.php';

$user_id = $_SESSION['user_id'] ?? null;
$username = $_SESSION['username'] ?? null;
if(!$user_id) exit("User not logged in.");

$song_id = intval($_GET['song_id'] ?? 0);
if(!$song_id) exit("No song selected.");

// Fetch current song
$stmt = $conn->prepare("
    SELECT s.*, a.name AS artist, g.name AS genre
    FROM songs s
    JOIN artists a ON s.artist_id = a.id
    JOIN genres g ON s.genre_id = g.id
    WHERE s.id=?
");
$stmt->bind_param("i", $song_id);
$stmt->execute();
$current_song = $stmt->get_result()->fetch_assoc();
$stmt->close();
if(!$current_song) exit("Song not found.");

// Check if liked
$stmt = $conn->prepare("SELECT 1 FROM likes WHERE user_id=? AND song_id=?");
$stmt->bind_param("ii", $user_id, $song_id);
$stmt->execute();
$liked = $stmt->get_result()->num_rows > 0;
$stmt->close();

// Check if disliked
$disliked = false;
$stmt = $conn->prepare("SELECT 1 FROM song_interactions WHERE user_id=? AND song_id=? AND disliked=1");
if($stmt){
    $stmt->bind_param("ii", $user_id, $song_id);
    $stmt->execute();
    $disliked = $stmt->get_result()->num_rows > 0;
    $stmt->close();
}

// Current rating (1-5)
$current_rating = 0;
$stmt = $conn->prepare("SELECT rating FROM ratings WHERE user_id=? AND song_id=? LIMIT 1");
if($stmt){
    $stmt->bind_param("ii", $user_id, $song_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if($res && $row = $res->fetch_assoc()){
        $current_rating = (int) $row['rating'];
    }
    $stmt->close();
}

// User playlists
$playlists_result = $conn->query("SELECT id,name FROM playlists WHERE user_id=$user_id");

// Content-based recommendations
$genre_id = $current_song['genre_id'];
$stmt = $conn->prepare("
    SELECT s.*, a.name AS artist, g.name AS genre
    FROM songs s
    JOIN artists a ON s.artist_id = a.id
    JOIN genres g ON s.genre_id = g.id
    WHERE s.genre_id=? AND s.id<>? AND s.id NOT IN (SELECT song_id FROM likes WHERE user_id=?)
    ORDER BY s.id DESC
    LIMIT 10
");
$stmt->bind_param("iii", $genre_id, $song_id, $user_id);
$stmt->execute();
$genre_songs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Liked songs
$stmt = $conn->prepare("
    SELECT s.*, a.name AS artist, g.name AS genre
    FROM likes l
    JOIN songs s ON l.song_id = s.id
    JOIN artists a ON s.artist_id = a.id
    JOIN genres g ON s.genre_id = g.id
    WHERE l.user_id=? AND s.id<>?
    ORDER BY l.id DESC
    LIMIT 10
");
$stmt->bind_param("ii", $user_id, $song_id);
$stmt->execute();
$liked_songs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$recommended_song_ids = [];
?>
<!DOCTYPE html>
<html>
<head>
    <title><?= htmlspecialchars($current_song['title']) ?> - Music Player</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* === Modern Player UI (Player Page) === */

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

.header-spacer{
    height:1px;
}

.header-home{
    justify-self:start;
    margin:0;
    background:transparent;
    border:1px solid rgba(255,255,255,.12);
}


.profile-wrapper #profileMenu{
    padding:6px 10px;
    border-radius:999px;
    border:1px solid rgba(255,255,255,.12);
}

.player-container{
    margin-top:18px;
    padding:18px;
    border-radius:18px;
    background:linear-gradient(160deg, rgba(255,255,255,.05), rgba(255,255,255,.02));
    border:1px solid rgba(255,255,255,.08);
    box-shadow:0 18px 44px rgba(0,0,0,.35);
}

.song-details{
    align-items:center;
    gap:14px;
}

.song-title{
    font-size:20px;
    font-weight:600;
    color:var(--text);
}

.song-meta{
    color:var(--muted);
}

.audio-controls{
    margin-top:14px;
}

.player-container .audio-controls #playBtn{
    color:var(--text) !important;
}

.home-button{
    display:inline-block;
    margin-top:14px;
    text-decoration:none;
    padding:8px 14px;
    border-radius:999px;
    border:1px solid rgba(255,255,255,.12);
    color:var(--text);
}

.playlist-label{
    display:flex;
    align-items:center;
    gap:10px;
    margin-top:12px;
    color:var(--text);
}

#playlistSelect{
    padding:8px 12px;
    border-radius:999px;
    border:1px solid rgba(255,255,255,.12);
    background:linear-gradient(145deg, rgba(255,255,255,.04), rgba(255,255,255,.02));
    color:var(--text);
    outline:none;
}

#playlistSelect option{
    background:#151a23;
    color:var(--text);
}

#playlistSelect:focus{
    border-color:rgba(255,255,255,.25);
    box-shadow:0 8px 22px rgba(0,0,0,.2);
}

#newPlaylistForm input{
    padding:8px 12px;
    border-radius:999px;
    border:1px solid rgba(255,255,255,.12);
    background:rgba(255,255,255,.04);
    color:var(--text);
    outline:none;
}

#newPlaylistForm input::placeholder{
    color:var(--muted);
}

#newPlaylistForm button{
    padding:8px 14px;
    border-radius:999px;
    border:none;
    background:var(--accent);
    color:#0f1218;
    cursor:pointer;
}

.section-title{
    margin-top:26px;
    font-size:18px;
}

.cosine-recommend .recommend-list{
    list-style:none;
    padding:0;
    margin:12px 0 0;
    display:grid;
    grid-template-columns:repeat(auto-fill, minmax(200px, 1fr));
    gap:10px;
}

.cosine-recommend .recommend-list li{
    background:linear-gradient(160deg, rgba(255,255,255,.06), rgba(255,255,255,.02));
    border:1px solid rgba(255,255,255,.08);
    border-radius:12px;
    padding:10px 12px;
    transition:transform .12s ease, border-color .2s ease, box-shadow .2s ease;
}

.cosine-recommend .recommend-list li:hover{
    transform:translateY(-2px);
    border-color:rgba(255,255,255,.2);
    box-shadow:0 10px 24px rgba(0,0,0,.25);
}

.cosine-recommend .recommend-list a{
    color:var(--text);
    text-decoration:none;
    display:flex;
    align-items:center;
    gap:8px;
    font-size:14px;
}
.cosine-recommend .recommend-list a:visited{
    color:var(--text);
}

.grid-list{
    list-style:none;
    padding:0;
    margin:12px 0 0;
    display:grid;
    grid-template-columns:repeat(auto-fill, minmax(200px, 1fr));
    gap:10px;
}

.grid-list li{
    background:linear-gradient(160deg, rgba(255,255,255,.06), rgba(255,255,255,.02));
    border:1px solid rgba(255,255,255,.08);
    border-radius:12px;
    padding:10px 12px;
    transition:transform .12s ease, border-color .2s ease, box-shadow .2s ease;
}

.grid-list li:hover{
    transform:translateY(-2px);
    border-color:rgba(255,255,255,.2);
    box-shadow:0 10px 24px rgba(0,0,0,.25);
}

.grid-list a{
    color:var(--text);
    text-decoration:none;
    display:flex;
    align-items:center;
    gap:8px;
    font-size:14px;
}
.grid-list a:visited{
    color:var(--text);
}

.actions-wrap{
    display:flex;
    align-items:center;
    gap:14px;
    flex-wrap:wrap;
    margin-top:14px;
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
    padding:10px 16px;
    border-radius:999px;
    border:1px solid rgba(255,255,255,.12);
    background:linear-gradient(145deg, rgba(255,255,255,.04), rgba(255,255,255,.02));
    font-size:14px;
    letter-spacing:.2px;
    color:#e9eef6;
    cursor:pointer;
    transition:transform .12s ease, box-shadow .2s ease, border-color .2s ease;
    box-shadow:0 6px 18px rgba(0,0,0,.18);
}

.yt-btn span{
    font-size:13px;
    opacity:.85;
}

.icon{
    font-size:16px;
    line-height:1;
}

.like-btn .like-outline{
    color:#d9dee6;
    opacity:.8;
}

.like-btn.liked .like-filled{
    color:var(--accent);
}

.dislike-btn .dislike-outline{
    color:#d9dee6;
    opacity:.7;
}

.dislike-btn.disliked .dislike-filled{
    color:var(--danger);
}

.like-filled,
.dislike-filled{
    display:none;
}

.like-btn.liked .like-outline{ display:none; }
.like-btn.liked .like-filled{ display:inline; }
.dislike-btn.disliked .dislike-outline{ display:none; }
.dislike-btn.disliked .dislike-filled{ display:inline; }

.yt-btn:hover{
    transform:translateY(-1px);
    border-color:rgba(255,255,255,.25);
}

.yt-btn:active{
    transform:translateY(0);
}

.like-btn.liked{
    color:#2ed573;
    border-color:rgba(15,177,255,.6);
    box-shadow:0 8px 22px rgba(15,177,255,.2);
}

.dislike-btn.disliked{
    color:#ff5c5c;
    border-color:rgba(255,123,123,.6);
    box-shadow:0 8px 22px rgba(255,123,123,.18);
}

.rating-wrap{
    display:flex;
    align-items:center;
    gap:12px;
    padding:8px 14px;
    border-radius:999px;
    border:1px solid rgba(255,255,255,.12);
    background:linear-gradient(145deg, rgba(255,255,255,.04), rgba(255,255,255,.02));
    box-shadow:0 6px 18px rgba(0,0,0,.18);
}

.rating-wrap span{
    font-size:13px;
    color:#dfe6ef;
}

.stars{
    display:flex;
    gap:6px;
}

.star-btn{
    border:none;
    background:transparent;
    font-size:20px;
    color:#7f8792;
    cursor:pointer;
    transition:transform .12s ease, color .2s ease, text-shadow .2s ease;
}

.star-btn.active{
    color:#ffd166;
    text-shadow:0 0 12px rgba(255,209,102,.35);
}

.star-btn:hover{
    transform:scale(1.12);
    color:#ffe19a;
}

#ratingStatus{
    font-size:12px;
    color:#9be07e;
    min-width:42px;
}

    </style>
</head>
<body>
<div class="page">
<div class="header">
    <a href="index.php" class="home-button header-home">Home</a>
    <h2 class="header-title">Music Recommendation System</h2>
    <div class="profile-wrapper">
        <?php if($username): ?>
            <div id="profileMenu">
                Welcome, <?= htmlspecialchars($username) ?> &#9662;
            </div>
            <div id="profileDropdown">
                <a href="user_dashboard.php">Dashboard</a>
                <a href="auth/logout.php">Logout</a>
            </div>
        <?php else: ?>
            <a href="auth/login.php">Login</a>
            <a href="auth/register.php">Signup</a>
        <?php endif; ?>
    </div>
</div>

<h3 class="section-title">Recommended For You (Based on Your Preferences)</h3>

<div class="recommendations cosine-recommend">
    <?php
        // Prevent multiple includes
        if(!defined('COSINE_RECOMMEND_INCLUDED')){
            define('COSINE_RECOMMEND_INCLUDED', true);
            include 'recommend_cosine.php';
        }
    ?>
</div>

<h2 class="section-title">Now Playing: <?= htmlspecialchars($current_song['title']) ?></h2>


<div class="player-container">
    <!-- Song Details -->
    <div class="song-details">
        <img src="covers/<?= $current_song['cover_file'] ?: 'default.png' ?>" class="cover" alt="cover">
        <div class="info">
            <div class="song-title"><?= htmlspecialchars($current_song['title']) ?></div>
            <div class="song-meta"><?= htmlspecialchars($current_song['artist']) ?> | <?= htmlspecialchars($current_song['genre']) ?></div>
        </div>
    </div>

    <!-- Audio Player -->
    <div class="audio-controls">
        <button id="playBtn">&#9658;</button>
        <div class="progress-container">
            <div class="progress"></div>
        </div>
        <span id="time">0:00</span>
        <input type="range" id="volume" min="0" max="1" step="0.01" value="0.5">
    </div>

    <div class="actions-wrap">
    <div class="yt-actions">
    <button id="likeBtn" class="yt-btn like-btn <?= $liked ? 'liked' : '' ?>" aria-pressed="<?= $liked ? 'true' : 'false' ?>">
        <span class="icon like-outline">&#9825;</span>
        <span class="icon like-filled">&#9829;</span>
        <span>Like</span>
    </button>

    <button id="dislikeBtn" class="yt-btn dislike-btn <?= $disliked ? 'disliked' : '' ?>" aria-pressed="<?= $disliked ? 'true' : 'false' ?>">
        <span class="icon dislike-outline">&#128078;</span>
        <span class="icon dislike-filled">&#128078;</span>
        <span>Dislike</span>
    </button>
</div>

  <div class="rating-wrap">
      <span>Your Rating</span>
    <div class="stars" data-current="<?= (int) $current_rating ?>">
        <?php for($i=1; $i<=5; $i++): ?>
            <button class="star-btn <?= $i <= $current_rating ? 'active' : '' ?>" data-rating="<?= $i ?>" type="button">&#9733;</button>
        <?php endfor; ?>
    </div>
      <span id="ratingStatus"></span>
  </div>
  </div>

    <label class="playlist-label">Add to Playlist:
        <select id="playlistSelect">
            <option value="">--Select--</option>
            <?php while($pl = $playlists_result->fetch_assoc()): ?>
                <option value="<?= $pl['id'] ?>"><?= htmlspecialchars($pl['name']) ?></option>
            <?php endwhile; ?>
            <option value="new">+ Create New Playlist</option>
        </select>
    </label>

    <form id="newPlaylistForm" style="display:none;">
        <input type="text" name="playlist_name" placeholder="Playlist Name" required>
        <button type="submit">Create</button>
    </form>

    <audio src="songs/<?= $current_song['song_file'] ?>" id="audio"></audio>
</div>

<h3 class="section-title">Recommended Songs (Same Genre)</h3>
<?php if($genre_songs): ?>
    <ul class="grid-list">
        <?php foreach($genre_songs as $s): ?>
            <li>
                <a href="play_song.php?song_id=<?= $s['id'] ?>">
                    &#127925; <?= htmlspecialchars($s['title']) ?> - <?= htmlspecialchars($s['artist']) ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
<?php else: ?>
    <p>No recommendations available.</p>
<?php endif; ?>

<h3 class="section-title">Your Liked Songs</h3>
<?php if($liked_songs): ?>
    <ul class="grid-list">
        <?php foreach($liked_songs as $s): ?>
            <li>
                <a href="play_song.php?song_id=<?= $s['id'] ?>">
                    &#127925; <?= htmlspecialchars($s['title']) ?> - <?= htmlspecialchars($s['artist']) ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
<?php else: ?>
    <p>No liked songs yet.</p>
<?php endif; ?>

<?php
$explore_excluded_ids = [(int) $song_id];
foreach($recommended_song_ids as $id){
    $explore_excluded_ids[] = (int) $id;
}
foreach($genre_songs as $s){
    $explore_excluded_ids[] = (int) $s['id'];
}
foreach($liked_songs as $s){
    $explore_excluded_ids[] = (int) $s['id'];
}
$explore_excluded_ids = array_values(array_unique($explore_excluded_ids));
$explore_excluded_ids_list = implode(',', $explore_excluded_ids);

$explore_result = $conn->query("
    SELECT s.id, s.title, a.name AS artist
    FROM songs s
    JOIN artists a ON s.artist_id = a.id
    WHERE s.id NOT IN ($explore_excluded_ids_list)
    ORDER BY RAND()
    LIMIT 10
");
?>

<h3 class="section-title">Explore More Songs</h3>
<?php if($explore_result && $explore_result->num_rows > 0): ?>
    <ul class="grid-list">
        <?php while($s = $explore_result->fetch_assoc()): ?>
            <li>
                <a href="play_song.php?song_id=<?= (int) $s['id'] ?>">
                    &#127925; <?= htmlspecialchars($s['title']) ?> - <?= htmlspecialchars($s['artist']) ?>
                </a>
            </li>
        <?php endwhile; ?>
    </ul>
<?php else: ?>
    <p>No more songs to explore right now.</p>
<?php endif; ?>

<script>
const audio = document.getElementById('audio');
const playBtn = document.getElementById('playBtn');
const progressContainer = document.querySelector('.progress-container');
const progress = document.querySelector('.progress');
const timeDisplay = document.getElementById('time');
const volumeSlider = document.getElementById('volume');
const likeBtn = document.getElementById('likeBtn');
const dislikeBtn = document.getElementById('dislikeBtn');
const playlistSelect = document.getElementById('playlistSelect');
const newPlaylistForm = document.getElementById('newPlaylistForm');
const starButtons = document.querySelectorAll('.star-btn');
const ratingStatus = document.getElementById('ratingStatus');

// Autoplay after page load
window.addEventListener('DOMContentLoaded', () => {
    audio.volume = 0.5;
    audio.play().catch(()=>{}); 
    playBtn.textContent='❚❚';
});

// Play / Pause
playBtn.addEventListener('click', () => {
    if(audio.paused){
        audio.play();
        playBtn.textContent='❚❚';
    } else {
        audio.pause();
        playBtn.textContent='▶';
    }
});

// Progress update
audio.addEventListener('timeupdate', () => {
    const percent = (audio.currentTime / audio.duration) * 100;
    progress.style.width = percent + '%';
    const min = Math.floor(audio.currentTime/60);
    const sec = Math.floor(audio.currentTime % 60).toString().padStart(2,'0');
    timeDisplay.textContent = `${min}:${sec}`;
});

// Seek
progressContainer.addEventListener('click', e => {
    const rect = progressContainer.getBoundingClientRect();
    audio.currentTime = ((e.clientX - rect.left)/rect.width)*audio.duration;
});

// Volume
volumeSlider.addEventListener('input', e => { audio.volume = e.target.value; });

// LIKE
likeBtn.addEventListener('click', () => {
    fetch('like_song.php', {
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'song_id=<?= $song_id ?>'
    })
    .then(res => res.text())
    .then(data => {
        if(data === 'liked'){
            likeBtn.classList.add('liked');
            likeBtn.setAttribute('aria-pressed', 'true');

            // 👇 clear dislike visually
            dislikeBtn.classList.remove('disliked');
            dislikeBtn.setAttribute('aria-pressed', 'false');
        }
        else if(data === 'unliked'){
            likeBtn.classList.remove('liked');
            likeBtn.setAttribute('aria-pressed', 'false');
        }
    });
});

// DISLIKE
dislikeBtn.addEventListener('click', () => {
    fetch('dislike_song.php', {
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'song_id=<?= $song_id ?>'
    })
    .then(res => res.text())
    .then(data => {
        if(data === 'disliked'){
            dislikeBtn.classList.add('disliked');
            dislikeBtn.setAttribute('aria-pressed', 'true');

            // 👇 clear like visually
            likeBtn.classList.remove('liked');
            likeBtn.setAttribute('aria-pressed', 'false');
        }
        else if(data === 'undisliked'){
            dislikeBtn.classList.remove('disliked');
            dislikeBtn.setAttribute('aria-pressed', 'false');
        }
    });
});

// RATING
starButtons.forEach(btn => {
    btn.addEventListener('click', () => {
        const rating = btn.getAttribute('data-rating');
        fetch('rate_song.php', {
            method:'POST',
            headers:{'Content-Type':'application/x-www-form-urlencoded'},
            body:'song_id=<?= $song_id ?>&rating='+encodeURIComponent(rating)
        })
        .then(res => res.text())
        .then(() => {
            starButtons.forEach(b => {
                const val = parseInt(b.getAttribute('data-rating'), 10);
                if (val <= rating) b.classList.add('active');
                else b.classList.remove('active');
            });
            ratingStatus.textContent = 'Saved';
            setTimeout(() => { ratingStatus.textContent = ''; }, 1200);
        });
    });
});

// Playlist handling
playlistSelect.addEventListener('change', () => {
    const val = playlistSelect.value;
    if(val==='new'){ newPlaylistForm.style.display='block'; }
    else if(val){ 
        fetch('add_to_playlist.php',{
            method:'POST',
            headers:{'Content-Type':'application/x-www-form-urlencoded'},
            body:'song_id=<?= $song_id ?>&playlist_id='+val
        }).then(res=>res.text()).then(alert);
    } else { newPlaylistForm.style.display='none'; }
});

newPlaylistForm.addEventListener('submit', e=>{
    e.preventDefault();
    const name = newPlaylistForm.playlist_name.value;
    fetch('create_playlist.php',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'song_id=<?= $song_id ?>&playlist_name='+encodeURIComponent(name)
    }).then(res=>res.text()).then(msg=>{
        alert(msg);
        location.reload();
    });
});
<?php if($username): ?>
const profileMenu = document.getElementById('profileMenu');
const profileDropdown = document.getElementById('profileDropdown');
profileMenu.addEventListener('click', function(){
    profileDropdown.style.display = profileDropdown.style.display === 'block' ? 'none' : 'block';
});
window.addEventListener('click', function(e){
    if(!profileMenu.contains(e.target) && !profileDropdown.contains(e.target)){
        profileDropdown.style.display = 'none';
    }
});
<?php endif; ?>
fetch('actions/track_play.php', {
  method:'POST',
  headers:{'Content-Type':'application/x-www-form-urlencoded'},
  body:'song_id=<?= $song_id ?>'
});
audio.addEventListener('ended', () => {
    fetch('actions/track_loop.php', {
      method:'POST',
      headers:{'Content-Type':'application/x-www-form-urlencoded'},
      body:'song_id=<?= $song_id ?>'
    });
    audio.currentTime = 0;
    audio.play();
});
audio.addEventListener('timeupdate', () => {
    if(audio.currentTime > 5 && audio.currentTime < audio.duration - 5 && audio.paused){
        fetch('actions/track_skip.php', {
          method:'POST',
          headers:{'Content-Type':'application/x-www-form-urlencoded'},
          body:'song_id=<?= $song_id ?>'
        });
    }
});

</script>
</div>
</body>
</html>




