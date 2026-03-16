<<<<<<< HEAD:Project/connection.php
?>

<?php
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'internshipdb';  // <-- your DB name
$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}
=======
?>

<?php
$host = '127.0.0.1';
$username = "root";
$password = "";
$database = "internshipdb";  // <-- your DB name
$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}
>>>>>>> fbd9ba6ba937a07df83b87dba1a456883360db5d:connection.php
?>