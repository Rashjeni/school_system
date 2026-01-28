<?php
session_start();

// Redirect logged-in users to their dashboards
if(isset($_SESSION['role'])){
    if($_SESSION['role'] == 'admin'){
        header("Location: admin/dashboard.php");
    } else if($_SESSION['role'] == 'teacher'){
        header("Location: teacher/dashboard.php");
    } else if($_SESSION['role'] == 'student'){
        header("Location: student/dashboard.php");
    } else if($_SESSION['role'] == 'principal'){
        header("Location: principal/dashboard.php");
    } else if($_SESSION['role'] == 'section_head'){
        header("Location: section_head/dashboard.php");
    }
    exit;
} 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome - Hindu College Colombo</title>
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
        <div class="card text-center">
            <h1>Welcome to Hindu College Colombo</h1>
            <p>Please log in to access your dashboard.</p>
            <a href="login.php" class="btn btn-primary mt-md">Login Now</a>
        </div>
    </div>

    <footer class="footer">
        <p>&copy; <?php echo date("Y"); ?> Hindu College Colombo. All rights reserved.</p>
    </footer>
    <script src="assets/js/script.js"></script>
</body>
</html>
