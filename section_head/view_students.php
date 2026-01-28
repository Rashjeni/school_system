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
$section_display_name = $section_title; // Default display

// Build filters for students
if (!empty($min_grade_id) && !empty($max_grade_id)) {
    $filter_sql_students[] = "s.current_grade BETWEEN '$min_grade_id' AND '$max_grade_id'";
    
    // Get grade numbers for display
    $min_grade_num_query = mysqli_query($conn, "SELECT grade_number FROM grades WHERE id = '$min_grade_id'");
    $min_grade_num = mysqli_fetch_assoc($min_grade_num_query)['grade_number'];
    $max_grade_num_query = mysqli_query($conn, "SELECT grade_number FROM grades WHERE id = '$max_grade_id'");
    $max_grade_num = mysqli_fetch_assoc($max_grade_num_query)['grade_number'];

    if ($min_grade_num == $max_grade_num) {
        $section_display_name .= " (Grade " . htmlspecialchars($min_grade_num) . ")";
    } else {
        $section_display_name .= " (Grades " . htmlspecialchars($min_grade_num) . "-" . htmlspecialchars($max_grade_num) . ")";
    }
}

if (!empty($stream_id) && !empty($stream_name)) {
    $filter_sql_students[] = "s.stream = '$stream_name'";
    if (!empty($min_grade_id)) {
        $section_display_name .= " - ";
    }
    $section_display_name .= htmlspecialchars($stream_name);
}

$where_clause = !empty($filter_sql_students) ? " AND " . implode(" AND ", $filter_sql_students) : "";

// Get students based on section head's assignment
$res = mysqli_query($conn, "SELECT s.*, g.grade_number, c.class_name 
                           FROM students s
                           JOIN grades g ON s.current_grade = g.id
                           LEFT JOIN classes c ON s.class_id = c.id
                           WHERE 1=1" . $where_clause . "
                           ORDER BY g.grade_number ASC, c.class_name ASC, s.full_name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Students - Hindu College Colombo</title>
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
        <div class="card">
            <div class="card-header">
                <h2>Students in My Section: <?php echo htmlspecialchars($section_display_name); ?></h2>
            </div>
            <div class="card-body">
                <!-- Print Header (hidden on screen, shown in print) -->
                <div class="print-header" style="display: none;">
                    <h1>Hindu College Colombo - Section Students Report</h1>
                    <p>Students in My Section: <?php echo htmlspecialchars($section_display_name); ?></p>
                </div>
                <div class="print-date" style="display: none;">
                    Generated on: <?php echo date('F d, Y h:i A'); ?>
                </div>

                <button onclick="window.print()" class="print-btn">Print Report</button>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Admission No.</th>
                                <th>Name</th>
                                <th>Father's Name</th>
                                <th>Mother's Name</th>
                                <th>Blood Group</th>
                                <th>Contact No.</th>
                                <th>Grade</th>
                                <th>Class</th>
                                <th>Stream</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($res) > 0): ?>
                                <?php while($row = mysqli_fetch_assoc($res)): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['id']); ?></td>
                                        <td><?php echo htmlspecialchars($row['admin_number']); ?></td>
                                        <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['father_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['mother_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['blood_group'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['contact_number']); ?></td>
                                        <td><?php echo htmlspecialchars($row['grade_number']); ?></td>
                                        <td><?php echo htmlspecialchars($row['class_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['stream'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars(ucfirst($row['status'])); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="11" class="text-center">No students found in your assigned section.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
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
