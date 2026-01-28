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

$filter_sql_teachers = [];
$section_display_name = $section_title; // Default display

// Build filters for teachers
if (!empty($min_grade_id) && !empty($max_grade_id)) {
    $filter_sql_teachers[] = "tg.grade_id BETWEEN '$min_grade_id' AND '$max_grade_id'";
    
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
    // Stream-based filtering for teachers is more complex as teachers are assigned to grades, not directly to streams.
    // For now, if a stream is assigned, we assume grades 12-13. 
    // This will filter by grades 12 and 13, and then potentially further narrow down if a teacher is also linked to a specific stream if such a mechanism is implemented.
    // For this implementation, we will prioritize grade filtering.
    if (empty($min_grade_id)) { // If no grade range was explicitly set, assume 12-13 for stream sections.
        $grade12_id_query = mysqli_query($conn, "SELECT id FROM grades WHERE grade_number = 12");
        $grade12_id = mysqli_fetch_assoc($grade12_id_query)['id'];
        $grade13_id_query = mysqli_query($conn, "SELECT id FROM grades WHERE grade_number = 13");
        $grade13_id = mysqli_fetch_assoc($grade13_id_query)['id'];
        $filter_sql_teachers[] = "tg.grade_id BETWEEN '$grade12_id' AND '$grade13_id'";
    }
    
    if (!empty($min_grade_id)) {
        $section_display_name .= " - ";
    }
    $section_display_name .= htmlspecialchars($stream_name);
}

$where_clause = !empty($filter_sql_teachers) ? " WHERE " . implode(" AND ", $filter_sql_teachers) : "";

// Get teachers based on section head's assignment
$res = mysqli_query($conn, "SELECT t.*, 
                               GROUP_CONCAT(g.grade_number ORDER BY g.grade_number ASC SEPARATOR ', ') AS assigned_grades
                           FROM teachers t
                           LEFT JOIN teacher_grade tg ON t.id = tg.teacher_id
                           LEFT JOIN grades g ON tg.grade_id = g.id
                           " . $where_clause . "
                           GROUP BY t.id
                           ORDER BY t.full_name ASC");

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Teachers - Hindu College Colombo</title>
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
                <h2>Teachers in My Section: <?php echo htmlspecialchars($section_display_name); ?></h2>
            </div>
            <div class="card-body">
                <!-- Print Header (hidden on screen, shown in print) -->
                <div class="print-header" style="display: none;">
                    <h1>Hindu College Colombo - Section Teachers Report</h1>
                    <p>Teachers in My Section: <?php echo htmlspecialchars($section_display_name); ?></p>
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
                                <th>Name</th>
                                <th>Subject</th>
                                <th>Grade</th>
                                <th>Mobile</th>
                                <th>Medium</th>
                                <th>DOB</th>
                                <th>Assigned Grades</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($res) > 0): ?>
                                <?php while($row = mysqli_fetch_assoc($res)): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['id']); ?></td>
                                        <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['subject']); ?></td>
                                        <td><?php echo htmlspecialchars($row['teacher_grade'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['mobile_number'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['medium'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['date_of_birth'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['assigned_grades'] ?? 'None'); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center">No teachers found in your assigned section.</td>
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
