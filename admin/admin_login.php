<?php
session_start();
include '../db.php';

$error = '';

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT * FROM users WHERE email=? AND role IN ('admin','superadmin')");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if($result->num_rows === 1){
        $user = $result->fetch_assoc();

        if(password_verify($password, $user['password'])){
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            header("Location: admin_dashboard.php");
            exit;
        }
    }

    $error = "Invalid admin credentials";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Login</title>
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
            min-height:100vh;
            display:flex;
            align-items:center;
            justify-content:center;
            padding:24px;
        }
        .card{
            width:min(420px, 92vw);
            background:linear-gradient(160deg, rgba(255,255,255,.06), rgba(255,255,255,.02));
            border:1px solid rgba(255,255,255,.08);
            box-shadow:0 18px 44px rgba(0,0,0,.35);
            padding:26px 22px;
            border-radius:18px;
            text-align:center;
        }
        h2{
            margin:0 0 14px 0;
            font-size:22px;
        }
        form{
            display:flex;
            flex-direction:column;
            gap:12px;
        }
        input{
            padding:10px 12px;
            border-radius:999px;
            border:1px solid rgba(255,255,255,.12);
            background:rgba(255,255,255,.04);
            color:var(--text);
            outline:none;
        }
        .password-wrap{
            position:relative;
        }
        .password-wrap input{
            width:100%;
            box-sizing:border-box;
            padding-right:42px;
        }
        .password-wrap > .toggle-password{
            position:absolute;
            right:10px;
            top:0;
            bottom:0;
            width:28px !important;
            display:flex;
            align-items:center;
            justify-content:center;
            border:none;
            background:transparent !important;
            box-shadow:none;
            color:var(--muted);
            cursor:pointer;
            margin:0 !important;
            left:auto !important;
            padding:0 !important;
            line-height:1;
            font-size:14px;
            z-index:2;
        }
        .toggle-password:hover{
            color:var(--text);
        }
        form > button[type="submit"]{
            padding:10px 14px;
            border-radius:999px;
            border:none;
            background:var(--accent);
            color:#0f1218;
            cursor:pointer;
            font-weight:600;
        }
        .error{
            color:var(--danger);
            margin-top:6px;
        }
    </style>
</head>
<body>
<div class="card">
    <h2>Admin Login</h2>
    <form method="POST">
        <input type="email" name="email" placeholder="Admin email" required>
        <div class="password-wrap">
            <input id="password" type="password" name="password" placeholder="Password" required>
            <button type="button" class="toggle-password" id="togglePassword" aria-label="Show password" aria-pressed="false">&#128065;</button>
        </div>
        <button type="submit">Login</button>
    </form>
    <?php if($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
</div>
<script>
const passwordInput = document.getElementById('password');
const togglePasswordBtn = document.getElementById('togglePassword');

togglePasswordBtn.addEventListener('click', () => {
    const show = passwordInput.type === 'password';
    passwordInput.type = show ? 'text' : 'password';
    togglePasswordBtn.innerHTML = show ? '&#128584;' : '&#128065;';
    togglePasswordBtn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    togglePasswordBtn.setAttribute('aria-pressed', show ? 'true' : 'false');
});
</script>
</body>
</html>
