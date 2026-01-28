<?php
include '../config/db.php';
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'principal'){
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch principal details
$principal_query = mysqli_query($conn, "SELECT p.*, u.username 
                                        FROM principals p
                                        JOIN users u ON p.user_id = u.id
                                        WHERE p.user_id = '$user_id'");
$principal_data = mysqli_fetch_assoc($principal_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Hindu College Colombo</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <a href="dashboard.php" class="navbar-brand">Hindu College Colombo</a>
        <div class="menu-toggle" id="mobile-menu">
            <span class="bar"></span>
            <span class="bar"></span>
            <span class="bar"></span>
        </div>
        <ul class="nav-links" id="nav-links">
            <li><a href="profile.php">My Profile</a></li>
            <li><a href="view_students.php">View Students</a></li>
            <li><a href="view_teachers.php">View Teachers</a></li>
            <li><a href="view_section_heads.php">View Section Heads</a></li>
            <li><a href="manage_requests.php">Manage Requests</a></li>
            <li><a href="../logout.php" class="btn btn-danger">Logout</a></li>
        </ul>
    </nav>

    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>Principal Profile</h2>
            </div>
            <div class="card-body">
                <p><strong>Full Name:</strong> <?php echo htmlspecialchars($principal_data['full_name']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($principal_data['email'] ?? 'N/A'); ?></p>
                <p><strong>Phone:</strong> <?php echo htmlspecialchars($principal_data['phone'] ?? 'N/A'); ?></p>
                <p><strong>Login Username:</strong> <?php echo htmlspecialchars($principal_data['username']); ?></p>
            </div>
        </div>
    </div>

    <footer class="footer">
        <p>&copy; <?php echo date("Y"); ?> Hindu College Colombo. All rights reserved.</p>
    </footer>
    <script src="../assets/js/script.js"></script>
</body>
</html>
