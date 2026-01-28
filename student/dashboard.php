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

// Fetch student details
$student_query = mysqli_query($conn, "SELECT s.*, g.grade_number, s.status 
                                   FROM students s
                                   JOIN grades g ON s.current_grade = g.id
                                   WHERE s.id = '$student_id'");
if(mysqli_num_rows($student_query) == 0) {
    header("Location: ../login.php");
    exit;
}
$student_data = mysqli_fetch_assoc($student_query);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Hindu College Colombo</title>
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
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="profile.php">My Profile</a></li>
            <li><a href="../logout.php" class="btn btn-danger">Logout</a></li>
        </ul>
    </nav>

    <div class="container">
        <!-- Welcome Header -->
        <div class="welcome-header">
            <h2>Welcome, <?php echo htmlspecialchars($student_data['full_name']); ?>!</h2>
            <p>Your personalized student dashboard</p>
        </div>

        <!-- Student Information Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Grade <?php echo htmlspecialchars($student_data['grade_number']); ?></h3>
                <p>Current Grade</p>
            </div>
            <div class="stat-card <?php echo $student_data['status'] == 'active' ? 'teachers' : 'requests'; ?>">
                <h3><?php echo htmlspecialchars(ucfirst($student_data['status'])); ?></h3>
                <p>Status</p>
            </div>
            <?php if($student_data['admin_number']): ?>
            <div class="stat-card section-heads">
                <h3><?php echo htmlspecialchars($student_data['admin_number']); ?></h3>
                <p>Admission Number</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Quick Actions -->
        <div class="dashboard-section">
            <h2>📋 My Information</h2>
            <div class="dashboard-grid">
                <a href="profile.php" class="action-card student">
                    <span class="action-card-icon">👤</span>
                    <h3>View My Profile</h3>
                    <p>See your complete profile including personal details, grade information, and contact details</p>
                </a>
            </div>
        </div>

        <!-- Student Details Card -->
        <div class="card mt-md">
            <div class="card-header">
                <h3>Student Information</h3>
            </div>
            <div class="card-body">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: var(--spacing-md);">
                    <div>
                        <p><strong>Full Name:</strong><br><?php echo htmlspecialchars($student_data['full_name']); ?></p>
                        <?php if($student_data['admin_number']): ?>
                        <p><strong>Admission Number:</strong><br><?php echo htmlspecialchars($student_data['admin_number']); ?></p>
                        <?php endif; ?>
                        <p><strong>Current Grade:</strong><br>Grade <?php echo htmlspecialchars($student_data['grade_number']); ?></p>
                    </div>
                    <div>
                        <?php if($student_data['father_name']): ?>
                        <p><strong>Father's Name:</strong><br><?php echo htmlspecialchars($student_data['father_name']); ?></p>
                        <?php endif; ?>
                        <?php if($student_data['mother_name']): ?>
                        <p><strong>Mother's Name:</strong><br><?php echo htmlspecialchars($student_data['mother_name']); ?></p>
                        <?php endif; ?>
                        <?php if($student_data['blood_group']): ?>
                        <p><strong>Blood Group:</strong><br><?php echo htmlspecialchars($student_data['blood_group']); ?></p>
                        <?php endif; ?>
                    </div>
                    <div>
                        <?php if($student_data['parent_name']): ?>
                        <p><strong>Guardian's Name:</strong><br><?php echo htmlspecialchars($student_data['parent_name']); ?></p>
                        <?php endif; ?>
                        <?php if($student_data['contact_number']): ?>
                        <p><strong>Contact Number:</strong><br><?php echo htmlspecialchars($student_data['contact_number']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="footer">
        <p>&copy; <?php echo date("Y"); ?> Hindu College Colombo. All rights reserved.</p>
    </footer>
    <script src="../assets/js/script.js"></script>
</body>
</html>
