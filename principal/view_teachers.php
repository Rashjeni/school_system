<?php
include '../config/db.php';
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'principal'){
    header("Location: ../login.php");
    exit;
}

// Get all teachers with their assigned classes
$res = mysqli_query($conn, "SELECT t.*, 
                           GROUP_CONCAT(CONCAT(g.grade_number, '-', c.class_name) ORDER BY g.grade_number ASC, c.class_name ASC SEPARATOR ', ') AS assigned_classes
                           FROM teachers t
                           LEFT JOIN teacher_class tc ON t.id = tc.teacher_id
                           LEFT JOIN classes c ON tc.class_id = c.id
                           LEFT JOIN grades g ON c.grade_id = g.id
                           GROUP BY t.id
                           ORDER BY t.full_name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Teachers - Hindu College Colombo</title>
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
                <h2>All Teachers</h2>
            </div>
            <div class="card-body">
                <!-- Print Header (hidden on screen, shown in print) -->
                <div class="print-header" style="display: none;">
                    <h1>Hindu College Colombo - All Teachers Report</h1>
                    <p>Complete List of All Teachers</p>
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
                                <th>Name</th>
                                <th>Subject</th>
                                <th>Grade</th>
                                <th>Mobile</th>
                                <th>Medium</th>
                                <th>DOB</th>
                                <th>Assigned Classes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($res) > 0): ?>
                                <?php while($row = mysqli_fetch_assoc($res)): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['id']); ?></td>
                                        <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['subject']); ?></td>
                                        <td><?php echo htmlspecialchars($row['teacher_grade'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['mobile_number'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['medium'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['date_of_birth'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['assigned_classes'] ?? 'None'); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center">No teachers found.</td>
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
