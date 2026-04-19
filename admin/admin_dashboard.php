<?php
session_start();
include '../db.php';

// Only allow admins
if(!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin','superadmin'])){
    die("Access denied");
}

// Fetch all songs
$songs_result = $conn->query("
    SELECT s.id, s.title, a.name AS artist, g.name AS genre
    FROM songs s
    JOIN artists a ON s.artist_id = a.id
    JOIN genres g ON s.genre_id = g.id
    ORDER BY s.id DESC
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>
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
        header{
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
        .header-home{
            justify-self:start;
            color:var(--text);
            text-decoration:none;
            padding:8px 12px;
            border-radius:999px;
            border:1px solid rgba(255,255,255,.12);
            display:inline-block;
        }
        .header-home:hover{
            border-color:rgba(255,255,255,.25);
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
        h2{
            margin:22px 0 10px;
            font-size:18px;
            text-align:left;
        }
        table{
            width:100%;
            border-collapse:collapse;
            background:linear-gradient(160deg, rgba(255,255,255,.06), rgba(255,255,255,.02));
            border:1px solid rgba(255,255,255,.08);
            border-radius:16px;
            overflow:hidden;
            box-shadow:0 18px 44px rgba(0,0,0,.35);
        }
        th, td{
            padding:10px;
            border-bottom:1px solid rgba(255,255,255,.08);
            text-align:left;
            font-size:14px;
        }
        th{
            color:var(--muted);
            font-weight:500;
            background:rgba(255,255,255,.03);
        }
        tr:last-child td{
            border-bottom:none;
        }
        .action-links a{
            color:var(--text);
            text-decoration:none;
            margin-right:10px;
            font-size:13px;
        }
        .action-links a:last-child{
            margin-right:0;
        }
        .action-links a:hover{
            text-decoration:underline;
        }
        .action-links a.delete{
            color:var(--danger);
        }
    </style>
</head>
<body>
<div class="page">
<header>
    <a href="../index.php" class="header-home">Home</a>
    <h1 class="header-title">Welcome, <?= htmlspecialchars($_SESSION['username']) ?></h1>
    <div class="header-spacer"></div>
</header>

<nav>
    <ul>
        <li><a href="add_song.php">Add Song</a></li>
        <li><a href="view_users.php">View Users</a></li>
        <li><a href="admin_logout.php">Logout</a></li>
    </ul>
</nav>

<h2>All Songs</h2>

<table>
    <tr>
        <th>ID</th>
        <th>Title</th>
        <th>Artist</th>
        <th>Genre</th>
        <th>Actions</th>
    </tr>
    <?php while($song = $songs_result->fetch_assoc()): ?>
        <tr>
            <td><?= $song['id'] ?></td>
            <td><?= htmlspecialchars($song['title']) ?></td>
            <td><?= htmlspecialchars($song['artist']) ?></td>
            <td><?= htmlspecialchars($song['genre']) ?></td>
            <td class="action-links">
                <a href="edit_song.php?id=<?= $song['id'] ?>">Edit</a>
                <a class="delete" href="delete_song.php?id=<?= $song['id'] ?>" onclick="return confirm('Are you sure?')">Delete</a>
            </td>
        </tr>
    <?php endwhile; ?>
</table>

</div>
</body>
</html>
