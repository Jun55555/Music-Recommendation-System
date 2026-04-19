<?php
$conn = new mysqli("localhost","root","","music_database");
if($conn->connect_error){
    die("DB Error");
}
?>
