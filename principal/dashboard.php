<?php
include '../config/db.php';
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'principal'){
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch principal details
$principal_query = mysqli_query($conn, "SELECT full_name, email, phone FROM principals WHERE user_id = '$user_id'");
$principal_data = mysqli_fetch_assoc($principal_query);

// Get school statistics
$total_students_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM students WHERE status='active'");
$total_students = mysqli_fetch_assoc($total_students_query)['total'];

$total_teachers_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM teachers");
$total_teachers = mysqli_fetch_assoc($total_teachers_query)['total'];

$total_grades_query = mysqli_query($conn, "SELECT COUNT(DISTINCT grade_id) AS total FROM teacher_grade");
$total_grades = mysqli_fetch_assoc($total_grades_query)['total'];

$pending_requests_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM grade_requests WHERE status='pending'");
$pending_requests = mysqli_fetch_assoc($pending_requests_query)['total'];

// Get recent activities (grade requests)
$recent_requests_query = mysqli_query($conn, "SELECT gr.*, t.full_name AS teacher_name, g.grade_number 
                                              FROM grade_requests gr
                                              JOIN teachers t ON gr.teacher_id = t.id
                                              JOIN grades g ON gr.grade_id = g.id
                                              WHERE gr.status = 'pending'
                                              ORDER BY gr.request_date DESC
                                              LIMIT 3");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Principal Dashboard - Hindu College Colombo</title>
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
            <li><a href="view_teachers.php">View Teachers</a></li>
            <li><a href="view_section_heads.php">View Section Heads</a></li>
            <li><a href="manage_requests.php">Manage Requests</a></li>
            <li><a href="profile.php">My Profile</a></li>
            <li><a href="../logout.php" class="btn btn-danger">Logout</a></li>
        </ul>
    </nav>

    <div class="container">
        <!-- Welcome Header -->
        <div class="welcome-header">
            <h2>Welcome, <?php echo htmlspecialchars($principal_data['full_name']); ?>!</h2>
            <p>School Principal - Overview of school operations</p>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $total_students; ?></h3>
                <p>Active Students</p>
            </div>
            <div class="stat-card teachers">
                <h3><?php echo $total_teachers; ?></h3>
                <p>Total Teachers</p>
            </div>
            <div class="stat-card principals">
                <h3><?php echo $total_grades; ?></h3>
                <p>Active Grades</p>
            </div>
            <div class="stat-card requests">
                <h3><?php echo $pending_requests; ?></h3>
                <p>Pending Requests</p>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="dashboard-section">
            <h2>⚡ Quick Actions</h2>
            <div class="dashboard-grid">
                <a href="view_students.php" class="action-card student">
                    <span class="action-card-icon">👥</span>
                    <h3>View All Students</h3>
                    <p>See complete list of all students in the school</p>
                </a>
                <a href="view_teachers.php" class="action-card teacher">
                    <span class="action-card-icon">👨‍🏫</span>
                    <h3>View All Teachers</h3>
                    <p>See complete list of all teachers and their assignments</p>
                </a>
                <a href="view_section_heads.php" class="action-card admin">
                    <span class="action-card-icon">📋</span>
                    <h3>View Section Heads</h3>
                    <p>Manage section heads and their sections</p>
                </a>
                <a href="manage_requests.php" class="action-card request">
                    <span class="action-card-icon">📝</span>
                    <h3>Manage Grade Requests</h3>
                    <p>Review and approve teacher grade assignment requests</p>
                </a>
                <a href="profile.php" class="action-card admin">
                    <span class="action-card-icon">👤</span>
                    <h3>My Profile</h3>
                    <p>View and manage your profile information</p>
                </a>
            </div>
        </div>

        <!-- Recent Activity -->
        <?php if(mysqli_num_rows($recent_requests_query) > 0): ?>
        <div class="dashboard-section">
            <h2>🔔 Recent Pending Requests</h2>
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Teacher</th>
                                    <th>Requested Grade</th>
                                    <th>Request Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($row = mysqli_fetch_assoc($recent_requests_query)): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['teacher_name']); ?></td>
                                        <td>Grade <?php echo htmlspecialchars($row['grade_number']); ?></td>
                                        <td><?php echo date('Y-m-d H:i', strtotime($row['request_date'])); ?></td>
                                        <td>
                                            <a href="manage_requests.php" class="btn btn-primary btn-sm">Review</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <footer class="footer">
        <p>&copy; <?php echo date("Y"); ?> Hindu College Colombo. All rights reserved.</p>
    </footer>
    <script src="../assets/js/script.js"></script>
</body>
</html>
