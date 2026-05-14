<?php
session_start();

// Database credentialsc
$db_username = 'vedha';
$db_password = '1234';
$db_connection = 'localhost:1521/orclpdb'; // Replace XE with your service name/SID

// Initialize connection
$conn = oci_connect($db_username, $db_password, $db_connection);
if (!$conn) {
    $e = oci_error();
    die('Database connection failed: ' . $e['message']);
}

// Handle login form submission
if (isset($_POST['login'])) {
    $login_id = trim($_POST['username']);
    $password = trim($_POST['password']);
    $password_md5 = md5($password); // Using MD5 as stored in DB

    $sql = "SELECT NR, LOGIN_ID, NAME, PASSWORD, STATUS, LOCKFLAG 
            FROM NGES_HIS_USERS 
            WHERE LOGIN_ID = :login_id 
            AND PASSWORD = :password_md5";

    $stid = oci_parse($conn, $sql);
    oci_bind_by_name($stid, ':login_id', $login_id);
    oci_bind_by_name($stid, ':password_md5', $password_md5);

    if (!oci_execute($stid)) {
        $e = oci_error($stid);
        die('Query execution failed: ' . $e['message']);
    }

    $row = oci_fetch_assoc($stid);
    if ($row) {
        $status = $row['STATUS'] ?? 'active';
        $lockflag = $row['LOCKFLAG'] ?? 0;

        if (($status == 'active' || $status == '1' || $status == null) && ($lockflag == 0 || $lockflag == null)) {
            $_SESSION['user_id'] = $row['NR'];
            $_SESSION['login_id'] = $row['LOGIN_ID'];
            $_SESSION['username'] = $row['NAME'] ?? $row['LOGIN_ID'];
            $_SESSION['user_nr'] = $row['NR'];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = "Account is locked or inactive";
        }
    } else {
        $error = "Invalid login ID or password";
    }

    oci_free_statement($stid);
}

oci_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital Management Information System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            overflow-x: hidden;
        }

        /* Top Curved Background - "The Horizon" */
        .sky-header {
            width: 100%;
            height: 380px;
            background: linear-gradient(135deg, #0ea5e9 0%, #38bdf8 100%);
            border-bottom-left-radius: 50% 15%;
            border-bottom-right-radius: 50% 15%;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding-top: 60px;
            position: relative;
            z-index: 1;
            box-shadow: 0 10px 30px rgba(14, 165, 233, 0.2);
        }

        /* Animated Clouds/Circles in background */
        .sky-header::before, .sky-header::after {
            content: '';
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
        }
        
        .sky-header::before {
            width: 300px;
            height: 300px;
            top: -50px;
            left: -50px;
            animation: float 20s infinite ease-in-out;
        }

        .sky-header::after {
            width: 200px;
            height: 200px;
            bottom: 50px;
            right: 10%;
            animation: float 15s infinite ease-in-out reverse;
        }

        @keyframes float {
            0%, 100% { transform: translate(0, 0); }
            50% { transform: translate(20px, 20px); }
        }

        /* Branding Section */
        .brand-container {
            text-align: center;
            color: white;
            position: relative;
            z-index: 2;
            margin-bottom: 40px;
            animation: dropIn 0.8s ease;
        }

        .logo-wrapper {
            background: white;
            width: 140px;
            height: 140px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }

        .main-logo {
            width: 90px;
            height: 90px;
            object-fit: contain;
            /* Intense Bold Dark Blue Filter */
            filter: brightness(0) saturate(100%) invert(8%) sepia(100%) saturate(7000%) hue-rotate(235deg) brightness(80%) contrast(150%);
        }

        .app-title {
            font-size: 32px;
            font-weight: 900;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 8px;
            color: #e2e8f0;
        }

        .app-subtitle {
            font-size: 16px;
            opacity: 0.9;
            font-weight: 500;
        }

        /* Floating Login Card */
        .card-wrapper {
            position: relative;
            z-index: 10;
            margin-top: -80px; /* Pulls the card up into the blue area */
            width: 100%;
            display: flex;
            justify-content: center;
            padding: 0 20px;
            animation: slideUpCard 0.8s ease 0.2s backwards;
        }

        .login-card {
            background: white;
            width: 100%;
            max-width: 420px;
            border-radius: 24px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.1);
            padding: 48px 40px;
            text-align: center;
        }

        .login-header h2 {
            font-size: 24px;
            color: #1e293b;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .login-header p {
            color: #64748b;
            font-size: 14px;
            margin-bottom: 32px;
        }

        /* Form Elements */
        .input-group {
            margin-bottom: 24px;
            text-align: left;
        }

        .input-label {
            display: block;
            margin-bottom: 8px;
            color: #475569;
            font-size: 14px;
            font-weight: 600;
        }

        .input-field {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 15px;
            background: #f8fafc;
            transition: all 0.2s;
            color: #1e293b;
        }

        .input-field:focus {
            background: white;
            border-color: #38bdf8;
            outline: none;
            box-shadow: 0 0 0 4px rgba(56, 189, 248, 0.1);
        }

        .btn-primary {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            box-shadow: 0 10px 20px rgba(14, 165, 233, 0.2);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(14, 165, 233, 0.3);
        }

        .alert-error {
            background: #fef2f2;
            color: #ef4444;
            padding: 14px;
            border-radius: 10px;
            font-size: 14px;
            margin-bottom: 24px;
            border: 1px solid #fee2e2;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        @keyframes dropIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideUpCard {
            from { opacity: 0; transform: translateY(40px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 480px) {
            .sky-header { height: 320px; border-radius: 0 0 40px 40px; }
            .brand-container { margin-bottom: 20px; }
            .login-card { padding: 32px 24px; }
            .app-title { font-size: 24px; }
        }
    </style>
</head>
<body>

    <!-- Sky Blue Waves Header -->
    <div class="sky-header">
        <div class="brand-container">
            <img src="logo.png" alt="Logo" class="main-logo" style="margin-bottom: 20px;">
            <div class="app-title">Hospital Management Information System</div>
        </div>
    </div>

    <!-- Floating Login Card -->
    <div class="card-wrapper">
        <div class="login-card">
            <div class="login-header">
                <h2 style="margin-bottom: 24px;">User Login</h2>
            </div>

            <?php if(isset($error)): ?>
                <div class="alert-error">
                    <strong>Error:</strong> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="">
                <div class="input-group">
                    <label class="input-label" for="username">Login ID</label>
                    <input class="input-field" type="text" id="username" name="username" placeholder="Enter your ID" required autofocus>
                </div>

                <div class="input-group">
                    <label class="input-label" for="password">Password</label>
                    <input class="input-field" type="password" id="password" name="password" placeholder="Enter password" required>
                </div>

                <button type="submit" name="login" class="btn-primary">Sign In</button>
            </form>
        </div>
    </div>
    
    <script>
        document.getElementById('username').focus();
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
    </script>
</body>
</html>