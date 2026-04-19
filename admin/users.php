<?php
session_start();
include '../db.php';
if(!isset($_SESSION['admin_id'])) die("Unauthorized");

$result=$conn->query("SELECT id,username,role,created_at FROM users");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Users</title>
    <style>
        :root{
            --bg-1:#0f1218;
            --bg-2:#151a23;
            --card:#1b2230;
            --text:#e9eef6;
            --muted:#9aa6b2;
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
    </style>
</head>
<body>
<div class="page">
    <header>
        <a href="admin_dashboard.php">Back</a>
        <span>Users</span>
    </header>

    <h2>Users</h2>
    <table>
        <tr>
            <th>ID</th>
            <th>Username</th>
            <th>Role</th>
            <th>Joined</th>
        </tr>

        <?php while($u=$result->fetch_assoc()){ ?>
        <tr>
            <td><?= $u['id'] ?></td>
            <td><?= htmlspecialchars($u['username']) ?></td>
            <td><?= htmlspecialchars($u['role']) ?></td>
            <td><?= htmlspecialchars($u['created_at']) ?></td>
        </tr>
        <?php } ?>
    </table>
</div>
</body>
</html>
