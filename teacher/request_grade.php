<?php
include '../config/db.php';
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'teacher'){
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Get actual teacher ID
$teacher_query = mysqli_query($conn, "SELECT id FROM teachers WHERE user_id = '$user_id'");
$teacher_data = mysqli_fetch_assoc($teacher_query);
$teacher_id = $teacher_data['id'];

$message = '';
$message_type = '';

// Get grades already assigned to the teacher
$assigned_grades_query = mysqli_query($conn, "SELECT grade_id 
                                             FROM teacher_grade 
                                             WHERE teacher_id = '$teacher_id'");
$assigned_grade_ids = [];
while($row = mysqli_fetch_assoc($assigned_grades_query)) {
    $assigned_grade_ids[] = $row['grade_id'];
}

// Get pending requests for this teacher
$pending_requests_query = mysqli_query($conn, "SELECT grade_id 
                                             FROM grade_requests 
                                             WHERE teacher_id = '$teacher_id' AND status = 'pending'");
$pending_grade_ids = [];
while($row = mysqli_fetch_assoc($pending_requests_query)) {
    $pending_grade_ids[] = $row['grade_id'];
}

// Handle form submission
if(isset($_POST['request_grade'])) {
    $grade_id = mysqli_real_escape_string($conn, $_POST['grade_id']);

    // Check if already assigned
    if(in_array($grade_id, $assigned_grade_ids)) {
        $message = "Error: You are already assigned to this grade.";
        $message_type = 'danger';
    } 
    // Check if already requested (pending)
    else if(in_array($grade_id, $pending_grade_ids)) {
        $message = "Error: You already have a pending request for this grade.";
        $message_type = 'danger';
    } 
    // Check if previously rejected (can request again)
    else {
        // Check if there's a rejected request
        $check_rejected = mysqli_query($conn, "SELECT id FROM grade_requests 
                                               WHERE teacher_id = '$teacher_id' 
                                               AND grade_id = '$grade_id' 
                                               AND status = 'rejected'");
        
        if(mysqli_num_rows($check_rejected) > 0) {
            // Update rejected request to pending
            $update_sql = "UPDATE grade_requests 
                          SET status = 'pending', request_date = NOW(), response_date = NULL 
                          WHERE teacher_id = '$teacher_id' AND grade_id = '$grade_id'";
            if(mysqli_query($conn, $update_sql)) {
                $message = "Grade request resubmitted successfully!";
                $message_type = 'success';
            } else {
                $message = "Error: " . mysqli_error($conn);
                $message_type = 'danger';
            }
        } else {
            // Create new request
            $insert_sql = "INSERT INTO grade_requests (teacher_id, grade_id, status) 
                          VALUES ('$teacher_id', '$grade_id', 'pending')";
            if(mysqli_query($conn, $insert_sql)) {
                $message = "Grade request submitted successfully!";
                $message_type = 'success';
            } else {
                $message = "Error: " . mysqli_error($conn);
                $message_type = 'danger';
            }
        }
    }
}

// Get all grades that are not assigned and not pending
$excluded_ids = array_merge($assigned_grade_ids, $pending_grade_ids);
$where_clause = "";
if (!empty($excluded_ids)) {
    $where_clause = "WHERE g.id NOT IN (" . implode(',', $excluded_ids) . ")";
}

$available_grades_query = mysqli_query($conn, "SELECT g.id, g.grade_number 
                                               FROM grades g
                                               $where_clause
                                               ORDER BY g.grade_number ASC");

// Get request history
$request_history_query = mysqli_query($conn, "SELECT gr.*, g.grade_number 
                                             FROM grade_requests gr
                                             JOIN grades g ON gr.grade_id = g.id
                                             WHERE gr.teacher_id = '$teacher_id'
                                             ORDER BY gr.request_date DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Grade Assignment - Hindu College Colombo</title>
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
                <h2>Request Grade Assignment</h2>
            </div>
            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <form method="post">
                    <div class="form-group">
                        <label for="grade_id">Select Grade to Request:</label>
                        <select id="grade_id" name="grade_id" required>
                            <option value="">-- Select a Grade --</option>
                            <?php if (mysqli_num_rows($available_grades_query) > 0): ?>
                                <?php while($row = mysqli_fetch_assoc($available_grades_query)): ?>
                                    <option value="<?php echo $row['id']; ?>">
                                        Grade <?php echo htmlspecialchars($row['grade_number']); ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <option value="">No available grades to request</option>
                            <?php endif; ?>
                        </select>
                        <small style="display: block; margin-top: 5px; color: var(--neutral-medium);">
                            You can only request grades that you are not currently assigned to and don't have pending requests for.
                        </small>
                    </div>
                    <button type="submit" name="request_grade" class="btn btn-primary">Submit Request</button>
                </form>
            </div>
        </div>

        <div class="card mt-md">
            <div class="card-header">
                <h3>Request History</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Grade</th>
                                <th>Status</th>
                                <th>Request Date</th>
                                <th>Response Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($request_history_query) > 0): ?>
                                <?php while($row = mysqli_fetch_assoc($request_history_query)): ?>
                                    <tr>
                                        <td>Grade <?php echo htmlspecialchars($row['grade_number']); ?></td>
                                        <td>
                                            <?php 
                                                $status = $row['status'];
                                                $status_class = '';
                                                if($status == 'approved') $status_class = 'alert-success';
                                                else if($status == 'rejected') $status_class = 'alert-danger';
                                                else $status_class = 'alert-info';
                                            ?>
                                            <span class="alert <?php echo $status_class; ?>" style="padding: 5px 10px; display: inline-block; border-radius: 4px;">
                                                <?php echo ucfirst($status); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('Y-m-d H:i', strtotime($row['request_date'])); ?></td>
                                        <td><?php echo $row['response_date'] ? date('Y-m-d H:i', strtotime($row['response_date'])) : 'N/A'; ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center">No grade requests yet.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <footer class="footer">
        <p>&copy; <?php echo date("Y"); ?> Hindu College Colombo. All rights reserved.</p>
    </footer>
    <script src="../assets/js/script.js"></script>
</body>
</html>
