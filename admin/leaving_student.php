<?php
include '../config/db.php';
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../login.php");
    exit;
}

$message = '';
$message_type = '';

if(isset($_POST['mark_leaving'])) {
    $student_id = mysqli_real_escape_string($conn, $_POST['student_id']);

    $res = mysqli_query($conn, "SELECT full_name, status FROM students WHERE id='$student_id'");
    if(mysqli_num_rows($res) > 0) {
        $row = mysqli_fetch_assoc($res);
        $student_name = $row['full_name'];
        $current_status = $row['status'];

        if ($current_status == 'active') {
            mysqli_query($conn, "UPDATE students SET status='left' WHERE id='$student_id'");
            mysqli_query($conn, "INSERT INTO student_history (student_id, grade, action) 
                                 VALUES ('$student_id', (SELECT current_grade FROM students WHERE id='$student_id'), 'leave')");
            $message = "Student '$student_name' has been marked as leaving.";
            $message_type = 'success';
        } else {
            $message = "Error: Student '$student_name' is already marked as " . htmlspecialchars($current_status) . ".";
            $message_type = 'info';
        }
    } else {
        $message = "Error: Student not found.";
        $message_type = 'danger';
    }
}

// Fetch active students for the dropdown
$students_res = mysqli_query($conn, "SELECT s.id, s.full_name, g.grade_number 
                                   FROM students s
                                   JOIN grades g ON s.current_grade = g.id
                                   WHERE s.status='active'
                                   ORDER BY s.full_name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mark Student Leaving - Hindu College Colombo</title>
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
                <h2>Mark Student as Leaving</h2>
            </div>
            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>
                <form method="post">
                    <div class="form-group">
                        <label for="student_id">Select Student:</label>
                        <select id="student_id" name="student_id" required>
                            <?php if (mysqli_num_rows($students_res) > 0): ?>
                                <?php while($row = mysqli_fetch_assoc($students_res)): ?>
                                    <option value="<?php echo $row['id']; ?>">
                                        <?php echo htmlspecialchars($row['full_name']) . " (Grade " . htmlspecialchars($row['grade_number']) . ")"; ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <option value="">No active students to mark leaving</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <button type="submit" name="mark_leaving" class="btn btn-danger">Mark as Leaving</button>
                </form>
            </div>
        </div>
    </div>

    <footer class="footer">
        <p>&copy; <?php echo date("Y"); ?> Hindu College Colombo. All rights reserved.</p>
    </footer>
    <script src="../assets/js/script.js"></script>
</body>
</html>
