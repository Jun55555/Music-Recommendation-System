<?php
session_start();
include '../db.php';

$username = $_POST['username'];
$password = $_POST['password'];

$stmt = $conn->prepare("SELECT id, password, role FROM users WHERE username=?");
$stmt->bind_param("s",$username);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows === 1){
    $user = $result->fetch_assoc();

    if(password_verify($password, $user['password']) && 
       in_array($user['role'], ['admin','superadmin'])){

        $_SESSION['admin_id'] = $user['id'];
        $_SESSION['admin_role'] = $user['role'];

        header("Location: admin_dashboard.php");
        exit;
    }
}

die("Invalid admin credentials");
