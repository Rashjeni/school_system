<?php
include '../config/db.php';
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'teacher'){
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id']; // Assuming user_id for teacher is their user ID

$message = '';
$message_type = '';

// Get grades assigned to the current teacher
$grades_res = mysqli_query($conn, "SELECT g.id, g.grade_number 
    FROM grades g 
    JOIN teacher_grade tg ON g.id = tg.grade_id 
                                   WHERE tg.teacher_id = (SELECT id FROM teachers WHERE user_id = '$user_id')
                                   ORDER BY g.grade_number ASC");
$assigned_grades = [];
while($row = mysqli_fetch_assoc($grades_res)) {
    $assigned_grades[] = $row;
}

// Fetch streams for the dropdown (for grades 12-13)
$streams_res = mysqli_query($conn, "SELECT id, name FROM section_streams ORDER BY name ASC");
$streams = mysqli_fetch_all($streams_res, MYSQLI_ASSOC);

$selected_grade_id = $_POST['grade'] ?? '';
$selected_stream_id = $_POST['stream'] ?? '';
$classes = [];

if (!empty($selected_grade_id)) {
    $classes_query_sql = "SELECT id, class_name FROM classes WHERE grade_id = '$selected_grade_id'";
    if (!empty($selected_stream_id)) {
        $classes_query_sql .= " AND stream_id = '$selected_stream_id'";
    } else {
        $classes_query_sql .= " AND stream_id IS NULL"; // For non-streamed grades
    }
    $classes_query_sql .= " ORDER BY class_name ASC";
    $classes_res = mysqli_query($conn, $classes_query_sql);
    $classes = mysqli_fetch_all($classes_res, MYSQLI_ASSOC);
}

if(isset($_POST['add_student'])) {
    $admission_number = mysqli_real_escape_string($conn, $_POST['admission_number']);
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
    $grade_id = mysqli_real_escape_string($conn, $_POST['grade']);
    $class_id = !empty($_POST['class']) ? mysqli_real_escape_string($conn, $_POST['class']) : NULL;
    $stream_id_post = !empty($_POST['stream']) ? mysqli_real_escape_string($conn, $_POST['stream']) : NULL; // Store selected stream for student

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
            // Check if admission number already exists
            $check_admission_sql = "SELECT id FROM students WHERE admin_number = '$admission_number'";
            $check_admission_res = mysqli_query($conn, $check_admission_sql);
            if (mysqli_num_rows($check_admission_res) > 0) {
                $message = "Error: Admission Number already exists. Please use a unique admission number.";
                $message_type = 'danger';
            } else {
                // Check if the selected grade is one of the teacher's assigned grades
                $is_assigned = false;
                foreach($assigned_grades as $g) {
                    if($g['id'] == $grade_id) {
                        $is_assigned = true;
                        break;
                    }
                }

                if(!$is_assigned) {
                    $message = "Error: You can only add students to your assigned grades.";
                    $message_type = 'danger';
                } else {
                    // Hash the password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                    mysqli_begin_transaction($conn);
                    $success = true;

                    // 1. Insert into users table
                    $insert_user_sql = "INSERT INTO users (username, password, role) VALUES ('$username', '$hashed_password', 'student')";
                    if(mysqli_query($conn, $insert_user_sql)){
                        $insert_user_id = mysqli_insert_id($conn);

                        // Get stream name from stream_id if available
                        $stream_name_for_student = NULL;
                        if (!empty($stream_id_post)) {
                            $stream_name_query = mysqli_query($conn, "SELECT name FROM section_streams WHERE id = '$stream_id_post'");
                            $stream_name_for_student_data = mysqli_fetch_assoc($stream_name_query);
                            $stream_name_for_student = $stream_name_for_student_data['name'] ?? NULL;
                        }

                        // 2. Insert into students table, linking with user_id and new fields
                        $insert_student_sql = "INSERT INTO students 
                                                (user_id, admission_number, full_name, father_name, father_occupation, mother_name, mother_occupation, blood_group, sibling_name, sibling_grade, parent_name, contact_number, current_grade, joined_grade, class_id, stream) 
                                                VALUES 
                                                ('$insert_user_id', '$admission_number', '$full_name', '$father_name', '$father_occupation', '$mother_name', '$mother_occupation', '$blood_group', '$sibling_name', '$sibling_grade', '$parents_name', '$contact_number', '$grade_id', '$grade_id', " . ($class_id ? "'$class_id'" : "NULL") . ", " . ($stream_name_for_student ? "'$stream_name_for_student'" : "NULL") . ")";
                        if(mysqli_query($conn, $insert_student_sql)) {
        $student_id = mysqli_insert_id($conn);
                            // Add to history
        mysqli_query($conn, "INSERT INTO student_history (student_id, grade, action) 
                                                 VALUES ('$student_id', '$grade_id', 'join')");
                            $message = "Student and user account added successfully!";
                            $message_type = 'success';
                            // Clear form fields after successful submission
                            $_POST = array(); 
                        } else {
                            $message = "Error adding student details: " . mysqli_error($conn);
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
    } else {
                        mysqli_rollback($conn);
                    }
                }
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
    <title>Add Student - Hindu College Colombo</title>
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
            <li><a href="view_students.php">View Students</a></li>
            <li><a href="promote_student.php">Promote Student</a></li>
            <li><a href="request_grade.php">Request Grade</a></li>
            <li><a href="profile.php">My Profile</a></li>
            <li><a href="../logout.php" class="btn btn-danger">Logout</a></li>
        </ul>
    </nav>

    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>Add New Student</h2>
            </div>
            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>
<form method="post">
                    <div class="form-group">
                        <label for="admission_number">Admission Number:</label>
                        <input type="text" id="admission_number" name="admission_number" required 
                               value="<?php echo htmlspecialchars($_POST['admission_number'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="full_name">Full Name:</label>
                        <input type="text" id="full_name" name="full_name" required 
                               value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="father_name">Father's Name:</label>
                            <input type="text" id="father_name" name="father_name" 
                                   value="<?php echo htmlspecialchars($_POST['father_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="father_occupation">Father's Occupation:</label>
                            <input type="text" id="father_occupation" name="father_occupation" 
                                   value="<?php echo htmlspecialchars($_POST['father_occupation'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="mother_name">Mother's Name:</label>
                            <input type="text" id="mother_name" name="mother_name" 
                                   value="<?php echo htmlspecialchars($_POST['mother_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="mother_occupation">Mother's Occupation:</label>
                            <input type="text" id="mother_occupation" name="mother_occupation" 
                                   value="<?php echo htmlspecialchars($_POST['mother_occupation'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="blood_group">Blood Group:</label>
                        <select id="blood_group" name="blood_group">
                            <option value="">Select Blood Group</option>
                            <option value="A+" <?php echo (($_POST['blood_group'] ?? '') == 'A+') ? 'selected' : ''; ?>>A+</option>
                            <option value="A-" <?php echo (($_POST['blood_group'] ?? '') == 'A-') ? 'selected' : ''; ?>>A-</option>
                            <option value="B+" <?php echo (($_POST['blood_group'] ?? '') == 'B+') ? 'selected' : ''; ?>>B+</option>
                            <option value="B-" <?php echo (($_POST['blood_group'] ?? '') == 'B-') ? 'selected' : ''; ?>>B-</option>
                            <option value="O+" <?php echo (($_POST['blood_group'] ?? '') == 'O+') ? 'selected' : ''; ?>>O+</option>
                            <option value="O-" <?php echo (($_POST['blood_group'] ?? '') == 'O-') ? 'selected' : ''; ?>>O-</option>
                            <option value="AB+" <?php echo (($_POST['blood_group'] ?? '') == 'AB+') ? 'selected' : ''; ?>>AB+</option>
                            <option value="AB-" <?php echo (($_POST['blood_group'] ?? '') == 'AB-') ? 'selected' : ''; ?>>AB-</option>
                        </select>
                    </div>
                    <div class="card-subtitle">
                        <h3>Sibling Information (If in this school)</h3>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="sibling_name">Sibling Name:</label>
                            <input type="text" id="sibling_name" name="sibling_name" 
                                   value="<?php echo htmlspecialchars($_POST['sibling_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="sibling_grade">Sibling Grade:</label>
                            <input type="text" id="sibling_grade" name="sibling_grade" 
                                   value="<?php echo htmlspecialchars($_POST['sibling_grade'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="parents_name">Guardians' Name (If different from parents):</label>
                        <input type="text" id="parents_name" name="parents_name" 
                               value="<?php echo htmlspecialchars($_POST['parents_name'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="contact_number">Contact Number:</label>
                        <input type="text" id="contact_number" name="contact_number" 
                               value="<?php echo htmlspecialchars($_POST['contact_number'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="grade">Grade:</label>
                        <select id="grade" name="grade" required onchange="updateClasses()">
                            <option value="">Select Grade</option>
                            <?php foreach ($assigned_grades as $grade): ?>
                                <option value="<?php echo $grade['id']; ?>"
                                    <?php echo (($selected_grade_id == $grade['id'])) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($grade['grade_number']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" id="stream-group" style="display: none;">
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
                    <div class="form-group" id="class-group" style="display: none;">
                        <label for="class">Class:</label>
                        <select id="class" name="class" required>
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>"
                                    <?php echo (($_POST['class'] ?? '') == $class['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class['class_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="username">Login Username:</label>
                        <input type="text" id="username" name="username" required 
                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="password">Login Password:</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password:</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                    <button type="submit" name="add_student" class="btn btn-primary">Add Student</button>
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
                selectedGradeNumber = gradeSelect.options[gradeSelect.selectedIndex].text;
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
