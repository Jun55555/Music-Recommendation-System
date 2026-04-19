<?php
session_start();
include '../db.php';

$id=$_SESSION['user_id'];

if($_POST){
    $conn->query("UPDATE users SET username='$_POST[name]' WHERE id=$id");
}
$u=$conn->query("SELECT * FROM users WHERE id=$id")->fetch_assoc();
?>
<form method="POST">
<input name="name" value="<?= $u['username'] ?>">
<button>Update</button>
</form>
