<?php
include '../config/db.php';
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'principal'){
    header("Location: ../login.php");
    exit;
}

// Get all students with their grade numbers and class names
$res = mysqli_query($conn, "SELECT s.*, g.grade_number, c.class_name 
                           FROM students s
                           JOIN grades g ON s.current_grade = g.id
                           LEFT JOIN classes c ON s.class_id = c.id
                           ORDER BY g.grade_number ASC, c.class_name ASC, s.full_name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Students - Hindu College Colombo</title>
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
            <li><a href="view_students.php">View Students</a></li>
            <li><a href="view_teachers.php">View Teachers</a></li>
            <li><a href="view_section_heads.php">View Section Heads</a></li>
            <li><a href="manage_requests.php">Manage Requests</a></li>
            <li><a href="../logout.php" class="btn btn-danger">Logout</a></li>
        </ul>
    </nav>

    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>All Students</h2>
            </div>
            <div class="card-body">
                <!-- Print Header (hidden on screen, shown in print) -->
                <div class="print-header" style="display: none;">
                    <h1>Hindu College Colombo - All Students Report</h1>
                    <p>Complete List of All Students</p>
                </div>
                <div class="print-date" style="display: none;">
                    Generated on: <?php echo date('F d, Y h:i A'); ?>
                </div>

                <button onclick="window.print()" class="print-btn">Print Report</button>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Admission No.</th>
                                <th>Name</th>
                                <th>Father's Name</th>
                                <th>Mother's Name</th>
                                <th>Blood Group</th>
                                <th>Contact No.</th>
                                <th>Grade</th>
                                <th>Class</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($res) > 0): ?>
                                <?php while($row = mysqli_fetch_assoc($res)): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['id']); ?></td>
                                        <td><?php echo htmlspecialchars($row['admin_number']); ?></td>
                                        <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['father_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['mother_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['blood_group'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['contact_number']); ?></td>
                                        <td><?php echo htmlspecialchars($row['grade_number']); ?></td>
                                        <td><?php echo htmlspecialchars($row['class_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars(ucfirst($row['status'])); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="10" class="text-center">No students found.</td>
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
