<?php
// admin/login.php
session_start();

include_once "config.php"; 

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user = trim(filter_var($_POST['username'], FILTER_SANITIZE_STRING));
    $pass = trim($_POST['password']);

    if (!empty($user) && !empty($pass)) {
        try {
            $conn = new PDO("mysql:host=$host;dbname=$db_name", $username, $password);
            $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $query = "SELECT id, username, password_hash FROM admin_users WHERE username = :username LIMIT 1";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':username', $user);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Verify the submitted password against the database hash
                if (password_verify($pass, $row['password_hash'])) {
                    // Set up session variables
                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_user'] = $row['username'];

                    // Send user to the dashboard panel
                    header("Location: dashboard.php");
                    exit();
                } else {
                    $message = "Invalid username or password.";
                }
            } else {
                $message = "Invalid username or password.";
            }
        } catch(PDOException $e) {
            $message = "Login error: " . $e->getMessage();
        }
    } else {
        $message = "Please enter both username and password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login Panel</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="dashboard-container" style="max-width: 450px;">
    <div class="card">
        <h2>Dispatch Admin Sign In</h2>
        
        <?php if(!empty($message)): ?>
            <div class="alert error"><?php echo $message; ?></div>
        <?php endif; ?>

        <form action="index.php" method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required placeholder="Enter username">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Enter password" style="width:100%; padding:10px; border-radius:6px; border:1px solid #a5a4a4; box-sizing:border-box;">
            </div>
            <button type="submit" class="btn-submit">Sign In</button>
        </form>
        <p style="text-align:center; font-size:14px; margin-top:20px;">
            New system deployment? <a href="register.php" style="color:#007bff;">Create admin credentials</a>
        </p>
    </div>
</div>

</body>
</html>