<?php
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$conn = getDbConnection();

// Set default dates for the report
$fromDate = isset($_POST['from_date']) ? $_POST['from_date'] : '2021-01-01';
$toDate = isset($_POST['to_date']) ? $_POST['to_date'] : '2025-12-29';

// Specific Column Mapping
$columnMap = [
    'PID' => 'Prescription ID',
    'PRESCRIPTION_DATE' => 'Prescription Date',
    'VISIT_NR' => 'Visit Number',
    'DOCTOR_ID' => 'Doctor ID',
    'EXPIRY_DATE' => 'Expiry Date',
    'STATUS_BADGE' => 'Status'
];

$columns = array_keys($columnMap);

// Fetch Data (No Aggregation - Row per Medicine/Item)
$sql = "SELECT 
    PID, 
    VISIT_NR,
    CREATE_ID as DOCTOR_ID,
    TO_CHAR(CREATE_TIME, 'DD-MON-YYYY HH24:MI') as PRESCRIPTION_DATE,
    PRESCRIPTION_EXPIRY_DATE as EXPIRY_DATE,
    STATUS
FROM NGES_HIS_CONSULTATION_DOCTORDESK
WHERE CREATE_TIME >= TO_DATE(:from_date, 'YYYY-MM-DD') 
  AND CREATE_TIME <= TO_DATE(:to_date, 'YYYY-MM-DD') + 1
ORDER BY CREATE_TIME DESC";

$stid = oci_parse($conn, $sql);
oci_bind_by_name($stid, ':from_date', $fromDate);
oci_bind_by_name($stid, ':to_date', $toDate);

$execute_success = @oci_execute($stid);

// Initialize counts for dashboard cards
$cardTotalMedicines = 0;
$cardIssued = 0;
$cardRequested = 0;
$cardCancelled = 0;
$cardNotApproved = 0;

