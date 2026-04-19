<?php
include '../db.php';

$errors = [];
if($_POST){
    $u = trim($_POST['username'] ?? '');
    $e = trim($_POST['email'] ?? '');
    $pw = $_POST['password'] ?? '';
    $first = trim($_POST['first_name'] ?? '');
    $middle = trim($_POST['middle_name'] ?? '');
    $last = trim($_POST['last_name'] ?? '');

    if($first === '') $errors[] = "First name is required.";
    if($last === '') $errors[] = "Last name is required.";
    if($u === '') $errors[] = "Username is required.";

    $email_ok = true;
    if(!filter_var($e, FILTER_VALIDATE_EMAIL)){
        $email_ok = false;
    }
    if(strlen($e) > 254){
        $email_ok = false;
    }
    if(strpos($e, '..') !== false){
        $email_ok = false;
    }
    if(!preg_match('/^[^@]{1,64}@[^@]+\\.[^@]{2,}$/', $e)){
        $email_ok = false;
    }
    if(!$email_ok){
        $errors[] = "Email must be a valid format (e.g., name@example.com).";
    }

    $isStrong = (
        strlen($pw) >= 8 &&
        preg_match('/[A-Z]/', $pw) &&
        preg_match('/[a-z]/', $pw) &&
        preg_match('/[0-9]/', $pw) &&
        preg_match('/[^A-Za-z0-9]/', $pw)
    );
    if(!$isStrong){
        $errors[] = "Password must be at least 8 characters and include upper, lower, number, and symbol.";
    }

    if(empty($errors)){
        $stmt = $conn->prepare("SELECT 1 FROM users WHERE username=? LIMIT 1");
        if(!$stmt){
            $errors[] = "Database error checking username: " . $conn->error;
        } else {
            $stmt->bind_param("s", $u);
            $stmt->execute();
            $res = $stmt->get_result();
            if($res && $res->num_rows > 0){
                $errors[] = "Username is already taken.";
            }
            $stmt->close();
        }
    }

    if(empty($errors)){
        $stmt = $conn->prepare("SELECT 1 FROM users WHERE email=? LIMIT 1");
        if(!$stmt){
            $errors[] = "Database error checking email: " . $conn->error;
        } else {
            $stmt->bind_param("s", $e);
            $stmt->execute();
            $res = $stmt->get_result();
            if($res && $res->num_rows > 0){
                $errors[] = "Email is already registered.";
            }
            $stmt->close();
        }
    }

    if(empty($errors)){
        $p = password_hash($pw, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users(username,email,password,first_name,middle_name,last_name) VALUES(?,?,?,?,?,?)");
        if(!$stmt){
            $errors[] = "Database error creating account: " . $conn->error . " (Make sure users table has first_name, middle_name, last_name columns.)";
        } else {
            $stmt->bind_param("ssssss", $u, $e, $p, $first, $middle, $last);
            $stmt->execute();
            header("Location: login.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Signup</title>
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
        .home-link{
            position:fixed;
            top:20px;
            left:20px;
            padding:8px 12px;
            border-radius:999px;
            border:1px solid rgba(255,255,255,.15);
            color:var(--text);
            text-decoration:none;
            background:rgba(255,255,255,.04);
            z-index:5;
        }
        .home-link:hover{
            border-color:rgba(255,255,255,.28);
        }
        .auth-container{
            width:min(420px, 92vw);
            margin:60px auto;
            padding:26px 22px;
            border-radius:18px;
            background:linear-gradient(160deg, rgba(255,255,255,.06), rgba(255,255,255,.02));
            border:1px solid rgba(255,255,255,.08);
            box-shadow:0 18px 44px rgba(0,0,0,.35);
            text-align:center;
            min-height:520px;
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
        input::placeholder{
            color:var(--muted);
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
        .auth-link{
            margin-top:14px;
            color:var(--muted);
        }
        .auth-link a{
            color:var(--text);
            text-decoration:none;
            border-bottom:1px solid rgba(255,255,255,.2);
        }
        .auth-errors{
            text-align:left;
            background:rgba(255,92,92,.12);
            border:1px solid rgba(255,92,92,.35);
            color:#ffd2d2;
            padding:10px 12px;
            border-radius:12px;
            font-size:13px;
        }
    </style>
</head>
<body>
<a class="home-link" href="../index.php">Home</a>

<div class="auth-container">
    <h2>Create Account</h2>

    <form method="POST">
        <?php if(!empty($errors)): ?>
            <div class="auth-errors">
                <?php foreach($errors as $err): ?>
                    <div><?= htmlspecialchars($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <input name="first_name" required placeholder="First Name" value="<?= htmlspecialchars($first ?? '') ?>">
        <input name="middle_name" placeholder="Middle Name (Optional)" value="<?= htmlspecialchars($middle ?? '') ?>">
        <input name="last_name" required placeholder="Last Name" value="<?= htmlspecialchars($last ?? '') ?>">
        <input name="username" required placeholder="Username" value="<?= htmlspecialchars($u ?? '') ?>">
        <input name="email" type="email" required placeholder="Email" value="<?= htmlspecialchars($e ?? '') ?>">
        <div class="password-wrap">
            <input id="password" name="password" type="password" required placeholder="Password">
            <button type="button" class="toggle-password" id="togglePassword" aria-label="Show password" aria-pressed="false">&#128065;</button>
        </div>
        <button type="submit">Signup</button>
    </form>

    <p class="auth-link">
        Already have an account? <a href="login.php">Login</a>
    </p>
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
