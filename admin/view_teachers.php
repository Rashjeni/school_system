<?php
include '../config/db.php';
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../login.php");
    exit;
}

$message = '';
$message_type = '';

// Handle delete action
if(isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $teacher_id = mysqli_real_escape_string($conn, $_GET['id']);

    mysqli_begin_transaction($conn);
    $success = true;

    // 1. Delete assigned classes for the teacher
    $delete_classes_sql = "DELETE FROM teacher_class WHERE teacher_id = '$teacher_id'";
    if(!mysqli_query($conn, $delete_classes_sql)) {
        $message = "Error deleting assigned classes: " . mysqli_error($conn);
        $message_type = 'danger';
        $success = false;
    }

    // 2. Get user_id associated with the teacher
    $get_user_id_sql = "SELECT user_id FROM teachers WHERE id = '$teacher_id'";
    $user_id_res = mysqli_query($conn, $get_user_id_sql);
    $user_id = null;
    if ($user_id_res && mysqli_num_rows($user_id_res) > 0) {
        $user_row = mysqli_fetch_assoc($user_id_res);
        $user_id = $user_row['user_id'];
    }

    // 3. Delete the teacher record
    $delete_teacher_sql = "DELETE FROM teachers WHERE id = '$teacher_id'";
    if($success && !mysqli_query($conn, $delete_teacher_sql)) {
        $message = "Error deleting teacher: " . mysqli_error($conn);
        $message_type = 'danger';
        $success = false;
    }

    // 4. Delete the associated user account if found
    if ($success && $user_id) {
        $delete_user_sql = "DELETE FROM users WHERE id = '$user_id' AND role = 'teacher'";
        if (!mysqli_query($conn, $delete_user_sql)) {
            $message = "Error deleting associated user account: " . mysqli_error($conn);
            $message_type = 'danger';
            $success = false;
        }
    }

    if($success) {
        mysqli_commit($conn);
        $message = "Teacher and all associated data deleted successfully!";
        $message_type = 'success';
    } else {
        mysqli_rollback($conn);
    }
}

// Get all teachers
$res = mysqli_query($conn, "SELECT * FROM teachers ORDER BY full_name ASC");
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
            <li><a href="add_student.php">Add Student</a></li>
            <li><a href="edit_student.php">Edit Student</a></li>
            <li><a href="promote_student.php">Promote Student</a></li>
            <li><a href="leaving_student.php">Mark Leaving</a></li>
            <li><a href="view_students.php">View Students</a></li>
            <li><a href="add_teacher.php">Add Teacher</a></li>
            <li><a href="edit_teacher.php">Edit Teacher</a></li>
            <li><a href="assign_teacher.php">Assign Teacher</a></li>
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
                <h2>All Teachers</h2>
            </div>
            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>" role="alert">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <!-- Print Header (hidden on screen, shown in print) -->
                <div class="print-header" style="display: none;">
                    <h1>Hindu College Colombo - Teachers Report</h1>
                    <p>Complete List of All Teachers</p>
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
        <th>Actions</th>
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
        <td>
                                            <a href="edit_teacher.php?id=<?php echo $row['id']; ?>" class="btn btn-secondary btn-sm">Edit</a>
                                            <a href="view_teachers.php?action=delete&id=<?php echo $row['id']; ?>" 
                                               class="btn btn-danger btn-sm" 
                                               onclick="return confirm('Are you sure you want to delete this teacher?');">Delete</a>
                                            <a href="assign_teacher.php?id=<?php echo $row['id']; ?>" class="btn btn-primary btn-sm">Assign Grades</a>
        </td>
    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center">No teachers found.</td>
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
