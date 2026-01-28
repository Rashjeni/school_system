<?php
include '../config/db.php';
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'teacher'){
    header("Location: ../login.php");
    exit;
}

$teacher_id = $_SESSION['user_id']; // Assuming user_id for teacher is their teacher ID

// Fetch teacher details
$teacher_query = mysqli_query($conn, "SELECT * FROM teachers WHERE id = '$teacher_id'");
if(mysqli_num_rows($teacher_query) == 0) {
    header("Location: dashboard.php"); 
    exit;
}
$teacher_data = mysqli_fetch_assoc($teacher_query);

// Fetch assigned grades
$assigned_grades_query = mysqli_query($conn, "SELECT g.grade_number 
                                            FROM teacher_grade tg
                                            JOIN grades g ON tg.grade_id = g.id
                                            WHERE tg.teacher_id = '$teacher_id'
                                            ORDER BY g.grade_number ASC");
$assigned_grades = [];
while($row = mysqli_fetch_assoc($assigned_grades_query)) {
    $assigned_grades[] = $row['grade_number'];
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Hindu College Colombo</title>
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
                <h2>Teacher Profile</h2>
            </div>
            <div class="card-body">
                <p><strong>Teacher ID:</strong> <?php echo htmlspecialchars($teacher_data['teacher_id_code'] ?? 'N/A'); ?></p>
                <p><strong>Full Name:</strong> <?php echo htmlspecialchars($teacher_data['full_name']); ?></p>
                <p><strong>Name with Initials:</strong> <?php echo htmlspecialchars($teacher_data['name_with_initials'] ?? 'N/A'); ?></p>
                <p><strong>Position:</strong> <?php echo htmlspecialchars($teacher_data['position'] ?? 'Teacher'); ?></p>
                <p><strong>NIC Number:</strong> <?php echo htmlspecialchars($teacher_data['nic_number'] ?? 'N/A'); ?></p>
                <p><strong>Date of Birth:</strong> <?php echo htmlspecialchars($teacher_data['date_of_birth'] ?? 'N/A'); ?></p>
                <div class="form-row">
                    <p><strong>Phone Number:</strong> <?php echo htmlspecialchars($teacher_data['mobile_number'] ?? 'N/A'); ?></p>
                    <p><strong>WhatsApp Number:</strong> <?php echo htmlspecialchars($teacher_data['whatsapp_number'] ?? 'N/A'); ?></p>
                </div>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($teacher_data['email'] ?? 'N/A'); ?></p>
                <p><strong>Address:</strong> <?php echo nl2br(htmlspecialchars($teacher_data['permanent_address'] ?? 'N/A')); ?></p>
                <p><strong>Date of First Appointment:</strong> <?php echo htmlspecialchars($teacher_data['date_of_first_appointment'] ?? 'N/A'); ?></p>
                <p><strong>Appointed Subject:</strong> <?php echo htmlspecialchars($teacher_data['appointed_subject'] ?? 'N/A'); ?></p>
                <p><strong>Teaching Subjects:</strong> <?php echo htmlspecialchars($teacher_data['teaching_subjects'] ?? 'N/A'); ?></p>
                <p><strong>Present Grade:</strong> <?php echo htmlspecialchars($teacher_data['present_grade'] ?? 'N/A'); ?></p>
                <p><strong>Medium of Instruction:</strong> <?php echo htmlspecialchars($teacher_data['medium'] ?? 'N/A'); ?></p>
                <p><strong>Education Qualification:</strong> <?php echo nl2br(htmlspecialchars($teacher_data['education_qualification'] ?? 'N/A')); ?></p>
                <p><strong>Professional Qualifications:</strong> <?php echo nl2br(htmlspecialchars($teacher_data['professional_qualifications'] ?? 'N/A')); ?></p>
                <p><strong>Assigned Grades:</strong> 
                    <?php 
                        if (!empty($assigned_grades)) {
                            echo htmlspecialchars(implode(', ', $assigned_grades));
                        } else {
                            echo "No grades assigned.";
                        }
                    ?>
                </p>
            </div>
        </div>
    </div>

    <footer class="footer">
        <p>&copy; <?php echo date("Y"); ?> Hindu College Colombo. All rights reserved.</p>
    </footer>
    <script src="../assets/js/script.js"></script>
</body>
</html>
