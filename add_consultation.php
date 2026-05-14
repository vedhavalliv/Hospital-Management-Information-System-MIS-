<?php
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$conn = getDbConnection();
$error = '';
$success = '';

if (isset($_POST['submit'])) {
    $patient_id = trim($_POST['patient_id']);
    $doctor_name = trim($_POST['doctor_name']);
    $department = trim($_POST['department']);
    $status = trim($_POST['status']);
    $consultation_date = trim($_POST['consultation_date']);

    if (empty($consultation_date)) {
        $consultation_date = date('Y-m-d');
    }

    if (empty($patient_id) || empty($doctor_name) || empty($department)) {
        $error = "All fields are required.";
    } else {
        $sql = "INSERT INTO NGES_HIS_CONSULTATION 
                (PATIENT_ID, CONSULTATION_DATE, DOCTOR_NAME, DEPARTMENT_NAME, STATUS) 
                VALUES (:pid, TO_DATE(:cdate, 'YYYY-MM-DD'), :doc, :dept, :stat)";
        
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ':pid', $patient_id);
        oci_bind_by_name($stid, ':cdate', $consultation_date);
        oci_bind_by_name($stid, ':doc', $doctor_name);
        oci_bind_by_name($stid, ':dept', $department);
        oci_bind_by_name($stid, ':stat', $status);

        if (oci_execute($stid)) {
            $success = "Consultation record added successfully!";
        } else {
            $e = oci_error($stid);
            $error = "Database Error: " . $e['message'];
        }
        oci_free_statement($stid);
    }
}
oci_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Consultation | NLC Hospital</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .login-body {
            /* Reuse login styles for centering if needed, though here we might want a standard page */
        }
        
        .main-container {
            padding: 40px;
            max-width: 600px;
            margin: 0 auto;
        }

        .card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 24px;
            text-align: center;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #475569;
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
            background: #f8fafc;
        }

        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: var(--primary);
            background: white;
        }

        .btn-submit {
            width: 100%;
            padding: 14px;
            background: var(--primary);
            color: white;
            font-weight: 600;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
            transition: background 0.2s;
        }

        .btn-submit:hover {
            background: var(--primary-hover);
        }

        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }
        .alert-error { background: #fee2e2; color: #991b1b; }
        .alert-success { background: #dcfce7; color: #166534; }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #64748b;
            text-decoration: none;
            font-size: 0.9rem;
        }
        .back-link:hover { color: var(--primary); }
    </style>
</head>
<body>
    <div class="main-container">
        <div class="card">
            <h1 class="title">Add New Consultation</h1>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($success); ?>
                    <br><a href="dashboard.php" style="color: inherit; font-weight: bold; margin-top:5px; display:inline-block;">Return to Dashboard</a>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Patient ID</label>
                    <input type="text" name="patient_id" placeholder="e.g. 20965" required>
                </div>
                
                <div class="form-group">
                    <label>Consultation Date</label>
                    <input type="date" name="consultation_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="form-group">
                    <label>Doctor Name</label>
                    <input type="text" name="doctor_name" placeholder="Dr. Name" required>
                </div>

                <div class="form-group">
                    <label>Department</label>
                    <input type="text" name="department" placeholder="e.g. Cardiology" required>
                </div>

                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="Active">Active</option>
                        <option value="Fully Given">Fully Given</option>
                        <option value="Completed">Completed</option>
                        <option value="Cancelled">Cancelled</option>
                        <option value="Pending">Pending</option>
                    </select>
                </div>

                <button type="submit" name="submit" class="btn-submit">Add Consultation</button>
            </form>

            <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
        </div>
    </div>
</body>
</html>
