<?php
require_once 'db.php';

$conn = getDbConnection();

if ($conn) {
    echo "<h1>Connection Success!</h1>";
    echo "<p>Connected to Oracle Database successfully.</p>";
    
    // Test a simple query
    $sql = "SELECT 'System is working!' FROM DUAL";
    $stmt = oci_parse($conn, $sql);
    oci_execute($stmt);
    $row = oci_fetch_array($stmt, OCI_BOTH);
    echo "<h2>Query Result: " . $row[0] . "</h2>";
    
    oci_free_statement($stmt);
    oci_close($conn);
} else {
    echo "<h1>Connection Failed</h1>";
}
?>
