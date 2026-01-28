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
    header("Location: view_students.php");
    exit;
}

$id = mysqli_real_escape_string($conn, $_GET['id']);

// Fetch grades for the dropdown
$grades_res = mysqli_query($conn, "SELECT id, grade_number FROM grades ORDER BY grade_number ASC");
$grades = mysqli_fetch_all($grades_res, MYSQLI_ASSOC);

// Fetch streams for the dropdown (for grades 12-13)
$streams_res = mysqli_query($conn, "SELECT id, name FROM section_streams ORDER BY name ASC");
$streams = mysqli_fetch_all($streams_res, MYSQLI_ASSOC);

// Fetch student and user details
$student_query = mysqli_query($conn, "SELECT s.*, u.username, g.grade_number as current_grade_number 
                                   FROM students s
                                   JOIN users u ON s.user_id = u.id
                                   JOIN grades g ON s.current_grade = g.id
                                   WHERE s.id='$id'");
if(mysqli_num_rows($student_query) == 0) {
    header("Location: view_students.php");
    exit;
}
$student = mysqli_fetch_assoc($student_query);

$selected_grade_id = $student['current_grade'];
$selected_stream_name = $student['stream'];
$selected_class_id = $student['class_id'];

$selected_stream_id = '';
if (!empty($selected_stream_name)) {
    $stream_id_query = mysqli_query($conn, "SELECT id FROM section_streams WHERE name = '$selected_stream_name'");
    if ($stream_id_query && mysqli_num_rows($stream_id_query) > 0) {
        $selected_stream_id = mysqli_fetch_assoc($stream_id_query)['id'];
    }
}

$classes = [];
if (!empty($selected_grade_id)) {
    $classes_query_sql = "SELECT id, class_name FROM classes WHERE grade_id = '$selected_grade_id'";
    if (!empty($selected_stream_id)) {
        $classes_query_sql .= " AND stream_id = '$selected_stream_id'";
    } else {
        $classes_query_sql .= " AND stream_id IS NULL";
    }
    $classes_query_sql .= " ORDER BY class_name ASC";
    $classes_res = mysqli_query($conn, $classes_query_sql);
    $classes = mysqli_fetch_all($classes_res, MYSQLI_ASSOC);
}

if(isset($_POST['update'])){
    $admin_number = mysqli_real_escape_string($conn, $_POST['admin_number']);
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $father_name = mysqli_real_escape_string($conn, $_POST['father_name']);
    $father_occupation = mysqli_real_escape_string($conn, $_POST['father_occupation']);
    $mother_name = mysqli_real_escape_string($conn, $_POST['mother_name']);
    $mother_occupation = mysqli_real_escape_string($conn, $_POST['mother_occupation']);
    $blood_group = mysqli_real_escape_string($conn, $_POST['blood_group']);
    $sibling_name = mysqli_real_escape_string($conn, $_POST['sibling_name']);
    $sibling_grade = mysqli_real_escape_string($conn, $_POST['sibling_grade']);
    $parents_name = mysqli_real_escape_string($conn, $_POST['parents_name']);
    $contact_number = mysqli_real_escape_string($conn, $_POST['contact_number']);
    $grade_id_post = mysqli_real_escape_string($conn, $_POST['grade']);
    $class_id_post = !empty($_POST['class']) ? mysqli_real_escape_string($conn, $_POST['class']) : NULL;
    $stream_id_post = !empty($_POST['stream']) ? mysqli_real_escape_string($conn, $_POST['stream']) : NULL;

    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password']; // Not escaped yet, will be hashed
    $confirm_password = $_POST['confirm_password'];

    // Start a transaction for atomicity
    mysqli_begin_transaction($conn);
    $success = true;

    // 1. Update users table
    $user_id = $student['user_id'];
    $update_user_sql = "UPDATE users SET username='$username' WHERE id='$user_id'";
    if ($password) { // Only update password if provided
        if ($password !== $confirm_password) {
            $message = "Error: Passwords do not match!";
            $message_type = 'danger';
            $success = false;
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $update_user_sql = "UPDATE users SET username='$username', password='$hashed_password' WHERE id='$user_id'";
        }
    }

    if($success && !mysqli_query($conn, $update_user_sql)){
        $message = "Error updating user account: " . mysqli_error($conn);
        $message_type = 'danger';
        $success = false;
    }

    // Get stream name from stream_id if available
    $stream_name_for_student = NULL;
    if (!empty($stream_id_post)) {
        $stream_name_query = mysqli_query($conn, "SELECT name FROM section_streams WHERE id = '$stream_id_post'");
        $stream_name_for_student_data = mysqli_fetch_assoc($stream_name_query);
        $stream_name_for_student = $stream_name_for_student_data['name'] ?? NULL;
    }

    // 2. Update students table
    $update_student_sql = "UPDATE students SET 
                           admin_number='$admin_number', 
                           full_name='$full_name', 
                           father_name='$father_name',
                           father_occupation='$father_occupation',
                           mother_name='$mother_name',
                           mother_occupation='$mother_occupation',
                           blood_group='$blood_group',
                           sibling_name='$sibling_name',
                           sibling_grade='$sibling_grade',
                           parent_name='$parents_name', 
                           contact_number='$contact_number', 
                           current_grade='$grade_id_post', 
                           class_id=" . ($class_id_post ? "'$class_id_post'" : "NULL") . ",
                           stream=" . ($stream_name_for_student ? "'$stream_name_for_student'" : "NULL") . " 
                           WHERE id='$id'";
    
    if($success && !mysqli_query($conn, $update_student_sql)){
        $message = "Error updating student details: " . mysqli_error($conn);
        $message_type = 'danger';
        $success = false;
    }

    if($success){
        mysqli_commit($conn);
        $message = "Student and user account updated successfully!";
        $message_type = 'success';
        // Refresh student data after update
        $student_query = mysqli_query($conn, "SELECT s.*, u.username, g.grade_number as current_grade_number 
                                                           FROM students s
                                                           JOIN users u ON s.user_id = u.id
                                                           JOIN grades g ON s.current_grade = g.id
                                                           WHERE s.id='$id'");
        $student = mysqli_fetch_assoc($student_query);

        $selected_grade_id = $student['current_grade'];
        $selected_stream_name = $student['stream'];
        $selected_class_id = $student['class_id'];
        $selected_stream_id = '';
        if (!empty($selected_stream_name)) {
            $stream_id_query = mysqli_query($conn, "SELECT id FROM section_streams WHERE name = '$selected_stream_name'");
            if ($stream_id_query && mysqli_num_rows($stream_id_query) > 0) {
                $selected_stream_id = mysqli_fetch_assoc($stream_id_query)['id'];
            }
        }

        $classes = [];
        if (!empty($selected_grade_id)) {
            $classes_query_sql = "SELECT id, class_name FROM classes WHERE grade_id = '$selected_grade_id'";
            if (!empty($selected_stream_id)) {
                $classes_query_sql .= " AND stream_id = '$selected_stream_id'";
            } else {
                $classes_query_sql .= " AND stream_id IS NULL";
            }
            $classes_query_sql .= " ORDER BY class_name ASC";
            $classes_res = mysqli_query($conn, $classes_query_sql);
            $classes = mysqli_fetch_all($classes_res, MYSQLI_ASSOC);
        }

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
    <title>Edit Student - Hindu College Colombo</title>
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
                <h2>Edit Student: <?php echo htmlspecialchars($student['full_name']); ?></h2>
            </div>
            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>" role="alert">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>
<form method="post">
                    <div class="form-group">
                        <label for="admin_number">Admission Number:</label>
                        <input type="text" id="admin_number" name="admin_number" required 
                               value="<?php echo htmlspecialchars($student['admin_number']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="full_name">Full Name:</label>
                        <input type="text" id="full_name" name="full_name" required 
                               value="<?php echo htmlspecialchars($student['full_name']); ?>">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="father_name">Father's Name:</label>
                            <input type="text" id="father_name" name="father_name" 
                                   value="<?php echo htmlspecialchars($student['father_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="father_occupation">Father's Occupation:</label>
                            <input type="text" id="father_occupation" name="father_occupation" 
                                   value="<?php echo htmlspecialchars($student['father_occupation'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="mother_name">Mother's Name:</label>
                            <input type="text" id="mother_name" name="mother_name" 
                                   value="<?php echo htmlspecialchars($student['mother_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="mother_occupation">Mother's Occupation:</label>
                            <input type="text" id="mother_occupation" name="mother_occupation" 
                                   value="<?php echo htmlspecialchars($student['mother_occupation'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="blood_group">Blood Group:</label>
                        <select id="blood_group" name="blood_group">
                            <option value="">Select Blood Group</option>
                            <?php 
                            $bg_options = ['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'];
                            foreach($bg_options as $option): ?>
                                <option value="<?php echo $option; ?>" <?php echo (($student['blood_group'] ?? '') == $option) ? 'selected' : ''; ?>>
                                    <?php echo $option; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="card-subtitle">
                        <h3>Sibling Information (If in this school)</h3>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="sibling_name">Sibling Name:</label>
                            <input type="text" id="sibling_name" name="sibling_name" 
                                   value="<?php echo htmlspecialchars($student['sibling_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="sibling_grade">Sibling Grade:</label>
                            <input type="text" id="sibling_grade" name="sibling_grade" 
                                   value="<?php echo htmlspecialchars($student['sibling_grade'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="parents_name">Guardians' Name (If different from parents):</label>
                        <input type="text" id="parents_name" name="parents_name" 
                               value="<?php echo htmlspecialchars($student['parent_name']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="contact_number">Contact Number:</label>
                        <input type="text" id="contact_number" name="contact_number" 
                               value="<?php echo htmlspecialchars($student['contact_number']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="grade">Grade:</label>
                        <select id="grade" name="grade" required onchange="updateClasses()">
                            <option value="">Select Grade</option>
                            <?php foreach ($grades as $grade): ?>
                                <option value="<?php echo $grade['id']; ?>"
                                    <?php echo (($selected_grade_id == $grade['id'])) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($grade['grade_number']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" id="stream-group" style="display: <?php echo ($student['current_grade_number'] == '12' || $student['current_grade_number'] == '13') ? 'block' : 'none'; ?>;">
                        <label for="stream">Stream:</label>
                        <select id="stream" name="stream" onchange="updateClasses()">
                            <option value="">Select Stream</option>
                            <?php foreach ($streams as $stream): ?>
                                <option value="<?php echo $stream['id']; ?>"
                                    <?php echo (($selected_stream_id == $stream['id'])) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($stream['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" id="class-group" style="display: <?php echo !empty($classes) ? 'block' : 'none'; ?>;">
                        <label for="class">Class:</label>
                        <select id="class" name="class" required>
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>"
                                    <?php echo (($selected_class_id == $class['id'])) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class['class_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="username">Login Username:</label>
                        <input type="text" id="username" name="username" required 
                               value="<?php echo htmlspecialchars($student['username']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="password">New Login Password (leave blank to keep current):</label>
                        <input type="password" id="password" name="password">
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password:</label>
                        <input type="password" id="confirm_password" name="confirm_password">
                    </div>
                    <button type="submit" name="update" class="btn btn-primary">Update Student</button>
                </form>
            </div>
        </div>
    </div>

    <footer class="footer">
        <p>&copy; <?php echo date("Y"); ?> Hindu College Colombo. All rights reserved.</p>
    </footer>
    <script>
        function updateClasses() {
            const gradeSelect = document.getElementById('grade');
            const streamSelect = document.getElementById('stream');
            const classSelect = document.getElementById('class');
            const streamGroup = document.getElementById('stream-group');
            const classGroup = document.getElementById('class-group');

            const selectedGradeId = gradeSelect.value;
            let selectedGradeNumber = null;
            if (selectedGradeId) {
                selectedGradeNumber = gradeSelect.options[gradeSelect.selectedIndex].text.replace('Grade ', '');
            }
            const selectedStreamId = streamSelect.value;

            classSelect.innerHTML = '<option value="">Select Class</option>';
            classGroup.style.display = 'none';
            streamGroup.style.display = 'none';

            if (selectedGradeId) {
                // Show stream selection only for grades 12 and 13
                if (selectedGradeNumber == '12' || selectedGradeNumber == '13') {
                    streamGroup.style.display = 'block';
                } else {
                    streamSelect.value = ''; // Reset stream if not grades 12/13
                }

                // Fetch classes based on selected grade and stream
                fetch('../ajax/get_classes.php?grade_id=' + selectedGradeId + (selectedStreamId ? '&stream_id=' + selectedStreamId : ''))
                    .then(response => response.json())
                    .then(data => {
                        if (data.length > 0) {
                            data.forEach(function(classItem) {
                                const option = document.createElement('option');
                                option.value = classItem.id;
                                option.textContent = classItem.class_name;
                                classSelect.appendChild(option);
                            });
                            classGroup.style.display = 'block';
                            // Pre-select the student's current class if editing
                            if ("<?php echo $selected_class_id; ?>" && selectedGradeId == "<?php echo $selected_grade_id; ?>" && (selectedStreamId == "<?php echo $selected_stream_id; ?>" || (!selectedStreamId && !"<?php echo $selected_stream_id; ?>"))) {
                                classSelect.value = "<?php echo $selected_class_id; ?>";
                            }

                        }
                    })
                    .catch(error => console.error('Error fetching classes:', error));
            }
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            updateClasses();
        });
    </script>
</body>
</html>
