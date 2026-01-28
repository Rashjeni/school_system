<?php
include '../config/db.php';
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../login.php");
    exit;
}

$message = '';
$message_type = '';

if(!isset($_GET['id'])){
    header("Location: view_teachers.php");
    exit;
}

$teacher_id = mysqli_real_escape_string($conn, $_GET['id']);

// Check teacher exists
$teacher_check = mysqli_query($conn, "SELECT full_name FROM teachers WHERE id='$teacher_id'");
if(mysqli_num_rows($teacher_check) == 0){
    header("Location: view_teachers.php");
    exit;
}
$teacher = mysqli_fetch_assoc($teacher_check);
$teacher_name = $teacher['full_name'];

// Fetch all grades
$grades_res = mysqli_query($conn, "SELECT id, grade_number FROM grades ORDER BY grade_number ASC");
$all_grades = mysqli_fetch_all($grades_res, MYSQLI_ASSOC);

// Fetch all streams
$streams_res = mysqli_query($conn, "SELECT id, name FROM section_streams ORDER BY name ASC");
$all_streams = mysqli_fetch_all($streams_res, MYSQLI_ASSOC);

// Fetch current class assignments for the teacher
$assigned_classes_res = mysqli_query($conn, "SELECT class_id FROM teacher_class WHERE teacher_id='$teacher_id'");
$assigned_classes_ids = [];
while($row = mysqli_fetch_assoc($assigned_classes_res)){
    $assigned_classes_ids[] = $row['class_id'];
}

// Variables to retain selections after form submission attempt
$selected_grade_filter = $_POST['grade_filter'] ?? '';
$selected_stream_filter = $_POST['stream_filter'] ?? '';

if(isset($_POST['assign'])){
    $selected_classes_for_assignment = $_POST['classes'] ?? [];

        // Delete old assignments
    mysqli_query($conn, "DELETE FROM teacher_class WHERE teacher_id='$teacher_id'");
    
        // Insert new assignments
    if(!empty($selected_classes_for_assignment)){
        $insert_values = [];
        foreach($selected_classes_for_assignment as $class_id){
            $class_id = mysqli_real_escape_string($conn, $class_id);
            $insert_values[] = "('$teacher_id', '$class_id')";
        }
        $insert_sql = "INSERT INTO teacher_class (teacher_id, class_id) VALUES " . implode(", ", $insert_values);
        if(mysqli_query($conn, $insert_sql)){
            $message = "Classes assigned to " . htmlspecialchars($teacher_name) . " successfully!";
            $message_type = 'success';
        } else {
            $message = "Error assigning classes: " . mysqli_error($conn);
            $message_type = 'danger';
        }
    } else {
        $message = "No classes selected. All previous assignments for " . htmlspecialchars($teacher_name) . " have been cleared.";
        $message_type = 'info';
    }
}

// Fetch classes based on grade and stream filters for display
$classes_for_display = [];
$classes_query_sql = "SELECT c.id, c.class_name, g.grade_number, ss.name AS stream_name 
                      FROM classes c
                      JOIN grades g ON c.grade_id = g.id
                      LEFT JOIN section_streams ss ON c.stream_id = ss.id
                      WHERE 1=1";

if (!empty($selected_grade_filter)) {
    $classes_query_sql .= " AND c.grade_id = '$selected_grade_filter'";
}

if (!empty($selected_stream_filter)) {
    $classes_query_sql .= " AND c.stream_id = '$selected_stream_filter'";
} else if (!empty($selected_grade_filter)) {
    // If a grade is selected but no stream, only show non-streamed classes for that grade
    // Unless it's grade 12 or 13, in which case streams are mandatory for class creation.
    $grade_num_check_query = mysqli_query($conn, "SELECT grade_number FROM grades WHERE id = '$selected_grade_filter'");
    $grade_num_check = mysqli_fetch_assoc($grade_num_check_query)['grade_number'];
    if ($grade_num_check != 12 && $grade_num_check != 13) {
        $classes_query_sql .= " AND c.stream_id IS NULL";
    } else if (empty($selected_stream_filter) && ($grade_num_check == 12 || $grade_num_check == 13)) {
        // If grade is 12 or 13 and no stream is selected, don't show any classes until a stream is chosen
        $classes_for_display = [];
        $classes_query_sql = ""; // Clear query to prevent fetching irrelevant data
    }
}

