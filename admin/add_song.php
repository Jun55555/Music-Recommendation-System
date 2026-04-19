<?php
session_start();
include '../db.php';

if(!isset($_SESSION['username']) || !in_array($_SESSION['role'], ['admin','superadmin'])){
    header("Location: login.php");
    exit;
}

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    $title = $_POST['title'] ?? '';
    $artist_name = $_POST['artist'] ?? '';
    $genre_name = $_POST['genre'] ?? '';

    if(empty($title) || empty($artist_name) || empty($genre_name) || !isset($_FILES['song_file'])){
        ?>
<!DOCTYPE html>
<html>
<head>
    <title>Error - Music Recommendation System</title>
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
        max-width:720px;
        margin:0 auto;
        padding:24px 20px 48px;
    }
    .error-container{
        display:flex;
        flex-direction:column;
        align-items:center;
        justify-content:center;
        gap:20px;
        padding:40px 24px;
        background:linear-gradient(160deg, rgba(255,92,92,.1), rgba(255,92,92,.05));
        border:1px solid rgba(255,92,92,.3);
        border-radius:16px;
        text-align:center;
    }
    .error-icon{
        font-size:48px;
        color:var(--danger);
    }
    .error-message{
        font-size:18px;
        font-weight:600;
        color:var(--danger);
        margin:0;
    }
    .error-submessage{
        font-size:14px;
        color:var(--muted);
        margin:0;
    }
    .return-link{
        display:inline-block;
        padding:10px 20px;
        background:linear-gradient(145deg, rgba(255,92,92,.15), rgba(255,92,92,.08));
        border:1px solid rgba(255,92,92,.4);
        border-radius:999px;
        color:var(--danger);
        text-decoration:none;
        font-weight:600;
        transition:transform .12s ease, box-shadow .2s ease, border-color .2s ease;
    }
    .return-link:hover{
        transform:translateY(-2px);
        border-color:rgba(255,92,92,.6);
        box-shadow:0 8px 22px rgba(255,92,92,.2);
    }
    </style>
</head>
<body>
<div class="page">
    <div class="error-container">
        <div class="error-icon">✕</div>
        <p class="error-message">All required fields must be filled</p>
        <p class="error-submessage">Please ensure song title, artist, genre, and song file are provided.</p>
        <a href="add_song.php" class="return-link">Try Again</a>
    </div>
</div>
</body>
</html>
        <?php
        exit;
    }

    $song_file = $_FILES['song_file']['name'];
    $song_tmp = $_FILES['song_file']['tmp_name'];

    $cover_file = $_FILES['cover_file']['name'] ?? null;
    $cover_tmp = $_FILES['cover_file']['tmp_name'] ?? null;

    // Ensure artist exists
    $stmt = $conn->prepare("SELECT id FROM artists WHERE name=?");
    $stmt->bind_param("s", $artist_name);
    $stmt->execute();
    $result = $stmt->get_result();
    if($result->num_rows > 0){
        $artist_id = $result->fetch_assoc()['id'];
    } else {
        $stmt = $conn->prepare("INSERT INTO artists (name) VALUES (?)");
        $stmt->bind_param("s", $artist_name);
        $stmt->execute();
        $artist_id = $stmt->insert_id;
    }

    // Ensure genre exists
    $stmt = $conn->prepare("SELECT id FROM genres WHERE name=?");
    $stmt->bind_param("s", $genre_name);
    $stmt->execute();
    $result = $stmt->get_result();
    if($result->num_rows > 0){
        $genre_id = $result->fetch_assoc()['id'];
    } else {
        $stmt = $conn->prepare("INSERT INTO genres (name) VALUES (?)");
        $stmt->bind_param("s", $genre_name);
        $stmt->execute();
        $genre_id = $stmt->insert_id;
    }

    // Upload song
    if(!is_dir("../songs")) mkdir("../songs", 0777, true);
    if(!move_uploaded_file($song_tmp, "../songs/".$song_file)){
        ?>
<!DOCTYPE html>
<html>
<head>
    <title>Error - Music Recommendation System</title>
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
        max-width:720px;
        margin:0 auto;
        padding:24px 20px 48px;
    }
    .error-container{
        display:flex;
        flex-direction:column;
        align-items:center;
        justify-content:center;
        gap:20px;
        padding:40px 24px;
        background:linear-gradient(160deg, rgba(255,92,92,.1), rgba(255,92,92,.05));
        border:1px solid rgba(255,92,92,.3);
        border-radius:16px;
        text-align:center;
    }
    .error-icon{
        font-size:48px;
        color:var(--danger);
    }
    .error-message{
        font-size:18px;
        font-weight:600;
        color:var(--danger);
        margin:0;
    }
    .error-submessage{
        font-size:14px;
        color:var(--muted);
        margin:0;
    }
    .return-link{
        display:inline-block;
        padding:10px 20px;
        background:linear-gradient(145deg, rgba(255,92,92,.15), rgba(255,92,92,.08));
        border:1px solid rgba(255,92,92,.4);
        border-radius:999px;
        color:var(--danger);
        text-decoration:none;
        font-weight:600;
        transition:transform .12s ease, box-shadow .2s ease, border-color .2s ease;
    }
    .return-link:hover{
        transform:translateY(-2px);
        border-color:rgba(255,92,92,.6);
        box-shadow:0 8px 22px rgba(255,92,92,.2);
    }
    </style>
