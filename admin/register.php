<?php
// admin/register.php
include_once "config.php"; 
$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user = trim(filter_var($_POST['username'], FILTER_SANITIZE_STRING));
    $pass = trim($_POST['password']);

    if (!empty($user) && !empty($pass)) {
        try {
            $conn = new PDO("mysql:host=$host;dbname=$db_name", $username, $password);
            $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // Securely hash the password
            $hashed_password = password_hash($pass, PASSWORD_BCRYPT);

            // Insert into database
            $query = "INSERT INTO admin_users (username, password_hash) VALUES (:username, :password_hash)";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':username', $user);
            $stmt->bindParam(':password_hash', $hashed_password);

            if ($stmt->execute()) {
                $message = "Account created successfully! <a href='login.php'>Login here</a>";
                $message_type = "success";
            }
        } catch(PDOException $e) {
            if ($e->getCode() == 23000) { // Duplicate entry error code
                $message = "Username already exists.";
            } else {
                $message = "Registration failed: " . $e->getMessage();
            }
            $message_type = "error";
        }
    } else {
        $message = "Please fill in all fields.";
        $message_type = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Admin Account</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="dashboard-container" style="max-width: 450px;">
    <div class="card">
        <h2>Create Admin Account</h2>
        
        <?php if(!empty($message)): ?>
            <div class="alert <?php echo $message_type; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <form action="register.php" method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required placeholder="e.g., admin_manager">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="••••••••" style="width:100%; padding:10px; border-radius:6px; border:1px solid #a5a4a4; box-sizing:border-box;">
            </div>
            <button type="submit" class="btn-submit">Register Admin</button>
        </form>
        <p style="text-align:center; font-size:14px; margin-top:20px;">
            Already have an account? <a href="index.php" style="color:#007bff;">Log in</a>
        </p>
    </div>
</div>

</body>
</html>