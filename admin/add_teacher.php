<?php
include '../config/db.php';
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../login.php");
    exit;
}

$message = '';
$message_type = '';

if(isset($_POST['add_teacher'])){
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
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
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password']; // Not escaped yet, will be hashed
    $confirm_password = $_POST['confirm_password'];

    // Validate passwords match
    if ($password !== $confirm_password) {
        $message = "Error: Passwords do not match!";
        $message_type = 'danger';
    } else {
        // Check if username already exists
        $check_username_sql = "SELECT id FROM users WHERE username = '$username'";
        $check_username_res = mysqli_query($conn, $check_username_sql);
        if (mysqli_num_rows($check_username_res) > 0) {
            $message = "Error: Username already exists. Please choose a different username.";
            $message_type = 'danger';
        } else {
            // Hash the password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Start a transaction (optional, but good for atomicity)
            mysqli_begin_transaction($conn);
            $success = true;

            // 1. Insert into users table
            $insert_user_sql = "INSERT INTO users (username, password, role) VALUES ('$username', '$hashed_password', 'teacher')";
            if(mysqli_query($conn, $insert_user_sql)){
                $user_id = mysqli_insert_id($conn);

                // 2. Insert into teachers table, linking with user_id
                $insert_teacher_sql = "INSERT INTO teachers (id, full_name, subject, date_of_birth, permanent_address, date_of_first_appointment, appointed_subject, teacher_grade, education_qualification, professional_qualifications, medium, mobile_number, user_id) 
                                       VALUES ('$user_id', '$full_name', '$subject', '$date_of_birth', '$permanent_address', '$date_of_first_appointment', '$appointed_subject', '$teacher_grade', '$education_qualification', '$professional_qualifications', '$medium', '$mobile_number', '$user_id')";
                if(!mysqli_query($conn, $insert_teacher_sql)){
                    $message = "Error adding teacher: " . mysqli_error($conn);
                    $message_type = 'danger';
                    $success = false;
                }
            } else {
                $message = "Error creating user account: " . mysqli_error($conn);
                $message_type = 'danger';
                $success = false;
            }

            if($success){
                mysqli_commit($conn);
                $message = "Teacher and user account added successfully!";
                $message_type = 'success';
                // Clear form fields after successful submission
                $_POST = array(); 
            } else {
                mysqli_rollback($conn);
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Teacher - Hindu College Colombo</title>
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
                <h2>Add New Teacher</h2>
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
                        <input type="text" id="full_name" name="full_name" required 
                               value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="subject">Subject:</label>
                        <input type="text" id="subject" name="subject" required 
                               value="<?php echo htmlspecialchars($_POST['subject'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="date_of_birth">Date of Birth:</label>
                        <input type="date" id="date_of_birth" name="date_of_birth" 
                               value="<?php echo htmlspecialchars($_POST['date_of_birth'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="permanent_address">Permanent Address:</label>
                        <textarea id="permanent_address" name="permanent_address" rows="3"><?php echo htmlspecialchars($_POST['permanent_address'] ?? ''); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="date_of_first_appointment">Date of First Appointment:</label>
                        <input type="date" id="date_of_first_appointment" name="date_of_first_appointment" 
                               value="<?php echo htmlspecialchars($_POST['date_of_first_appointment'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="appointed_subject">Appointed Subject:</label>
                        <input type="text" id="appointed_subject" name="appointed_subject" 
                               value="<?php echo htmlspecialchars($_POST['appointed_subject'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="teacher_grade">Teacher Grade:</label>
                        <input type="text" id="teacher_grade" name="teacher_grade" 
                               value="<?php echo htmlspecialchars($_POST['teacher_grade'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="education_qualification">Education Qualification:</label>
                        <textarea id="education_qualification" name="education_qualification" rows="3"><?php echo htmlspecialchars($_POST['education_qualification'] ?? ''); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="professional_qualifications">Professional Qualifications:</label>
                        <textarea id="professional_qualifications" name="professional_qualifications" rows="3"><?php echo htmlspecialchars($_POST['professional_qualifications'] ?? ''); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="medium">Medium:</label>
                        <select id="medium" name="medium">
                            <option value="">Select Medium</option>
                            <option value="Sinhala" <?php echo (($_POST['medium'] ?? '') == 'Sinhala') ? 'selected' : ''; ?>>Sinhala</option>
                            <option value="Tamil" <?php echo (($_POST['medium'] ?? '') == 'Tamil') ? 'selected' : ''; ?>>Tamil</option>
                            <option value="English" <?php echo (($_POST['medium'] ?? '') == 'English') ? 'selected' : ''; ?>>English</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="mobile_number">Mobile Number:</label>
                        <input type="text" id="mobile_number" name="mobile_number" 
                               value="<?php echo htmlspecialchars($_POST['mobile_number'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="username">Username:</label>
                        <input type="text" id="username" name="username" required 
                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="password">Password:</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password:</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                    <button type="submit" name="add_teacher" class="btn btn-primary">Add Teacher</button>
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
