?>

<?php
$host = '127.0.0.1';
$username = "root";
$password = "root";
$database = "comp1044_database";  // <-- your DB name
$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}
?>