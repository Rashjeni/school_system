<?php
include '../config/db.php';
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../login.php");
    exit;
}

$message = '';
$message_type = '';

// Fetch all section heads
$section_heads_query = mysqli_query($conn, "SELECT sh.*, u.username, ss.title AS section_title, 
                                              g_min.grade_number AS min_grade, 
                                              g_max.grade_number AS max_grade, 
                                              s_stream.name AS stream_name 
                                              FROM section_heads sh
                                              JOIN users u ON sh.user_id = u.id
                                              JOIN school_sections ss ON sh.school_section_id = ss.id
                                              LEFT JOIN grades g_min ON ss.min_grade_id = g_min.id
                                              LEFT JOIN grades g_max ON ss.max_grade_id = g_max.id
                                              LEFT JOIN section_streams s_stream ON ss.stream_id = s_stream.id
                                              ORDER BY sh.full_name ASC");
$section_heads = mysqli_fetch_all($section_heads_query, MYSQLI_ASSOC);

// Handle delete request
if(isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $delete_id = mysqli_real_escape_string($conn, $_GET['id']);

    mysqli_begin_transaction($conn);
    $success = true;

    // Get user_id before deleting section head
    $get_user_id_query = mysqli_query($conn, "SELECT user_id FROM section_heads WHERE id = '$delete_id'");
    $user_id_data = mysqli_fetch_assoc($get_user_id_query);
    $user_id = $user_id_data['user_id'];

    // Delete from section_heads table
    if(!mysqli_query($conn, "DELETE FROM section_heads WHERE id = '$delete_id'")) {
        $message = "Error deleting section head: " . mysqli_error($conn);
        $message_type = 'danger';
        $success = false;
    }

    // Delete from users table
    if($success && !mysqli_query($conn, "DELETE FROM users WHERE id = '$user_id'")) {
        $message = "Error deleting user account: " . mysqli_error($conn);
        $message_type = 'danger';
        $success = false;
    }

    if($success) {
        mysqli_commit($conn);
        $message = "Section Head deleted successfully!";
        $message_type = 'success';
        // Refresh section heads list
        $section_heads_query = mysqli_query($conn, "SELECT sh.*, u.username, ss.title AS section_title, 
                                                      g_min.grade_number AS min_grade, 
                                                      g_max.grade_number AS max_grade, 
                                                      s_stream.name AS stream_name 
                                                      FROM section_heads sh
                                                      JOIN users u ON sh.user_id = u.id
                                                      JOIN school_sections ss ON sh.school_section_id = ss.id
                                                      LEFT JOIN grades g_min ON ss.min_grade_id = g_min.id
                                                      LEFT JOIN grades g_max ON ss.max_grade_id = g_max.id
                                                      LEFT JOIN section_streams s_stream ON ss.stream_id = s_stream.id
                                                      ORDER BY sh.full_name ASC");
        $section_heads = mysqli_fetch_all($section_heads_query, MYSQLI_ASSOC);
    } else {
        mysqli_rollback($conn);
    }
    
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Section Heads - Hindu College Colombo</title>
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
            <li><a href="add_student.php">Add Student</a></li>
            <li><a href="view_students.php">View Students</a></li>
            <li><a href="add_teacher.php">Add Teacher</a></li>
            <li><a href="view_teachers.php">View Teachers</a></li>
            <li><a href="add_principal.php">Add Principal</a></li>
            <li><a href="add_section_head.php">Add Section Head</a></li>
            <li><a href="manage_requests.php">Manage Requests</a></li>
            <li><a href="../logout.php" class="btn btn-danger">Logout</a></li>
        </ul>
    </nav>

    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>View Section Heads</h2>
            </div>
            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>" role="alert">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <!-- Print Header (hidden on screen, shown in print) -->
                <div class="print-header" style="display: none;">
                    <h1>Hindu College Colombo - Section Heads Report</h1>
                    <p>Complete List of All Section Heads</p>
                </div>
                <div class="print-date" style="display: none;">
                    Generated on: <?php echo date('F d, Y h:i A'); ?>
                </div>

                <button onclick="window.print()" class="print-btn">Print Report</button>

                <?php if (!empty($section_heads)): ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Full Name</th>
                                <th>Assigned Section</th>
                                <th>Grade Range</th>
                                <th>Stream</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Username</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($section_heads as $head): 
                                $grade_range = "N/A";
                                if ($head['min_grade'] && $head['max_grade']) {
                                    $grade_range = "Grades " . htmlspecialchars($head['min_grade']) . "-" . htmlspecialchars($head['max_grade']);
                                } else if ($head['min_grade']) {
                                    $grade_range = "Grade " . htmlspecialchars($head['min_grade']);
                                } else if ($head['max_grade']) {
                                    $grade_range = "Grade " . htmlspecialchars($head['max_grade']);
                                }
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($head['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($head['section_title']); ?></td>
                                    <td><?php echo $grade_range; ?></td>
                                    <td><?php echo htmlspecialchars($head['stream_name'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($head['email'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($head['phone'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($head['username']); ?></td>
                                    <td>
                                        <a href="edit_section_head.php?id=<?php echo $head['id']; ?>" class="btn btn-secondary btn-sm">Edit</a>
                                        <a href="view_section_heads.php?action=delete&id=<?php echo $head['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this section head and their user account?');">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                    <div class="alert alert-info">No section heads found.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <footer class="footer">
        <p>&copy; <?php echo date("Y"); ?> School System. All rights reserved.</p>
    </footer>
    <script src="../assets/js/script.js"></script>
</body>
</html>
