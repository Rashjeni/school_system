<?php
include '../config/db.php';
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../login.php");
    exit;
}

$message = '';
$message_type = '';
$section_head_id = $_GET['id'] ?? 0;

// Fetch all school sections
$school_sections_query = mysqli_query($conn, "SELECT id, title FROM school_sections ORDER BY title ASC");
$school_sections = mysqli_fetch_all($school_sections_query, MYSQLI_ASSOC);

// Fetch section head data
if ($section_head_id) {
    $section_head_query = mysqli_query($conn, "SELECT sh.*, u.username 
                                               FROM section_heads sh
                                               JOIN users u ON sh.user_id = u.id
                                               WHERE sh.id = '$section_head_id'");
    if (mysqli_num_rows($section_head_query) > 0) {
        $section_head_data = mysqli_fetch_assoc($section_head_query);
    } else {
        $message = "Section Head not found!";
        $message_type = 'danger';
        $section_head_id = 0;
    }
}

if(isset($_POST['edit_section_head']) && $section_head_id){
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $school_section_id = mysqli_real_escape_string($conn, $_POST['school_section_id']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    $user_id = $section_head_data['user_id'];
    $success = true;

    // Validate passwords match if provided
    if (!empty($password) && $password !== $confirm_password) {
        $message = "Error: Passwords do not match!";
        $message_type = 'danger';
        $success = false;
    }

    if ($success) {
        mysqli_begin_transaction($conn);

        // 1. Update users table
        $update_user_sql = "UPDATE users SET username = '$username'";
        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $update_user_sql .= ", password = '$hashed_password'";
        }
        $update_user_sql .= " WHERE id = '$user_id'";

        if(mysqli_query($conn, $update_user_sql)){
            // 2. Update section_heads table
            $update_section_head_sql = "UPDATE section_heads 
                                        SET full_name = '$full_name',
                                            school_section_id = '$school_section_id',
                                            email = '$email',
                                            phone = '$phone'
                                        WHERE id = '$section_head_id'";

            if(!mysqli_query($conn, $update_section_head_sql)){
                $message = "Error updating section head: " . mysqli_error($conn);
                $message_type = 'danger';
                $success = false;
            }
        } else {
            $message = "Error updating user account: " . mysqli_error($conn);
            $message_type = 'danger';
            $success = false;
        }

        if($success){
            mysqli_commit($conn);
            $message = "Section Head details and user account updated successfully!";
            $message_type = 'success';
            // Re-fetch data to show updated info
            $section_head_query = mysqli_query($conn, "SELECT sh.*, u.username FROM section_heads sh JOIN users u ON sh.user_id = u.id WHERE sh.id = '$section_head_id'");
            $section_head_data = mysqli_fetch_assoc($section_head_query);
        } else {
            mysqli_rollback($conn);
            if (empty($message)) {
                 $message = "An unexpected error occurred during the update.";
                 $message_type = 'danger';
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
    <title>Edit Section Head - Hindu College Colombo</title>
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
                <h2>Edit Section Head</h2>
            </div>
            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <?php if ($section_head_id && isset($section_head_data)): ?>
                <form method="post">
                    <div class="form-group">
                        <label for="full_name">Full Name:</label>
                        <input type="text" id="full_name" name="full_name" required 
                               value="<?php echo htmlspecialchars($section_head_data['full_name'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="school_section_id">Assigned Section:</label>
                        <select id="school_section_id" name="school_section_id" required>
                            <option value="">Select Section</option>
                            <?php foreach ($school_sections as $section): ?>
                                <option value="<?php echo $section['id']; ?>"
                                    <?php echo ((($section_head_data['school_section_id'] ?? '') == $section['id']) || (($_POST['school_section_id'] ?? '') == $section['id'])) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($section['title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small>Assign the section head to a predefined school section.</small>
                    </div>
                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" 
                               value="<?php echo htmlspecialchars($section_head_data['email'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone:</label>
                        <input type="text" id="phone" name="phone" 
                               value="<?php echo htmlspecialchars($section_head_data['phone'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="username">Username:</label>
                        <input type="text" id="username" name="username" required 
                               value="<?php echo htmlspecialchars($section_head_data['username'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="password">New Password (leave blank to keep current):</label>
                        <input type="password" id="password" name="password">
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password:</label>
                        <input type="password" id="confirm_password" name="confirm_password">
                    </div>
                    <button type="submit" name="edit_section_head" class="btn btn-primary">Update Section Head</button>
                </form>
                <?php else: ?>
                    <div class="alert alert-info">Please select a Section Head to edit.</div>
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
