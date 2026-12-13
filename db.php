<?php
$conn = new mysqli("localhost", "root", "", "team rico");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>