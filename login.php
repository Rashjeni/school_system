<?php
session_start();
include 'config/db.php';

if(isset($_POST['login'])){
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    // Get user from DB
    $res = mysqli_query($conn, "SELECT * FROM users WHERE username='$username'");
    if(mysqli_num_rows($res) > 0){
        $user = mysqli_fetch_assoc($res);

        // Verify password (supports both hashed and plain text for backward compatibility)
        $password_valid = false;
        if(password_verify($password, $user['password'])) {
            $password_valid = true;
        } else if($password == $user['password']) {
            // Fallback for old plain text passwords (backward compatibility)
            $password_valid = true;
        }

        if($password_valid){
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            // Redirect based on role
            if($user['role'] == 'admin'){
                header("Location: admin/dashboard.php");
            } else if($user['role'] == 'teacher'){
                header("Location: teacher/dashboard.php");
            } else if($user['role'] == 'student'){
                // Get student ID from students table
                $student_query = mysqli_query($conn, "SELECT id FROM students WHERE user_id = '{$user['id']}'");
                if(mysqli_num_rows($student_query) > 0) {
                    $student_data = mysqli_fetch_assoc($student_query);
                    $_SESSION['student_id'] = $student_data['id'];
                }
                header("Location: student/dashboard.php");
            } else if($user['role'] == 'principal'){
                header("Location: principal/dashboard.php");
            } else if($user['role'] == 'section_head'){
                header("Location: section_head/dashboard.php");
            }
            exit;
        } else {
            $error = "Incorrect password!";
        }
    } else {
        $error = "User not found!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Hindu College Colombo</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="navbar-brand">Hindu College Colombo</a>
        <div class="menu-toggle" id="mobile-menu">
            <span class="bar"></span>
            <span class="bar"></span>
            <span class="bar"></span>
        </div>
        <ul class="nav-links" id="nav-links">
            <li><a href="login.php">Login</a></li>
        </ul>
    </nav>

    <div class="container">
        <div class="card">
            <div class="card-header">
<h2>Login</h2>
            </div>
            <div class="card-body">
                <?php if(isset($error)): ?>
                    <div class="alert alert-danger">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
<form method="post">
                    <div class="form-group">
                        <label for="username">Username:</label>
                        <input type="text" id="username" name="username" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Password:</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    <button type="submit" name="login" class="btn btn-primary">Login</button>
</form>
            </div>
        </div>
    </div>

    <footer class="footer">
        <p>&copy; <?php echo date("Y"); ?> Hindu College Colombo. All rights reserved.</p>
    </footer>
    <script src="assets/js/script.js"></script>
</body>
</html>
