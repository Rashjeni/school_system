<?php
include '../config/db.php';
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../login.php");
    exit;
}

$message = '';
$message_type = '';

// Fetch all school sections
$school_sections_query = mysqli_query($conn, "SELECT id, title FROM school_sections ORDER BY title ASC");
$school_sections = mysqli_fetch_all($school_sections_query, MYSQLI_ASSOC);

if(isset($_POST['add_section_head'])){
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $school_section_id = mysqli_real_escape_string($conn, $_POST['school_section_id']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];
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

            mysqli_begin_transaction($conn);
            $success = true;

            // 1. Insert into users table
            $insert_user_sql = "INSERT INTO users (username, password, role) VALUES ('$username', '$hashed_password', 'section_head')";
            if(mysqli_query($conn, $insert_user_sql)){
                $user_id = mysqli_insert_id($conn);

                // 2. Insert into section_heads table
                $insert_section_head_sql = "INSERT INTO section_heads (user_id, school_section_id, full_name, email, phone) VALUES ('$user_id', '$school_section_id', '$full_name', '$email', '$phone')";
                if(!mysqli_query($conn, $insert_section_head_sql)){
                    $message = "Error adding section head: " . mysqli_error($conn);
                    $message_type = 'danger';
                    $success = false;
                } else {
                    $message = "Section Head and user account created successfully!";
                    $message_type = 'success';
                    $_POST = array();
                }
            } else {
                $message = "Error creating user account: " . mysqli_error($conn);
                $message_type = 'danger';
                $success = false;
            }

            if($success){
                mysqli_commit($conn);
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
    <title>Add Section Head - Hindu College Colombo</title>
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
                <h2>Add New Section Head</h2>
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
                        <label for="school_section_id">Assigned Section:</label>
                        <select id="school_section_id" name="school_section_id" required>
                            <option value="">Select Section</option>
                            <?php foreach ($school_sections as $section): ?>
                                <option value="<?php echo $section['id']; ?>"
                                    <?php echo (($_POST['school_section_id'] ?? '') == $section['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($section['title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small>Assign the section head to a predefined school section.</small>
                    </div>
                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone:</label>
                        <input type="text" id="phone" name="phone" 
                               value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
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
                    <button type="submit" name="add_section_head" class="btn btn-primary">Add Section Head</button>
                </form>
            </div>
        </div>
    </div>

    <footer class="footer">
        <p>&copy; <?php echo date("Y"); ?> School System. All rights reserved.</p>
    </footer>
    <script src="../assets/js/script.js"></script>
</body>
</html>