</head>
<body>
<div class="page">
    <div class="error-container">
        <div class="error-icon">✕</div>
        <p class="error-message">Failed to upload song file</p>
        <p class="error-submessage">Please try again with a valid audio file.</p>
        <a href="add_song.php" class="return-link">Try Again</a>
    </div>
</div>
</body>
</html>
        <?php
        exit;
    }

    // Upload cover (optional)
    if($cover_file){
        if(!is_dir("../covers")) mkdir("../covers", 0777, true);
        if(!move_uploaded_file($cover_tmp, "../covers/".$cover_file)){
            $cover_file = null;
        }
    }

    // Insert into songs table
    $stmt = $conn->prepare("INSERT INTO songs (title, song_file, cover_file, artist_id, genre_id) VALUES (?,?,?,?,?)");
    $stmt->bind_param("sssii", $title, $song_file, $cover_file, $artist_id, $genre_id);

    if($stmt->execute()){
        ?>
<!DOCTYPE html>
<html>
<head>
    <title>Song Added - Music Recommendation System</title>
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
        max-width:720px;
        margin:0 auto;
        padding:24px 20px 48px;
    }
    .success-container{
        display:flex;
        flex-direction:column;
        align-items:center;
        justify-content:center;
        gap:20px;
        padding:40px 24px;
        background:linear-gradient(160deg, rgba(46,213,115,.1), rgba(46,213,115,.05));
        border:1px solid rgba(46,213,115,.3);
        border-radius:16px;
        text-align:center;
    }
    .success-icon{
        font-size:48px;
        color:var(--accent);
    }
    .success-message{
        font-size:18px;
        font-weight:600;
        color:var(--accent);
        margin:0;
    }
    .success-submessage{
        font-size:14px;
        color:var(--muted);
        margin:0;
    }
    .return-link{
        display:inline-block;
        padding:10px 20px;
        background:linear-gradient(145deg, rgba(46,213,115,.15), rgba(46,213,115,.08));
        border:1px solid rgba(46,213,115,.4);
        border-radius:999px;
        color:var(--accent);
        text-decoration:none;
        font-weight:600;
        transition:transform .12s ease, box-shadow .2s ease, border-color .2s ease;
    }
    .return-link:hover{
        transform:translateY(-2px);
        border-color:rgba(46,213,115,.6);
        box-shadow:0 8px 22px rgba(46,213,115,.2);
    }
    </style>
</head>
<body>
<div class="page">
    <div class="success-container">
        <div class="success-icon">✓</div>
        <p class="success-message">Song added successfully!</p>
        <p class="success-submessage">The song has been added to the system.</p>
        <a href="admin_dashboard.php" class="return-link">Return to Dashboard</a>
    </div>
</div>
</body>
</html>
        <?php
    } else {
        ?>
<!DOCTYPE html>
<html>
<head>
    <title>Error - Music Recommendation System</title>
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
        max-width:720px;
        margin:0 auto;
        padding:24px 20px 48px;
    }
    .error-container{
        display:flex;
        flex-direction:column;
        align-items:center;
        justify-content:center;
        gap:20px;
        padding:40px 24px;
        background:linear-gradient(160deg, rgba(255,92,92,.1), rgba(255,92,92,.05));
        border:1px solid rgba(255,92,92,.3);
        border-radius:16px;
        text-align:center;
    }
    .error-icon{
        font-size:48px;
        color:var(--danger);
    }
    .error-message{
        font-size:18px;
        font-weight:600;
        color:var(--danger);
        margin:0;
    }
    .error-submessage{
        font-size:14px;
        color:var(--muted);
        margin:0;
        word-break:break-word;
    }
    .return-link{
        display:inline-block;
        padding:10px 20px;
        background:linear-gradient(145deg, rgba(255,92,92,.15), rgba(255,92,92,.08));
        border:1px solid rgba(255,92,92,.4);
        border-radius:999px;
        color:var(--danger);
        text-decoration:none;
        font-weight:600;
        transition:transform .12s ease, box-shadow .2s ease, border-color .2s ease;
    }
    .return-link:hover{
        transform:translateY(-2px);
        border-color:rgba(255,92,92,.6);
        box-shadow:0 8px 22px rgba(255,92,92,.2);
    }
    </style>
