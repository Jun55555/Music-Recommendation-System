<?php
session_start();
include '../db.php';

// Only admins
if(!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin','superadmin'])){
    die("Access denied");
}

// Get song ID from URL or POST
$id = $_POST['song_id'] ?? $_GET['id'] ?? null;
if(!$id){
    die("Invalid song ID.");
}

// Fetch song info
$stmt = $conn->prepare("
    SELECT s.*, a.name AS artist_name, g.name AS genre_name 
    FROM songs s
    JOIN artists a ON s.artist_id = a.id
    JOIN genres g ON s.genre_id = g.id
    WHERE s.id=?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$song = $stmt->get_result()->fetch_assoc();
if(!$song){
    die("Song not found.");
}

// Handle form submission
if($_SERVER['REQUEST_METHOD'] === 'POST'){

    $title = $_POST['title'] ?? '';
    $artist_name = $_POST['artist'] ?? '';
    $genre_name = $_POST['genre'] ?? '';

    if(empty($title) || empty($artist_name) || empty($genre_name)){
        die("All required fields must be filled.");
    }

    // 1. Ensure artist exists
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

    // 2. Ensure genre exists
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

    // 3. Handle song file upload
    $song_file = $song['song_file']; // default old file
    if(isset($_FILES['song_file']) && !empty($_FILES['song_file']['tmp_name']) && $_FILES['song_file']['error'] === UPLOAD_ERR_OK){
        if(!is_dir("../songs")) mkdir("../songs", 0777, true);
        $song_file = basename($_FILES['song_file']['name']);
        if(!move_uploaded_file($_FILES['song_file']['tmp_name'], "../songs/".$song_file)){
            die("Failed to upload song file.");
        }
    }

    // 4. Handle cover file upload
    $cover_file = $song['cover_file']; // default old cover
    if(isset($_FILES['cover_file']) && !empty($_FILES['cover_file']['tmp_name']) && $_FILES['cover_file']['error'] === UPLOAD_ERR_OK){
        if(!is_dir("../covers")) mkdir("../covers", 0777, true);
        $cover_file = basename($_FILES['cover_file']['name']);
        if(!move_uploaded_file($_FILES['cover_file']['tmp_name'], "../covers/".$cover_file)){
            $cover_file = $song['cover_file']; // fallback
        }
    }

    // 5. Update song in DB with controlled lock wait and retry
    $conn->query("SET SESSION innodb_lock_wait_timeout = 30");
    $attempts = 0;
    $maxAttempts = 3;
    $updated = false;

    while(!$updated && $attempts < $maxAttempts){
        $stmt = $conn->prepare("UPDATE songs SET title=?, song_file=?, cover_file=?, artist_id=?, genre_id=? WHERE id=? LIMIT 1");
        $stmt->bind_param("sssiii", $title, $song_file, $cover_file, $artist_id, $genre_id, $id);

        if($stmt->execute()){
            $updated = true;
            break;
        }

        if($conn->errno === 1205){
            $attempts++;
            if($attempts >= $maxAttempts){
                die("Failed to update song after waiting for lock: ".$stmt->error);
            }
            sleep(1);
            continue;
        }

        die("Failed to update song: ".$stmt->error);
    }

    if($updated){
        echo <<<HTML
<!DOCTYPE html>
<html>
<head>
    <title>Edit Song</title>
    <style>
        body{margin:0;font-family:Poppins,Segoe UI,sans-serif;background:radial-gradient(1200px 600px at 20% -10%, #1b2333 0%, #0f1218 60%);color:#e9eef6;}
        .page{max-width:680px;margin:0 auto;padding:40px 20px;}
        .card{background:linear-gradient(160deg, rgba(255,255,255,.06), rgba(255,255,255,.02));border:1px solid rgba(255,255,255,.08);border-radius:18px;box-shadow:0 18px 44px rgba(0,0,0,.35);padding:24px;text-align:center;}
        .btn{display:inline-block;margin-top:14px;text-decoration:none;padding:8px 14px;border-radius:999px;border:1px solid rgba(255,255,255,.12);color:#e9eef6;}
    </style>
</head>
<body>
    <div class="page">
        <div class="card">
            <h2>Song updated successfully!</h2>
            <a class="btn" href="admin_dashboard.php">Back to Dashboard</a>
        </div>
    </div>
</body>
</html>
HTML;
        exit;
    } else {
        die("Failed to update song: ".$stmt->error);
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Song</title>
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
            grid-template-columns:auto 1fr;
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
        }
    </style>
</head>
<body>
<div class="page">
    <header>
        <a href="admin_dashboard.php">Back</a>
        <span>Edit Song</span>
    </header>

    <h2>Edit Song</h2>
    <form method="post" enctype="multipart/form-data" action="?id=<?= urlencode($id) ?>">
        <input type="hidden" name="song_id" value="<?= (int)$id ?>">
        <label>Title:</label>
        <input type="text" name="title" value="<?= htmlspecialchars($song['title']) ?>" required>

        <label>Artist:</label>
        <input type="text" name="artist" value="<?= htmlspecialchars($song['artist_name']) ?>" required>

        <label>Genre:</label>
        <input type="text" name="genre" value="<?= htmlspecialchars($song['genre_name']) ?>" required>

        <label>Song File (leave empty to keep current):</label>
        <input type="file" name="song_file" accept="audio/*">

        <label>Cover Image (leave empty to keep current):</label>
        <input type="file" name="cover_file" accept="image/*">

        <button type="submit">Update Song</button>
    </form>
</div>
</body>
</html>
