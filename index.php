<?php
session_start();
include 'config.php';

$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    // Select `id` (always set), plus the role-specific ID columns and role
    $stmt = $conn->prepare("SELECT id, user_id, assessor_id, full_name, role, password FROM users WHERE email = ?");

    if ($stmt) {
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $storedPassword = $user['password'];
            $isValid = false;

            if (password_verify($password, $storedPassword)) {
                $isValid = true;
                if (password_needs_rehash($storedPassword, PASSWORD_DEFAULT)) {
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    $rehashStmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $rehashStmt->bind_param("si", $newHash, $user['id']);
                    $rehashStmt->execute();
                    $rehashStmt->close();
                }
            } elseif ($password === $storedPassword) {
                $isValid = true;
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $rehashStmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $rehashStmt->bind_param("si", $newHash, $user['id']);
                $rehashStmt->execute();
                $rehashStmt->close();
            }

            if ($isValid) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];

                if ($user['role'] === 'assessor') {
                    $_SESSION['assessor_id'] = $user['assessor_id'];
                } else {
                    $_SESSION['admin_id'] = $user['user_id'];
                }

                header("Location: main.php");
                exit();
            }

            $message = "Invalid email or password!";
        } else {
            $message = "Invalid email or password!";
        }

        $stmt->close();
    } else {
        $message = "Database query error.";
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>University Internship Result Management Portal</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="login-page">
    <div class="container">
        <h2>University Internship Result Portal</h2>
        <?php if ($message): ?>
            <div class="message <?php echo strpos($message, 'successful') !== false ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div id="loginContainer">
            <form id="loginForm" method="post" action="">
                <div class="input-container">
                    <input type="email" id="email" name="email" placeholder="Enter Email Address" required>
                    <input type="password" id="password" name="password" placeholder="Enter Password" required>
                </div>
                <button type="submit">Log In</button>
                <button type="button" class="cancel-btn" onclick="cancelLogin()">Cancel</button>
            </form>
        </div>
    </div>

    <script>
        function cancelLogin() {
            document.getElementById("loginForm").reset();
            alert("Login cancelled.");
        }
    </script>
</body>

</html>
