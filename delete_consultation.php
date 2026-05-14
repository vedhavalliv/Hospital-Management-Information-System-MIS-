<?php
require_once 'db.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (isset($_GET['id'])) {
    $conn = getDbConnection();
    $id = $_GET['id'];
    
    // In a real app, validations and maybe an "is_numeric" check would go here
    
    $sql = "DELETE FROM NGES_HIS_CONSULTATION WHERE CONSULTATION_ID = :id";
    $stid = oci_parse($conn, $sql);
    oci_bind_by_name($stid, ':id', $id);
    
    if (oci_execute($stid)) {
        header("Location: dashboard.php?msg=deleted");
    } else {
        $e = oci_error($stid);
        die("Error deleting record: " . $e['message']);
    }
    
    oci_free_statement($stid);
    oci_close($conn);
} else {
    header("Location: dashboard.php");
}
?>