</head>
<body>
<div class="page">
    <div class="error-container">
        <div class="error-icon">✕</div>
        <p class="error-message">Failed to insert song</p>
        <p class="error-submessage"><?= htmlspecialchars($stmt->error) ?></p>
        <a href="admin_dashboard.php" class="return-link">Return to Dashboard</a>
    </div>
</div>
</body>
</html>
        <?php
    }

} else {
    // HTML form with basic styling
    ?>
<!DOCTYPE html>
<html>
<head>
    <title>Add Song - Music Recommendation System</title>
    <style>
    :root{
        --bg-1:#0f1218;
        --bg-2:#151a23;
        --card:#1b2230;
        --text:#e9eef6;
        --muted:#9aa6b2;
        --accent:#2ed573;
    }
    body{
        margin:0;
        font-family:'Poppins', 'Segoe UI', sans-serif;
        background:radial-gradient(1200px 600px at 20% -10%, #1b2333 0%, #0f1218 60%);
        color:var(--text);
    }
    .page{
        max-width:720px;
        margin:0 auto;
        padding:24px 20px 48px;
    }
    header{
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
    header a{
        color:var(--text);
        text-decoration:none;
        padding:8px 12px;
        border-radius:999px;
        border:1px solid rgba(255,255,255,.12);
        display:inline-block;
    }
    header a:hover{
        border-color:rgba(255,255,255,.25);
    }
    header-title{
        text-align:center;
        margin:0;
        font-size:20px;
        letter-spacing:.4px;
        color:var(--text);
    }
    h2{
        margin:18px 0 10px;
        font-size:18px;
    }
    form{
        background:linear-gradient(160deg, rgba(255,255,255,.06), rgba(255,255,255,.02));
        width:100%;
        padding:22px;
        border-radius:16px;
        border:1px solid rgba(255,255,255,.08);
        box-shadow:0 18px 44px rgba(0,0,0,.35);
        margin-top:16px;
    }
    label{
        font-weight:600;
        font-size:13px;
        display:block;
        margin-top:10px;
        color:var(--muted);
    }
    input{
        width:100%;
        padding:10px 12px;
        margin-top:6px;
        border:1px solid rgba(255,255,255,.12);
        border-radius:999px;
        font-size:14px;
        background:rgba(255,255,255,.04);
        color:var(--text);
        outline:none;
        box-sizing:border-box;
    }
    input:focus{
        border-color:rgba(255,255,255,.25);
        background:rgba(255,255,255,.06);
    }
    button{
        width:100%;
        padding:10px;
        margin-top:20px;
        background:var(--accent);
        color:#0f1218;
        border:none;
        border-radius:999px;
        cursor:pointer;
        font-size:15px;
        font-weight:600;
        transition:transform .12s ease, box-shadow .2s ease;
    }
    button:hover{
        transform:translateY(-2px);
        box-shadow:0 8px 22px rgba(46,213,115,.3);
    }
</style>
</head>
<body>
<div class="page">
<header>
    <a href="admin_dashboard.php">Back</a>
    <h2 style="text-align:center; margin:0; font-size:20px; letter-spacing:.4px;">Add Song</h2>
    <div></div>
</header>

<form method="post" enctype="multipart/form-data">
    <label>Song Title:</label>
    <input type="text" name="title" required>

    <label>Artist:</label>
    <input type="text" name="artist" required>

    <label>Genre:</label>
    <input type="text" name="genre" required>

    <label>Song File (mp3):</label>
    <input type="file" name="song_file" accept="audio/*" required>

    <label>Cover Image (optional):</label>
    <input type="file" name="cover_file" accept="image/*">

    <button type="submit">Add Song</button>
</form>
</div>
</body>
</html>
    <?php
}
?>

