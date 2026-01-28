<?php
include '../config/db.php';
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'teacher'){
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch teacher details
$teacher_query = mysqli_query($conn, "SELECT id, full_name, subject FROM teachers WHERE user_id = '$user_id'");
$teacher_data = mysqli_fetch_assoc($teacher_query);
$teacher_id = $teacher_data['id'];

// Fetch assigned classes
$assigned_classes_query = mysqli_query($conn, "SELECT c.class_name, g.grade_number, ss.name AS stream_name 
                                            FROM teacher_class tc
                                            JOIN classes c ON tc.class_id = c.id
                                            JOIN grades g ON c.grade_id = g.id
                                            LEFT JOIN section_streams ss ON c.stream_id = ss.id
                                            WHERE tc.teacher_id = '$teacher_id'
                                            ORDER BY g.grade_number ASC, c.class_name ASC");
$assigned_classes = [];
while($row = mysqli_fetch_assoc($assigned_classes_query)) {
    $class_display = "Grade " . htmlspecialchars($row['grade_number']) . " - " . htmlspecialchars($row['class_name']);
    if ($row['stream_name']) {
        $class_display .= " (" . htmlspecialchars($row['stream_name']) . ")";
    }
    $assigned_classes[] = $class_display;
}

// Count active students in assigned classes
$student_count_query = mysqli_query($conn, "
    SELECT COUNT(DISTINCT s.id) AS student_count
    FROM students s
    JOIN teacher_class tc ON s.class_id = tc.class_id
    WHERE tc.teacher_id = '$teacher_id' AND s.status='active'
");
$student_count_data = mysqli_fetch_assoc($student_count_query);
$active_students_count = $student_count_data['student_count'];

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - Hindu College Colombo</title>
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
            <li><a href="view_students.php">View Students</a></li>
            <li><a href="request_grade.php">Request Grade</a></li>
        <li><a href="profile.php">My Profile</a></li>
            <li><a href="../logout.php" class="btn btn-danger">Logout</a></li>
    </ul>
</nav>

    <div class="container">
        <!-- Welcome Header -->
        <div class="welcome-header">
            <h2>Welcome, <?php echo htmlspecialchars($teacher_data['full_name']); ?>!</h2>
            <p>Subject: <?php echo htmlspecialchars($teacher_data['subject']); ?></p>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $active_students_count; ?></h3>
                <p>Active Students in My Classes</p>
            </div>
            <div class="stat-card teachers">
                <h3><?php echo count($assigned_classes); ?></h3>
                <p>Assigned Classes</p>
            </div>
        </div>

        <!-- Assigned Classes -->
        <?php if (!empty($assigned_classes)): ?>
        <div class="dashboard-section">
            <h2>📚 Your Assigned Classes</h2>
            <div class="card">
                <div class="card-body">
                    <p style="font-size: 1.2em; margin: 0;">
                        <strong>Classes:</strong> 
                        <?php 
                            foreach($assigned_classes as $class_display_name) {
                                echo '<span style="display: inline-block; background: var(--primary-color); color: white; padding: 8px 16px; border-radius: 20px; margin: 5px;">' . $class_display_name . '</span>';
                            }
                        ?>
                    </p>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="card">
            <div class="card-body">
                <p style="text-align: center; color: var(--neutral-medium);">No classes currently assigned to you. Please contact the administrator or request a class assignment.</p>
            </div>
        </div>
        <?php endif; ?>

        <!-- Quick Actions -->
        <div class="dashboard-section">
            <h2>⚡ Quick Actions</h2>
            <div class="dashboard-grid">
                <a href="add_student.php" class="action-card student">
                    <span class="action-card-icon">➕</span>
                    <h3>Add New Student</h3>
                    <p>Enroll new students into your assigned classes with complete information</p>
                </a>
                <a href="view_students.php" class="action-card student">
                    <span class="action-card-icon">👥</span>
                    <h3>View My Students</h3>
                    <p>See all students currently assigned to your classes</p>
                </a>
                <a href="promote_student.php" class="action-card student">
                    <span class="action-card-icon">⬆️</span>
                    <h3>Promote Student</h3>
                    <p>Advance students in your assigned classes to the next level</p>
                </a>
                <a href="request_grade.php" class="action-card request">
                    <span class="action-card-icon">📝</span>
                    <h3>Request Grade Assignment</h3>
                    <p>Request to be assigned to additional grade levels</p>
                </a>
                <a href="profile.php" class="action-card admin">
                    <span class="action-card-icon">👤</span>
                    <h3>My Profile</h3>
                    <p>View and manage your personal and professional details</p>
                </a>
            </div>
        </div>
    </div>

    <footer class="footer">
        <p>&copy; <?php echo date("Y"); ?> Hindu College Colombo. All rights reserved.</p>
    </footer>
    <script src="../assets/js/script.js"></script>
</body>
</html>
