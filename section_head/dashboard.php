<?php
include '../config/db.php';
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'section_head'){
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch section head details along with their assigned school section info
$section_head_query = mysqli_query($conn, "SELECT sh.full_name, 
                                               ss.title AS section_title,
                                               ss.min_grade_id,
                                               ss.max_grade_id,
                                               ss.stream_id,
                                               s_stream.name AS stream_name
                                        FROM section_heads sh
                                        JOIN school_sections ss ON sh.school_section_id = ss.id
                                        LEFT JOIN section_streams s_stream ON ss.stream_id = s_stream.id
                                        WHERE sh.user_id = '$user_id'");
$section_head_data = mysqli_fetch_assoc($section_head_query);

$min_grade_id = $section_head_data['min_grade_id'];
$max_grade_id = $section_head_data['max_grade_id'];
$stream_id = $section_head_data['stream_id'];
$section_title = $section_head_data['section_title'];
$stream_name = $section_head_data['stream_name'];

$filter_sql_students = [];
$filter_sql_teachers = [];
$section_identifier_display = $section_title; // Default display

// Build filters for students
if (!empty($min_grade_id) && !empty($max_grade_id)) {
    $filter_sql_students[] = "s.current_grade BETWEEN '$min_grade_id' AND '$max_grade_id'";
    
    // Get grade numbers for display
    $min_grade_num_query = mysqli_query($conn, "SELECT grade_number FROM grades WHERE id = '$min_grade_id'");
    $min_grade_num = mysqli_fetch_assoc($min_grade_num_query)['grade_number'];
    $max_grade_num_query = mysqli_query($conn, "SELECT grade_number FROM grades WHERE id = '$max_grade_id'");
    $max_grade_num = mysqli_fetch_assoc($max_grade_num_query)['grade_number'];

    if ($min_grade_num == $max_grade_num) {
        $section_identifier_display .= " (Grade " . htmlspecialchars($min_grade_num) . ")";
    } else {
        $section_identifier_display .= " (Grades " . htmlspecialchars($min_grade_num) . "-" . htmlspecialchars($max_grade_num) . ")";
    }
}

if (!empty($stream_id) && !empty($stream_name)) {
    $filter_sql_students[] = "s.stream = '$stream_name'";
    if (!empty($min_grade_id)) {
        $section_identifier_display .= " - ";
    } else {
        $section_identifier_display .= " (";
    }
    $section_identifier_display .= htmlspecialchars($stream_name) . ")";
}

$student_filter_clause = !empty($filter_sql_students) ? " AND " . implode(" AND ", $filter_sql_students) : "";

// Build filters for teachers (teachers are assigned to grades, so filter by grade range)
if (!empty($min_grade_id) && !empty($max_grade_id)) {
    $filter_sql_teachers[] = "tg.grade_id BETWEEN '$min_grade_id' AND '$max_grade_id'";
}
// Note: Filtering teachers by stream directly is not possible with current schema as teacher_grade links to grades, not streams.
// Teachers will be filtered by grade range if applicable to the section.

$teacher_filter_clause = !empty($filter_sql_teachers) ? " AND " . implode(" AND ", $filter_sql_teachers) : "";

// Get section statistics (Active Students)
$section_students_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM students s WHERE s.status='active'" . $student_filter_clause);
$section_students = mysqli_fetch_assoc($section_students_query)['total'];

// Get section statistics (Total Teachers assigned to grades within this section head's responsibility)
$section_teachers_query = mysqli_query($conn, "SELECT COUNT(DISTINCT t.id) AS total 
                                          FROM teachers t
                                          LEFT JOIN teacher_grade tg ON t.id = tg.teacher_id
                                          WHERE 1=1 " . $teacher_filter_clause);
$section_teachers = mysqli_fetch_assoc($section_teachers_query)['total'];

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Section Head Dashboard - Hindu College Colombo</title>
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
            <li><a href="profile.php">My Profile</a></li>
            <li><a href="../logout.php" class="btn btn-danger">Logout</a></li>
        </ul>
    </nav>

    <div class="container">
        <!-- Welcome Header -->
        <div class="welcome-header">
            <h2>Welcome, <?php echo htmlspecialchars($section_head_data['full_name']); ?>!</h2>
            <p>Section: <?php echo htmlspecialchars($section_identifier_display); ?></p>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $section_students; ?></h3>
                <p>Active Students in My Section</p>
            </div>
            <div class="stat-card teachers">
                <h3><?php echo $section_teachers; ?></h3>
                <p>Teachers in My Section</p>
            </div>
            <div class="stat-card section-heads">
                <h3><?php echo htmlspecialchars($section_title); ?></h3>
                <p>Your Section</p>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="dashboard-section">
            <h2>⚡ Quick Actions</h2>
            <div class="dashboard-grid">
                <a href="view_students.php" class="action-card student">
                    <span class="action-card-icon">👥</span>
                    <h3>View Students</h3>
                    <p>See all students in your assigned section</p>
                </a>
                <a href="view_teachers.php" class="action-card teacher">
                    <span class="action-card-icon">👨‍🏫</span>
                    <h3>View Teachers</h3>
                    <p>See all teachers in your assigned section</p>
                </a>
                <a href="profile.php" class="action-card admin">
                    <span class="action-card-icon">👤</span>
                    <h3>My Profile</h3>
                    <p>View and manage your profile information</p>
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