if (!empty($classes_query_sql)) {
    $classes_query_sql .= " ORDER BY g.grade_number ASC, c.class_name ASC";
    $classes_for_display_res = mysqli_query($conn, $classes_query_sql);
    if ($classes_for_display_res) {
        $classes_for_display = mysqli_fetch_all($classes_for_display_res, MYSQLI_ASSOC);
}
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Classes to Teacher - Hindu College Colombo</title>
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
                <h2>Assign Classes to Teacher: <?php echo htmlspecialchars($teacher_name); ?></h2>
            </div>
            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>
                <form method="post" onchange="this.submit()">
                    <div class="form-group">
                        <label for="grade_filter">Filter by Grade:</label>
                        <select id="grade_filter" name="grade_filter">
                            <option value="">All Grades</option>
                            <?php foreach ($all_grades as $grade): ?>
                                <option value="<?php echo $grade['id']; ?>"
                                    <?php echo (($selected_grade_filter == $grade['id'])) ? 'selected' : ''; ?>>
                                    Grade <?php echo htmlspecialchars($grade['grade_number']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" id="stream-filter-group" style="display: <?php echo (!empty($selected_grade_filter) && (mysqli_fetch_assoc(mysqli_query($conn, "SELECT grade_number FROM grades WHERE id = '$selected_grade_filter'"))['grade_number'] == 12 || mysqli_fetch_assoc(mysqli_query($conn, "SELECT grade_number FROM grades WHERE id = '$selected_grade_filter'"))['grade_number'] == 13)) ? 'block' : 'none'; ?>;">
                        <label for="stream_filter">Filter by Stream:</label>
                        <select id="stream_filter" name="stream_filter">
                            <option value="">All Streams</option>
                            <?php foreach ($all_streams as $stream): ?>
                                <option value="<?php echo $stream['id']; ?>"
                                    <?php echo (($selected_stream_filter == $stream['id'])) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($stream['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>

    <form method="post">
                    <div class="form-group">
                        <label>Select Classes to Assign:</label>
                        <?php if (!empty($classes_for_display)): ?>
                            <div class="scrollable-checkbox-list">
                                <?php foreach($classes_for_display as $class_item): 
                                    $class_display_name = "Grade " . htmlspecialchars($class_item['grade_number']) . " - " . htmlspecialchars($class_item['class_name']);
                                    if ($class_item['stream_name']) {
                                        $class_display_name .= " (" . htmlspecialchars($class_item['stream_name']) . ")";
                                    }
                                ?>
                                    <div class="form-check">
                                        <input type="checkbox" id="class_<?php echo $class_item['id']; ?>" name="classes[]" 
                                               value="<?php echo $class_item['id']; ?>"
                                               <?php echo in_array($class_item['id'], $assigned_classes_ids) ? 'checked' : ''; ?>>
                                        <label for="class_<?php echo $class_item['id']; ?>">
                                            <?php echo $class_display_name; ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="alert alert-info">Please select a Grade (and Stream for Grades 12-13) to see available classes.</p>
                        <?php endif; ?>
                    </div>
                    <button type="submit" name="assign" class="btn btn-primary mt-md">Update Class Assignments</button>
    </form>
</div>
        </div>
    </div>

    <footer class="footer">
        <p>&copy; <?php echo date("Y"); ?> Hindu College Colombo. All rights reserved.</p>
    </footer>
    <script>
        function updateStreamFilterVisibility() {
            const gradeFilterSelect = document.getElementById('grade_filter');
            const streamFilterGroup = document.getElementById('stream-filter-group');
            const selectedGradeId = gradeFilterSelect.value;
            let selectedGradeNumber = null;

            if (selectedGradeId) {
                // Find the grade number from the selected option text
                const selectedOption = gradeFilterSelect.options[gradeFilterSelect.selectedIndex];
                selectedGradeNumber = selectedOption.text.replace('Grade ', '');
            }
            
            if (selectedGradeNumber === '12' || selectedGradeNumber === '13') {
                streamFilterGroup.style.display = 'block';
            } else {
                streamFilterGroup.style.display = 'none';
                document.getElementById('stream_filter').value = ''; // Reset stream filter
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            updateStreamFilterVisibility();
            document.getElementById('grade_filter').addEventListener('change', function(){
                // Submit the filter form to reload classes based on new grade/stream
                this.form.submit();
            });
            document.getElementById('stream_filter').addEventListener('change', function(){
                // Submit the filter form to reload classes based on new grade/stream
                this.form.submit();
            });
        });
    </script>
</body>
</html>