$dataRows = [];
if ($execute_success) {
    while ($row = oci_fetch_assoc($stid)) {
        $status = strtolower($row['STATUS'] ?? '');
        
        // Update Summary Cards
        $cardTotalMedicines++;
        
        if (in_array($status, ['issue', 'issued'])) {
            $cardIssued++;
        } elseif (in_array($status, ['request', 'requested'])) {
            $cardRequested++;
        } elseif (in_array($status, ['cancel', 'cancelled'])) {
            $cardCancelled++;
        } elseif (in_array($status, ['1', 'approved', 'not approved'])) {
            $cardNotApproved++;
        }
        
        $dataRows[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medicine Prescription Report | NLC Hospital</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            /* Premium Dark Blue Theme */
            --primary: #1e3a8a; 
            --primary-dark: #1e3a8a;
            --secondary: #64748b;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --bg-body: #f8fafc;
            --surface: #ffffff;
            --sidebar-width: 280px;
            --gradient-primary: linear-gradient(180deg, #1e3a8a 0%, #3b82f6 100%);
        }

        * { box-sizing: border-box; }

        body {
            background-color: var(--bg-body);
            font-family: 'Inter', sans-serif;
            margin: 0;
            color: #1e293b;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            -webkit-font-smoothing: antialiased;
        }

        /* Main Content App Shell */
        .app-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            position: relative;
            width: 100%;
        }

        /* Top Bar */
        .top-bar {
            height: 120px;
            background: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 40px;
            flex-shrink: 0;
            margin: 10px;
            border-radius: 12px;
            border-bottom: 2px solid #e2e8f0;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }

        .page-title {
            font-size: 1.8rem;
            font-weight: 800;
            color: var(--primary);
            letter-spacing: -0.5px;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 1rem;
            font-weight: 500;
            color: #1e293b;
        }

        .user-avatar {
            font-size: 1.2rem;
            color: var(--primary);
        }

        .btn-logout {
            background: #ef4444;
            color: #ffffff;
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.9rem;
            transition: all 0.2s;
            margin-left: 15px;
        }
        .btn-logout:hover {
            background: #dc2626;
        }

        /* Scrollable Page Content */
        .main-container {
            flex: 1;
            overflow-y: auto;
            padding: 32px;
            max-width: 1600px;
            width: 100%;
            margin: 0 auto;
        }

        /* Dashboard Cards */
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 24px;
            margin-bottom: 32px;
        }
        
        .card {
            background: var(--surface);
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            transition: transform 0.2s;
            position: relative;
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-height: 140px;
        }
        
        .card:hover { 
            transform: translateY(-5px); 
        }
        
        .card h3 { 
            margin: 0 0 15px 0; 
            color: #64748b; 
            font-size: 0.85rem; 
            font-weight: 700; 
            text-transform: uppercase; 
            letter-spacing: 0.5px; 
        }
        
        .card p { 
            margin: 0; 
            font-size: 2.5rem; 
            font-weight: 800; 
            color: #1e293b; 
        }
        
        /* Left border accents */
        .card::before {
            content: '';
            position: absolute;
            left: 0;
            top: 15%;
            height: 70%;
            width: 5px;
            border-radius: 0 4px 4px 0;
        }
        .card-total::before { background: #000000; }
        .card-total h3, .card-total p { color: #000000; }
        
        .card-issued::before { background: var(--success); }
        .card-issued h3, .card-issued p { color: var(--success); }
        
        .card-requested::before { background: var(--warning); }
        .card-requested h3, .card-requested p { color: var(--warning); }
        
        .card-cancelled::before { background: var(--danger); }
        .card-cancelled h3, .card-cancelled p { color: var(--danger); }
        
        .card-approved::before { background: #94a3b8; }
        .card-approved h3, .card-approved p { color: #64748b; }

        /* Report Section */
        .report-section {
            background: var(--surface);
            padding: 28px;
            margin-bottom: 32px;
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
        }

        .section-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 20px;
        }

        .filter-form {
            display: flex;
            gap: 20px;
            align-items: flex-end;
            flex-wrap: wrap;
        }

        .form-group label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #475569;
            margin-bottom: 6px;
            display: block;
        }

        .form-group input {
            padding: 10px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 0.95rem;
            outline: none;
            transition: all 0.2s;
            color: #334155;
            background: #f8fafc;
        }
        .form-group input:focus { 
            border-color: var(--primary); 
            background: white;
            box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.1);
        }

        .btn-generate {
            background: #38bdf8;
            color: white;
            border: none;
            padding: 11px 24px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.2s;
            box-shadow: 0 4px 12px rgba(56, 189, 248, 0.25);
        }
        .btn-generate:hover { 
            transform: translateY(-1px);
            background: #0ea5e9;
            box-shadow: 0 6px 16px rgba(56, 189, 248, 0.35);
        }

        .btn-pdf {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 24px;
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            border: 2px solid #22c55e;
            background: white;
            color: #16a34a;
            transition: all 0.2s;
            text-decoration: none;
        }
        .btn-pdf:hover { 
            background: #f0fdf4; 
            transform: translateY(-1px);
        }

        /* Legend */
        .legend {
            display: flex;
            gap: 24px;
            margin-bottom: 24px;
            flex-wrap: wrap;
            background: white;
            padding: 16px 24px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.8rem;
            color: #475569;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .box { width: 14px; height: 14px; border-radius: 4px; box-shadow: 0 1px 2px rgba(0,0,0,0.1); }
        .box-issued { background-color: #d1fae5; border: 1px solid #10b981; }
        .box-requested { background-color: #fef3c7; border: 1px solid #f59e0b; }
        .box-cancelled { background-color: #fee2e2; border: 1px solid #ef4444; }
        .box-not-approved { background-color: #f1f5f9; border: 1px solid #94a3b8; }

        /* Modern Table */
        .table-container {
            overflow-x: auto;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            background: white;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }

        table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 0.9rem; }
        
        thead th {
            background: #0ea5e9;
            color: #ffffff;
            text-align: left;
            padding: 16px 20px;
            font-weight: 700;
            text-transform: none;
            font-size: 0.85rem;
            letter-spacing: 0.2px;
            border-bottom: none;
        }

        td {
            padding: 16px 20px;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            font-weight: 500;
            background: white;
            transition: background 0.1s;
        }
        
        tbody tr:nth-child(even) td { background-color: #f8fafc; }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover td { background-color: #f1f5f9; }

        .status-badge {
            font-size: 0.75rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 6px 12px;
            border-radius: 6px;
            text-transform: capitalize;
            letter-spacing: 0.3px;
        }
        
        .status-issued { color: #065f46; background: #d1fae5; }
        .status-requested { color: #92400e; background: #fef3c7; }
        .status-cancelled { color: #991b1b; background: #fee2e2; }
        .status-not-approved { color: #475569; background: #f1f5f9; border: 1px solid #e2e8f0; }
        .status-unknown { color: #64748b; background: #f8fafc; }



    </style>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.25/jspdf.plugin.autotable.min.js"></script>
</head>
<body>



    <div class="app-content">
        <!-- Top Bar -->
        <header class="top-bar">
            <div style="display: flex; align-items: center;">
                <img src="logo.png" alt="Logo" class="brand-logo" style="width: 100px; height: 100px; margin-right: 20px; filter: brightness(0) saturate(100%) invert(11%) sepia(97%) saturate(5458%) hue-rotate(238deg) brightness(78%) contrast(148%);">
                <div class="page-title">Hospital Management Information System</div>
            </div>
            <div style="display: flex; align-items: center;">
                <div class="user-profile">
                    <i class="fa-solid fa-user user-avatar"></i>
                    <span>Welcome, 
                        <?php 
                            $displayUsername = $_SESSION['username'] ?? 'User';
                            echo htmlspecialchars($displayUsername); 
                        ?>
                    </span>
                </div>
                <a href="logout.php" class="btn-logout">Logout</a>
            </div>
        </header>

        <!-- Main Content Area -->
        <div class="main-container">
            
            <!-- Summary Cards -->
            <div class="dashboard-cards">
                <div class="card card-total">
                    <h3>Total Prescriptions</h3>
                    <p><?php echo $cardTotalMedicines; ?></p>
                </div>
                <div class="card card-issued">
                    <h3>Issued</h3>
                    <p><?php echo $cardIssued; ?></p>
                </div>
                <div class="card card-requested">
                    <h3>Requested</h3>
                    <p><?php echo $cardRequested; ?></p>
                </div>
                <div class="card card-cancelled">
                    <h3>Cancelled</h3>
                    <p><?php echo $cardCancelled; ?></p>
                </div>
                <div class="card card-approved">
                    <h3>Not Approved</h3>
                    <p><?php echo $cardNotApproved; ?></p>
                </div>
            </div>

            <div class="report-section">
                <div class="section-title">Medicine Dispensing Report</div>
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;">
                    <form class="filter-form" method="POST">
                        <div class="form-group">
                            <label>From Date</label>
                            <input type="date" name="from_date" value="<?php echo htmlspecialchars($fromDate); ?>">
                        </div>
                        <div class="form-group">
                            <label>To Date</label>
                            <input type="date" name="to_date" value="<?php echo htmlspecialchars($toDate); ?>">
                        </div>
                        <button type="submit" class="btn-generate">Generate Report</button>
                    </form>

                    <button onclick="exportToPDF()" class="btn-pdf">
                        <i class="fa-solid fa-file-pdf"></i> Download PDF Report
                    </button>
                </div>
            </div>

            <div class="legend">
                <div class="legend-item"><div class="box box-issued" style="background: #10b981; border: none;"></div> ISSUED</div>
                <div class="legend-item"><div class="box box-requested" style="background: #f59e0b; border: none;"></div> REQUESTED</div>
                <div class="legend-item"><div class="box box-cancelled" style="background: #ef4444; border: none;"></div> CANCELLED</div>
                <div class="legend-item"><div class="box box-not-approved" style="background: #64748b; border: none;"></div> NOT APPROVED</div>
            </div>

            <div class="section-title" style="font-size: 1.4rem; margin-bottom: 25px;">Medicine Prescription Summary</div>

            <div class="table-container">
                <table id="reportTable">
                    <thead>
                        <tr>
                            <?php foreach ($columnMap as $label): ?>
                                <th><?php echo htmlspecialchars($label); ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($dataRows) > 0): ?>
                            <?php foreach ($dataRows as $row): 
                                $status = strtolower($row['STATUS'] ?? '');
                                
                                $statusText = 'UNKNOWN';
                                $statusClass = 'status-unknown';
                                
                                if (in_array($status, ['issue', 'issued'])) {
                                    $statusText = "ISSUED";
                                    $statusClass = "status-issued";
                                } elseif (in_array($status, ['request', 'requested'])) {
                                    $statusText = "REQUESTED";
                                    $statusClass = "status-requested";
                                } elseif (in_array($status, ['cancel', 'cancelled'])) {
                                    $statusText = "CANCELLED";
                                    $statusClass = "status-cancelled";
                                } elseif (in_array($status, ['1', 'approved', 'not approved'])) {
                                    $statusText = "NOT APPROVED";
                                    $statusClass = "status-not-approved";
                                } else {
                                    $statusText = strtoupper($status);
                                }
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['PID']); ?></td>
                                    <td><?php echo htmlspecialchars($row['PRESCRIPTION_DATE']); ?></td>
                                    <td><?php echo htmlspecialchars($row['VISIT_NR']); ?></td>
                                    <td><?php echo htmlspecialchars($row['DOCTOR_ID']); ?></td>
                                    <td><?php echo htmlspecialchars($row['EXPIRY_DATE'] ?? 'N/A'); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $statusClass; ?>">
                                            <?php echo htmlspecialchars($statusText); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?php echo count($columns); ?>" style="text-align: center; padding: 40px; color: #94a3b8;">
                                    No records found for the selected period.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>


        function exportToPDF() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF('l', 'mm', 'a4');
            
            // Get logo image
            const logoImg = document.querySelector('.brand-logo');
            
            const addReportContent = (imgData = null) => {
                // Add Logo if available
                if (imgData) {
                    doc.addImage(imgData, 'PNG', 14, 10, 15, 15);
                }
                
                // Header Info
                doc.setFontSize(22);
                doc.setTextColor(30, 58, 138); // Dark blue #1e3a8a
                doc.text("NLC Hospital", imgData ? 35 : 14, 18);
                
                doc.setFontSize(14);
                doc.setTextColor(14, 165, 233); // Primary color
                doc.text("Medicine Prescription Report", imgData ? 35 : 14, 25);
                
                doc.setDrawColor(226, 232, 240);
                doc.line(14, 32, 283, 32); // Header line
                
                doc.setFontSize(10);
                doc.setTextColor(100);
                doc.text(`Generated on: ${new Date().toLocaleString()}`, 14, 38);
                doc.text(`Reporting Period: <?php echo $fromDate; ?> to <?php echo $toDate; ?>`, 283, 38, { align: 'right' });
                
                doc.autoTable({
                    html: '#reportTable',
                    startY: 45,
                    theme: 'grid',
                    headStyles: { 
                        fillColor: [14, 165, 233], 
                        textColor: 255,
                        fontStyle: 'bold',
                        halign: 'center'
                    },
                    columnStyles: {
                        5: { halign: 'center' } // Status column
                    },
                    styles: { 
                        fontSize: 9,
                        cellPadding: 4,
                        valign: 'middle'
                    },
                    alternateRowStyles: {
                        fillColor: [248, 250, 252]
                    },
                    margin: { top: 45, bottom: 20 },
                    didParseCell: function(data) {
                        // Match status colors exactly with dashboard UI
                        if (data.section === 'body' && data.column.index === 5) {
                            const text = data.cell.text[0].trim().toUpperCase();
                            
                            if (text === 'ISSUED') {
                                data.cell.styles.textColor = [6, 95, 70]; // #065f46
                                data.cell.styles.fillColor = [209, 250, 229]; // #d1fae5
                            } else if (text === 'REQUESTED') {
                                data.cell.styles.textColor = [146, 64, 14]; // #92400e
                                data.cell.styles.fillColor = [254, 243, 199]; // #fef3c7
                            } else if (text === 'CANCELLED') {
                                data.cell.styles.textColor = [153, 27, 27]; // #991b1b
                                data.cell.styles.fillColor = [254, 226, 226]; // #fee2e2
                            } else if (text === 'NOT APPROVED') {
                                data.cell.styles.textColor = [71, 85, 105]; // #475569
                                data.cell.styles.fillColor = [226, 232, 240]; // Gray background for PDF
                            }
                        }
                    }
                });
                
                // Footer
                const pageCount = doc.internal.getNumberOfPages();
                for(let i = 1; i <= pageCount; i++) {
                    doc.setPage(i);
                    doc.setFontSize(8);
                    doc.setTextColor(150);
                    doc.text(`Page ${i} of ${pageCount}`, 14, 200);
                    doc.text("© 2026 NLC Hospital Management System - Internal Confidential", 283, 200, { align: 'right' });
                }
                
                doc.save(`Prescription_Report_${new Date().toISOString().slice(0,10)}.pdf`);
            };

            if (logoImg) {
                // Use canvas to get clean image data
                const canvas = document.createElement('canvas');
                // Use natural dimensions to keep quality
                canvas.width = logoImg.naturalWidth || logoImg.width;
                canvas.height = logoImg.naturalHeight || logoImg.height;
                const ctx = canvas.getContext('2d');
                
                // Apply the same filter as the UI if possible
                const filter = window.getComputedStyle(logoImg).filter;
                if (filter && filter !== 'none') {
                    ctx.filter = filter;
                }
                
                ctx.drawImage(logoImg, 0, 0, canvas.width, canvas.height);
                try {
                    const imgData = canvas.toDataURL('image/png');
                    addReportContent(imgData);
                } catch (e) {
                    console.error("Could not load logo for PDF", e);
                    addReportContent();
                }
            } else {
                addReportContent();
            }
        }
    </script>
</body>
</html>
<?php 
if (isset($stid)) oci_free_statement($stid);
oci_close($conn);
?>
