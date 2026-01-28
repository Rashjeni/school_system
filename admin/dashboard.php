<?php
include '../config/db.php';
session_start();

// Example: check if logged in as admin
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../login.php");
    exit;
}

// Get school statistics
$total_students_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM students WHERE status='active'");
$total_students = mysqli_fetch_assoc($total_students_query)['total'];

$total_teachers_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM teachers");
$total_teachers = mysqli_fetch_assoc($total_teachers_query)['total'];

$total_principals_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM principals");
$total_principals = mysqli_fetch_assoc($total_principals_query)['total'];

$total_section_heads_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM section_heads");
$total_section_heads = mysqli_fetch_assoc($total_section_heads_query)['total'];

$pending_requests_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM grade_requests WHERE status='pending'");
$pending_requests = mysqli_fetch_assoc($pending_requests_query)['total'];

// Get recent pending requests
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
    <title>Admin Dashboard - Hindu College Colombo</title>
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
            <li><a href="../logout.php" class="btn btn-danger">Logout</a></li>
        </ul>
    </nav>

    <div class="container">
        <!-- Welcome Header -->
        <div class="welcome-header">
            <h2>Welcome, Admin!</h2>
            <p>Manage all aspects of the school system from this central dashboard</p>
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
                <h3><?php echo $total_principals; ?></h3>
                <p>Principals</p>
            </div>
            <div class="stat-card section-heads">
                <h3><?php echo $total_section_heads; ?></h3>
                <p>Section Heads</p>
            </div>
            <div class="stat-card requests">
                <h3><?php echo $pending_requests; ?></h3>
                <p>Pending Requests</p>
            </div>
        </div>

        <!-- Student Management Section -->
        <div class="dashboard-section">
            <h2>📚 Student Management</h2>
            <div class="dashboard-grid">
                <a href="add_student.php" class="action-card student">
                    <span class="action-card-icon">➕</span>
                    <h3>Add New Student</h3>
                    <p>Enroll a new student with admission number, parent details, and login credentials</p>
                </a>
                <a href="view_students.php" class="action-card student">
                    <span class="action-card-icon">👥</span>
                    <h3>View All Students</h3>
                    <p>Browse complete student list, view details, edit information, or delete records</p>
                </a>
                <a href="edit_student.php" class="action-card student">
                    <span class="action-card-icon">✏️</span>
                    <h3>Edit Student</h3>
                    <p>Update student information including name, grade, parent details, and login credentials</p>
                </a>
                <a href="promote_student.php" class="action-card student">
                    <span class="action-card-icon">⬆️</span>
                    <h3>Promote Students</h3>
                    <p>Advance students to the next grade level and update their academic progress</p>
                </a>
                <a href="leaving_student.php" class="action-card student">
                    <span class="action-card-icon">🚪</span>
                    <h3>Mark Student Leaving</h3>
                    <p>Update student status when they leave the school</p>
                </a>
            </div>
        </div>

        <!-- Teacher Management Section -->
        <div class="dashboard-section">
            <h2>👨‍🏫 Teacher Management</h2>
            <div class="dashboard-grid">
                <a href="add_teacher.php" class="action-card teacher">
                    <span class="action-card-icon">➕</span>
                    <h3>Add New Teacher</h3>
                    <p>Register a new teacher with subject specialization and login credentials</p>
                </a>
                <a href="view_teachers.php" class="action-card teacher">
                    <span class="action-card-icon">👥</span>
                    <h3>View All Teachers</h3>
                    <p>See complete teacher list, view assignments, edit details, or manage records</p>
                </a>
                <a href="edit_teacher.php" class="action-card teacher">
                    <span class="action-card-icon">✏️</span>
                    <h3>Edit Teacher</h3>
                    <p>Update teacher information including name and subject specialization</p>
                </a>
                <a href="assign_teacher.php" class="action-card teacher">
                    <span class="action-card-icon">🔗</span>
                    <h3>Assign to Grades</h3>
                    <p>Link teachers to specific grade levels they will teach</p>
                </a>
            </div>
        </div>

        <!-- Administration Section -->
        <div class="dashboard-section">
            <h2>⚙️ Administration</h2>
            <div class="dashboard-grid">
                <a href="add_principal.php" class="action-card admin">
                    <span class="action-card-icon">👔</span>
                    <h3>Add Principal</h3>
                    <p>Create a new principal account with administrative access and contact information</p>
                </a>
                <a href="add_section_head.php" class="action-card admin">
                    <span class="action-card-icon">📋</span>
                    <h3>Add Section Head</h3>
                    <p>Create a new section head account for managing specific school sections</p>
                </a>
                <a href="edit_section_head.php" class="action-card admin">
                    <span class="action-card-icon">✍️</span>
                    <h3>Edit Section Head</h3>
                    <p>Update existing section head details and their assigned sections</p>
                </a>
                <a href="view_section_heads.php" class="action-card admin">
                    <span class="action-card-icon">👁️</span>
                    <h3>View Section Heads</h3>
                    <p>View all registered section heads and their assigned responsibilities</p>
                </a>
                <a href="manage_requests.php" class="action-card request">
                    <span class="action-card-icon">📝</span>
                    <h3>Manage Grade Requests</h3>
                    <p>Review and approve or reject teacher requests for grade assignments</p>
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
