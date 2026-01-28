<?php
include '../config/db.php';

header('Content-Type: application/json');

$grade_id = isset($_GET['grade_id']) ? mysqli_real_escape_string($conn, $_GET['grade_id']) : '';
$stream_id = isset($_GET['stream_id']) ? mysqli_real_escape_string($conn, $_GET['stream_id']) : '';

$classes = [];

if (!empty($grade_id)) {
    $query = "SELECT id, class_name FROM classes WHERE grade_id = '$grade_id'";
    
    if (!empty($stream_id)) {
        $query .= " AND stream_id = '$stream_id'";
    } else {
        // For non-streamed grades (1-11), only show classes without stream
        $grade_num_query = mysqli_query($conn, "SELECT grade_number FROM grades WHERE id = '$grade_id'");
        if ($grade_num_query && mysqli_num_rows($grade_num_query) > 0) {
            $grade_num = mysqli_fetch_assoc($grade_num_query)['grade_number'];
            if ($grade_num != 12 && $grade_num != 13) {
                $query .= " AND stream_id IS NULL";
            }
        }
    }
    
    $query .= " ORDER BY class_name ASC";
    $result = mysqli_query($conn, $query);
    
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $classes[] = [
                'id' => $row['id'],
                'class_name' => $row['class_name']
            ];
        }
    }
}

echo json_encode($classes);
?>
