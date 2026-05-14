<?php
// Set Oracle Instant Client path to resolve OCIEnvNlsCreate() failed error
$oracle_path = "C:\\instantclient_23_7\\instantclient_23_7";
if (strpos(getenv('PATH'), $oracle_path) === false) {
    putenv("PATH=" . $oracle_path . ";" . getenv('PATH'));
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function getDbConnection() {
    $username = 'vedha';
    $password = '1234';
    // die("Connecting as: $username");

    $conn = oci_connect(
        $username,
        $password,
        'localhost:1521/orclpdb',
        'AL32UTF8'
    );

    if (!$conn) {
        $e = oci_error();
        die('Oracle Error: ' . $e['message']);
    }

    return $conn;
}