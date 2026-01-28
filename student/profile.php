<?php
include '../config/db.php';
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'student'){
    header("Location: ../login.php");
    exit;
}

// Get student_id from session or from students table using user_id
if(isset($_SESSION['student_id'])) {
    $student_id = $_SESSION['student_id'];
} else {
    $user_id = $_SESSION['user_id'];
    $student_query_temp = mysqli_query($conn, "SELECT id FROM students WHERE user_id = '$user_id'");
    if(mysqli_num_rows($student_query_temp) > 0) {
        $student_data_temp = mysqli_fetch_assoc($student_query_temp);
        $student_id = $student_data_temp['id'];
        $_SESSION['student_id'] = $student_id;
    } else {
        header("Location: ../login.php");
        exit;
    }
}

// Fetch student and user details
$student_query = mysqli_query($conn, "SELECT s.*, g.grade_number AS current_grade_number, 
                                   (SELECT grade_number FROM grades WHERE id = s.joined_grade) AS joined_grade_number,
                                   u.username
                                   FROM students s
                                   JOIN grades g ON s.current_grade = g.id
                                   JOIN users u ON s.user_id = u.id
                                   WHERE s.id = '$student_id'");
if(mysqli_num_rows($student_query) == 0) {
    header("Location: dashboard.php"); 
    exit;
}
$student_data = mysqli_fetch_assoc($student_query);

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
            <li><a href="../logout.php" class="btn btn-danger">Logout</a></li>
        </ul>
    </nav>

    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>Student Profile</h2>
            </div>
            <div class="card-body">
                <p><strong>Admission Number:</strong> <?php echo htmlspecialchars($student_data['admin_number']); ?></p>
                <p><strong>Full Name:</strong> <?php echo htmlspecialchars($student_data['full_name']); ?></p>
                <div class="form-row">
                    <p><strong>Father's Name:</strong> <?php echo htmlspecialchars($student_data['father_name'] ?? 'N/A'); ?></p>
                    <p><strong>Occupation:</strong> <?php echo htmlspecialchars($student_data['father_occupation'] ?? 'N/A'); ?></p>
                </div>
                <div class="form-row">
                    <p><strong>Mother's Name:</strong> <?php echo htmlspecialchars($student_data['mother_name'] ?? 'N/A'); ?></p>
                    <p><strong>Occupation:</strong> <?php echo htmlspecialchars($student_data['mother_occupation'] ?? 'N/A'); ?></p>
                </div>
                <p><strong>Blood Group:</strong> <?php echo htmlspecialchars($student_data['blood_group'] ?? 'N/A'); ?></p>
                <div class="card-subtitle">
                    <h3>Sibling Information</h3>
                </div>
                <p><strong>Sibling Name:</strong> <?php echo htmlspecialchars($student_data['sibling_name'] ?? 'N/A'); ?></p>
                <p><strong>Sibling Grade:</strong> <?php echo htmlspecialchars($student_data['sibling_grade'] ?? 'N/A'); ?></p>
                <div class="card-subtitle">
                    <h3>Additional Contact</h3>
                </div>
                <p><strong>Guardian's Name:</strong> <?php echo htmlspecialchars($student_data['parent_name']); ?></p>
                <p><strong>Contact Number:</strong> <?php echo htmlspecialchars($student_data['contact_number']); ?></p>
                <p><strong>Current Grade:</strong> <?php echo htmlspecialchars($student_data['current_grade_number']); ?></p>
                <p><strong>Joined Grade:</strong> <?php echo htmlspecialchars($student_data['joined_grade_number']); ?></p>
                <p><strong>Status:</strong> <?php echo htmlspecialchars(ucfirst($student_data['status'])); ?></p>
                <p><strong>Login Username:</strong> <?php echo htmlspecialchars($student_data['username']); ?></p>
            </div>
        </div>
    </div>

    <footer class="footer">
        <p>&copy; <?php echo date("Y"); ?> Hindu College Colombo. All rights reserved.</p>
    </footer>
    <script src="../assets/js/script.js"></script>
</body>
</html>
