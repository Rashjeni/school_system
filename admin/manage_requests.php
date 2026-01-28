<?php
include '../config/db.php';
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../login.php");
    exit;
}

$message = '';
$message_type = '';

// Handle approve/reject action
if(isset($_GET['action']) && isset($_GET['id'])) {
    $request_id = mysqli_real_escape_string($conn, $_GET['id']);
    $action = mysqli_real_escape_string($conn, $_GET['action']);

    if($action == 'approve' || $action == 'reject') {
        mysqli_begin_transaction($conn);
        $success = true;

        // Get request details
        $request_query = mysqli_query($conn, "SELECT teacher_id, grade_id FROM grade_requests WHERE id = '$request_id'");
        if(mysqli_num_rows($request_query) > 0) {
            $request_data = mysqli_fetch_assoc($request_query);
            $teacher_id = $request_data['teacher_id'];
            $grade_id = $request_data['grade_id'];

            if($action == 'approve') {
                // Update request status
                $update_sql = "UPDATE grade_requests SET status = 'approved', response_date = NOW() WHERE id = '$request_id'";
                if(mysqli_query($conn, $update_sql)) {
                    // Assign teacher to grade
                    $assign_sql = "INSERT INTO teacher_grade (teacher_id, grade_id) VALUES ('$teacher_id', '$grade_id')";
                    if(!mysqli_query($conn, $assign_sql)) {
                        $message = "Error assigning grade: " . mysqli_error($conn);
                        $message_type = 'danger';
                        $success = false;
                    } else {
                        $message = "Grade request approved and teacher assigned successfully!";
                        $message_type = 'success';
                    }
                } else {
                    $message = "Error updating request: " . mysqli_error($conn);
                    $message_type = 'danger';
                    $success = false;
                }
            } else { // reject
                $update_sql = "UPDATE grade_requests SET status = 'rejected', response_date = NOW() WHERE id = '$request_id'";
                if(mysqli_query($conn, $update_sql)) {
                    $message = "Grade request rejected.";
                    $message_type = 'success';
                } else {
                    $message = "Error updating request: " . mysqli_error($conn);
                    $message_type = 'danger';
                    $success = false;
                }
            }
        } else {
            $message = "Error: Request not found.";
            $message_type = 'danger';
            $success = false;
        }

        if($success) {
            mysqli_commit($conn);
        } else {
            mysqli_rollback($conn);
        }
    }
}

// Get all pending requests
$pending_requests_query = mysqli_query($conn, "SELECT gr.*, t.full_name AS teacher_name, t.subject, g.grade_number 
                                                FROM grade_requests gr
                                                JOIN teachers t ON gr.teacher_id = t.id
                                                JOIN grades g ON gr.grade_id = g.id
                                                WHERE gr.status = 'pending'
                                                ORDER BY gr.request_date ASC");

// Get all requests (for history)
$all_requests_query = mysqli_query($conn, "SELECT gr.*, t.full_name AS teacher_name, t.subject, g.grade_number 
                                          FROM grade_requests gr
                                          JOIN teachers t ON gr.teacher_id = t.id
                                          JOIN grades g ON gr.grade_id = g.id
                                          ORDER BY gr.request_date DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Grade Requests - Hindu College Colombo</title>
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
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h2>Pending Grade Requests</h2>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Teacher Name</th>
                                <th>Subject</th>
                                <th>Requested Grade</th>
                                <th>Request Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($pending_requests_query) > 0): ?>
                                <?php while($row = mysqli_fetch_assoc($pending_requests_query)): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['teacher_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['subject']); ?></td>
                                        <td>Grade <?php echo htmlspecialchars($row['grade_number']); ?></td>
                                        <td><?php echo date('Y-m-d H:i', strtotime($row['request_date'])); ?></td>
                                        <td>
                                            <a href="manage_requests.php?action=approve&id=<?php echo $row['id']; ?>" 
                                               class="btn btn-primary btn-sm"
                                               onclick="return confirm('Approve this grade request?');">Approve</a>
                                            <a href="manage_requests.php?action=reject&id=<?php echo $row['id']; ?>" 
                                               class="btn btn-danger btn-sm"
                                               onclick="return confirm('Reject this grade request?');">Reject</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center">No pending requests.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card mt-md">
            <div class="card-header">
                <h3>All Grade Requests History</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Teacher Name</th>
                                <th>Subject</th>
                                <th>Requested Grade</th>
                                <th>Status</th>
                                <th>Request Date</th>
                                <th>Response Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($all_requests_query) > 0): ?>
                                <?php while($row = mysqli_fetch_assoc($all_requests_query)): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['teacher_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['subject']); ?></td>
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
                                    <td colspan="6" class="text-center">No grade requests found.</td>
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
