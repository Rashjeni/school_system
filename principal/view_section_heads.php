<?php
include '../config/db.php';
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'principal'){
    header("Location: ../login.php");
    exit;
}

// Get all section heads
$res = mysqli_query($conn, "SELECT sh.id, sh.full_name, ss.title AS section_title, sh.email, sh.phone, u.username, 
                                              g_min.grade_number AS min_grade, 
                                              g_max.grade_number AS max_grade, 
                                              s_stream.name AS stream_name 
                           FROM section_heads sh
                           JOIN users u ON sh.user_id = u.id
                           JOIN school_sections ss ON sh.school_section_id = ss.id
                           LEFT JOIN grades g_min ON ss.min_grade_id = g_min.id
                           LEFT JOIN grades g_max ON ss.max_grade_id = g_max.id
                           LEFT JOIN section_streams s_stream ON ss.stream_id = s_stream.id
                           ORDER BY ss.title ASC, sh.full_name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Section Heads - Hindu College Colombo</title>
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
                <h2>All Section Heads</h2>
            </div>
            <div class="card-body">
                <!-- Print Header (hidden on screen, shown in print) -->
                <div class="print-header" style="display: none;">
                    <h1>Hindu College Colombo - Section Heads Report</h1>
                    <p>Complete List of All Section Heads</p>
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
                                <th>Assigned Section</th>
                                <th>Grade Range</th>
                                <th>Stream</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Username</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($res) > 0): ?>
                                <?php while($row = mysqli_fetch_assoc($res)): 
                                    $grade_range = "N/A";
                                    if ($row['min_grade'] && $row['max_grade']) {
                                        $grade_range = "Grades " . htmlspecialchars($row['min_grade']) . "-" . htmlspecialchars($row['max_grade']);
                                    } else if ($row['min_grade']) {
                                        $grade_range = "Grade " . htmlspecialchars($row['min_grade']);
                                    } else if ($row['max_grade']) {
                                        $grade_range = "Grade " . htmlspecialchars($row['max_grade']);
                                    }
                                ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['id']); ?></td>
                                        <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['section_title']); ?></td>
                                        <td><?php echo $grade_range; ?></td>
                                        <td><?php echo htmlspecialchars($row['stream_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['email'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['phone'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['username']); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center">No section heads found.</td>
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
