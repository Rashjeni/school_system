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
                // IMPORTANT: Ensure your `teachers` table has a `user_id` column referencing the `users` table `id`.
                // If your `teachers` table uses its `id` as the primary key and it's also the `user_id`, adjust accordingly.
                // For this implementation, we assume `teachers.id` will also be the `user_id` for simplicity if not separate PK.
                // If `teachers` has its own auto-incrementing `id` and a separate `user_id` foreign key, use that.
                // For now, I'm assuming `teachers.id` can be set to the `user_id` from the `users` table.
                $insert_teacher_sql = "INSERT INTO teachers (id, full_name, subject, user_id) VALUES ('$user_id', '$full_name', '$subject', '$user_id')";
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
