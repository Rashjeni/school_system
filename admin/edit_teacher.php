<?php
include '../config/db.php';
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../login.php");
    exit;
}

$message = '';
$message_type = '';

if(!isset($_GET['id'])) {
    header("Location: view_teachers.php");
    exit;
}

$id = mysqli_real_escape_string($conn, $_GET['id']);

$teacher_query = mysqli_query($conn, "SELECT * FROM teachers WHERE id='$id'");
if(mysqli_num_rows($teacher_query) == 0) {
    header("Location: view_teachers.php");
    exit;
}
$teacher = mysqli_fetch_assoc($teacher_query);

if(isset($_POST['update'])){
    $name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $subject = mysqli_real_escape_string($conn, $_POST['subject']);
    $date_of_birth = mysqli_real_escape_string($conn, $_POST['date_of_birth']);
    $permanent_address = mysqli_real_escape_string($conn, $_POST['permanent_address']);
    $date_of_first_appointment = mysqli_real_escape_string($conn, $_POST['date_of_first_appointment']);
    $appointed_subject = mysqli_real_escape_string($conn, $_POST['appointed_subject']);
    $teacher_grade = mysqli_real_escape_string($conn, $_POST['teacher_grade']);
    $education_qualification = mysqli_real_escape_string($conn, $_POST['education_qualification']);
    $professional_qualifications = mysqli_real_escape_string($conn, $_POST['professional_qualifications']);
    $medium = mysqli_real_escape_string($conn, $_POST['medium']);
    $mobile_number = mysqli_real_escape_string($conn, $_POST['mobile_number']);

    $update_sql = "UPDATE teachers SET 
                    full_name='$name', 
                    subject='$subject',
                    date_of_birth='$date_of_birth',
                    permanent_address='$permanent_address',
                    date_of_first_appointment='$date_of_first_appointment',
                    appointed_subject='$appointed_subject',
                    teacher_grade='$teacher_grade',
                    education_qualification='$education_qualification',
                    professional_qualifications='$professional_qualifications',
                    medium='$medium',
                    mobile_number='$mobile_number'
                   WHERE id='$id'";
    if(mysqli_query($conn, $update_sql)){
        $message = "Teacher updated successfully!";
        $message_type = 'success';
        // Refresh teacher data after update
    $teacher = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM teachers WHERE id='$id'"));
    } else {
        $message = "Error updating teacher: " . mysqli_error($conn);
        $message_type = 'danger';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Teacher - Hindu College Colombo</title>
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
                <h2>Edit Teacher: <?php echo htmlspecialchars($teacher['full_name']); ?></h2>
            </div>
            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>
<form method="post">
                    <div class="form-group">
                        <label for="full_name">Full Name:</label>
                        <input type="text" id="full_name" name="full_name" 
                               value="<?php echo htmlspecialchars($teacher['full_name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="subject">Subject:</label>
                        <input type="text" id="subject" name="subject" 
                               value="<?php echo htmlspecialchars($teacher['subject']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="date_of_birth">Date of Birth:</label>
                        <input type="date" id="date_of_birth" name="date_of_birth" 
                               value="<?php echo htmlspecialchars($teacher['date_of_birth']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="permanent_address">Permanent Address:</label>
                        <textarea id="permanent_address" name="permanent_address" rows="3"><?php echo htmlspecialchars($teacher['permanent_address']); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="date_of_first_appointment">Date of First Appointment:</label>
                        <input type="date" id="date_of_first_appointment" name="date_of_first_appointment" 
                               value="<?php echo htmlspecialchars($teacher['date_of_first_appointment']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="appointed_subject">Appointed Subject:</label>
                        <input type="text" id="appointed_subject" name="appointed_subject" 
                               value="<?php echo htmlspecialchars($teacher['appointed_subject']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="teacher_grade">Teacher Grade:</label>
                        <input type="text" id="teacher_grade" name="teacher_grade" 
                               value="<?php echo htmlspecialchars($teacher['teacher_grade']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="education_qualification">Education Qualification:</label>
                        <textarea id="education_qualification" name="education_qualification" rows="3"><?php echo htmlspecialchars($teacher['education_qualification']); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="professional_qualifications">Professional Qualifications:</label>
                        <textarea id="professional_qualifications" name="professional_qualifications" rows="3"><?php echo htmlspecialchars($teacher['professional_qualifications']); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="medium">Medium:</label>
                        <select id="medium" name="medium">
                            <option value="">Select Medium</option>
                            <option value="Sinhala" <?php echo ($teacher['medium'] == 'Sinhala') ? 'selected' : ''; ?>>Sinhala</option>
                            <option value="Tamil" <?php echo ($teacher['medium'] == 'Tamil') ? 'selected' : ''; ?>>Tamil</option>
                            <option value="English" <?php echo ($teacher['medium'] == 'English') ? 'selected' : ''; ?>>English</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="mobile_number">Mobile Number:</label>
                        <input type="text" id="mobile_number" name="mobile_number" 
                               value="<?php echo htmlspecialchars($teacher['mobile_number'] ?? ''); ?>">
                    </div>
                    <button type="submit" name="update" class="btn btn-primary">Update Teacher</button>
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
