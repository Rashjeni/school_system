<?php
include '../config/db.php';
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'teacher'){
    header("Location: ../login.php");
    exit;
}

$teacher_id = $_SESSION['user_id']; // Assuming user_id for teacher is their teacher ID

$message = '';
$message_type = '';

// Get students in teacher's assigned grades
$students_res_query = mysqli_query($conn, "
    SELECT s.id, s.full_name, g.grade_number AS current_grade_number, s.current_grade
    FROM students s
    JOIN teacher_grade tg ON s.current_grade = tg.grade_id
    JOIN grades g ON s.current_grade = g.id
    WHERE tg.teacher_id = '$teacher_id' AND s.status='active'
    ORDER BY g.grade_number ASC, s.full_name ASC
");

if(isset($_POST['promote'])){
    $student_id = mysqli_real_escape_string($conn, $_POST['student_id']);

    // Verify if student is in one of the teacher's assigned grades and is active
    $verify_student_query = mysqli_query($conn, "
        SELECT s.current_grade, s.full_name
        FROM students s
        JOIN teacher_grade tg ON s.current_grade = tg.grade_id
        WHERE s.id='$student_id' AND tg.teacher_id = '$teacher_id' AND s.status='active'
    ");

    if(mysqli_num_rows($verify_student_query) > 0) {
        $student_data_promote = mysqli_fetch_assoc($verify_student_query);
        $current_grade = $student_data_promote['current_grade'];
        $student_name = $student_data_promote['full_name'];

        if($current_grade < 13){
            $new_grade = $current_grade + 1;
            mysqli_query($conn, "UPDATE students SET current_grade='$new_grade' WHERE id='$student_id'");
            mysqli_query($conn, "INSERT INTO student_history (student_id, grade, action) 
                                 VALUES ('$student_id', '$new_grade', 'promote')");
            $message = "Student '$student_name' promoted to Grade $new_grade!";
            $message_type = 'success';
        } else {
            $message = "Error: Student '$student_name' has completed Grade 13. Only an Admin can mark them as leaving.";
            $message_type = 'danger';
        }
    } else {
        $message = "Error: Student not found, not active, or not in your assigned grades.";
        $message_type = 'danger';
    }
}

// Re-fetch students after potential promotion to update the dropdown
$students_res_dropdown = mysqli_query($conn, "
    SELECT s.id, s.full_name, g.grade_number AS current_grade_number
    FROM students s
    JOIN teacher_grade tg ON s.current_grade = tg.grade_id
    JOIN grades g ON s.current_grade = g.id
    WHERE tg.teacher_id = '$teacher_id' AND s.status='active'
    ORDER BY g.grade_number ASC, s.full_name ASC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Promote Student - Hindu College Colombo</title>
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
            <li><a href="profile.php">My Profile</a></li>
            <li><a href="add_student.php">Add Student</a></li>
            <li><a href="promote_student.php">Promote Student</a></li>
            <li><a href="view_students.php">View Students</a></li>
            <li><a href="request_grade.php">Request Grade</a></li>
            <li><a href="../logout.php" class="btn btn-danger">Logout</a></li>
        </ul>
    </nav>

    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>Promote Student</h2>
            </div>
            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>
                <form method="post">
                    <div class="form-group">
                        <label for="student_id">Select Student to Promote:</label>
                        <select id="student_id" name="student_id" required>
                            <?php if (mysqli_num_rows($students_res_dropdown) > 0): ?>
                                <?php while($row = mysqli_fetch_assoc($students_res_dropdown)): ?>
                                    <option value="<?php echo $row['id']; ?>">
                                        <?php echo htmlspecialchars($row['full_name']) . " - Grade " . htmlspecialchars($row['current_grade_number']); ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <option value="">No active students in your assigned grades to promote</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <button type="submit" name="promote" class="btn btn-primary">Promote Student</button>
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
