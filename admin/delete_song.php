<?php
include '../db.php';
$id=$_GET['id'];

$conn->query("DELETE FROM songs WHERE id=$id");
header("Location: admin_dashboard.php");
