<?php
include '../config/db.php';
session_start();
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'teacher'){
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$teacher_id_query = mysqli_query($conn, "SELECT id FROM teachers WHERE user_id = '$user_id'");
$teacher_id_data = mysqli_fetch_assoc($teacher_id_query);
$teacher_actual_id = $teacher_id_data['id'];

$message = '';
$message_type = '';

// Get students in teacher's assigned grades with class information
$students_res = mysqli_query($conn, "
    SELECT s.*, g.grade_number AS current_grade_number, c.class_name
    FROM students s
    JOIN classes c ON s.class_id = c.id
    JOIN grades g ON c.grade_id = g.id
    JOIN teacher_class tc ON c.id = tc.class_id
    WHERE tc.teacher_id = '$teacher_actual_id' AND s.status='active'
    ORDER BY g.grade_number ASC, c.class_name ASC, s.full_name ASC
");

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Assigned Students - Hindu College Colombo</title>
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
            <li><a href="promote_student.php">Promote Student</a></li>
            <li><a href="request_grade.php">Request Grade</a></li>
            <li><a href="profile.php">My Profile</a></li>
            <li><a href="../logout.php" class="btn btn-danger">Logout</a></li>
        </ul>
    </nav>

    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>Assigned Students</h2>
            </div>
            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <!-- Print Header (hidden on screen, shown in print) -->
                <div class="print-header" style="display: none;">
                    <h1>Hindu College Colombo - My Students Report</h1>
                    <p>Students Assigned to My Classes</p>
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
        <th>Father's Name</th>
        <th>Mother's Name</th>
        <th>Blood Group</th>
        <th>Grade</th>
                                <th>Class</th>
                                <th>Status</th>
        <th>Actions</th>
    </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($students_res) > 0): ?>
                                <?php while($row = mysqli_fetch_assoc($students_res)): ?>
    <tr>
                                        <td><?php echo htmlspecialchars($row['id']); ?></td>
                                        <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['father_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['mother_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['blood_group'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['current_grade_number']); ?></td>
                                        <td><?php echo htmlspecialchars($row['class_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars(ucfirst($row['status'])); ?></td>
                                        <td>
                                            <a href="promote_student.php?student_id=<?php echo $row['id']; ?>" class="btn btn-primary btn-sm">Promote</a>
                                            <!-- Teachers might not have edit/delete, but if they did, add here -->
        </td>
    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="text-center">No active students assigned to you.</td>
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
