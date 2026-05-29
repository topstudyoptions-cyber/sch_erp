<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if (!checkRole(['registrar', 'admin', 'student'])) {
    header("Location: /sch_erp/index.php");
    exit();
}

$tcId = (int) ($_GET['id'] ?? 0);
if (!$tcId)
    die("Invalid TC ID");

// Fetch TC Details
$query = "SELECT tc.*, st.leaving_date, st.reason_for_leaving, st.remarks, 
          u.name as student_name, s.user_id as student_user_id, s.gr_number, s.dob as date_of_birth, s.admission_date, 
          s.gender, c.class_name, c.section, c.class_level
          FROM transfer_certificates tc
          JOIN student_transfers st ON tc.transfer_id = st.id
          JOIN students s ON st.student_id = s.id
          JOIN users u ON s.user_id = u.id
          LEFT JOIN classes c ON s.class_id = c.class_id
          WHERE tc.id = $tcId";

$result = $conn->query($query);
if ($result->num_rows == 0)
    die("TC Record not found");
$tc = $result->fetch_assoc();

// Ownership Check: If student, they can only view THEIR TC
if ($_SESSION['role'] === 'student' && $_SESSION['user_id'] != $tc['student_user_id']) {
    die("Unauthorized: You can only view your own Transfer Certificate.");
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TC - <?php echo $tc['certificate_number']; ?></title>
    <link rel="stylesheet" href="/sch_erp/assets/css/style.css">
    <style>
        body {
            background: #f1f5f9;
            padding: 2rem;
        }

        .tc-container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            padding: 4rem;
            border: 8px double var(--border-color);
            position: relative;
            box-shadow: var(--shadow-lg);
        }

        .tc-header {
            text-align: center;
            border-bottom: 2px solid var(--primary);
            padding-bottom: 2rem;
            margin-bottom: 3rem;
        }

        .tc-title {
            text-transform: uppercase;
            letter-spacing: 4px;
            font-size: 1.5rem;
            font-weight: 800;
            margin-top: 1.5rem;
            text-decoration: underline;
        }

        .tc-body p {
            margin-bottom: 1.5rem;
            line-height: 2;
            font-size: 1.125rem;
        }

        .data-field {
            font-weight: 700;
            border-bottom: 1px dashed #000;
            padding: 0 0.5rem;
        }

        .tc-footer {
            margin-top: 6rem;
            display: flex;
            justify-content: space-between;
        }

        .sign-box {
            text-align: center;
            width: 200px;
        }

        .sign-line {
            border-top: 1px solid #000;
            margin-top: 3rem;
            padding-top: 0.5rem;
            font-weight: 600;
        }

        @media print {
            body {
                padding: 0;
                background: white;
            }

            .tc-container {
                box-shadow: none;
                border: 4px solid #000;
                margin: 0;
                max-width: 100%;
            }

            .no-print {
                display: none;
            }
        }
    </style>
</head>

<body>
    <div class="no-print" style="max-width: 900px; margin: 0 auto 1rem; display: flex; justify-content: space-between;">
        <button onclick="window.history.back()" class="btn btn-outline">← Back</button>
        <button onclick="window.print()" class="btn btn-primary">Print Certificate</button>
    </div>

    <div class="tc-container">
        <div class="tc-header">
            <h1 style="color: var(--primary); margin-bottom: 0.5rem; font-size: 2.5rem;">ST. XAVIER'S INTERNATIONAL
                SCHOOL</h1>
            <p style="color: var(--text-muted);">Affiliated to Central Board of Secondary Education (CBSE)</p>
            <p style="font-size: 0.875rem;">123 Academic Square, Knowledge City, Maharashtra | Tel: +91 98765 43210</p>
            <div class="tc-title">Transfer Certificate</div>
        </div>

        <div style="display: flex; justify-content: space-between; margin-bottom: 3rem; font-weight: 600;">
            <span>TC No: <span class="data-field"><?php echo $tc['certificate_number']; ?></span></span>
            <span>Issue Date: <span
                    class="data-field"><?php echo date('d M Y', strtotime($tc['issue_date'])); ?></span></span>
        </div>

        <div class="tc-body">
            <p>1. Name of the Pupil: <span class="data-field"
                    style="width: 70%; display: inline-block;"><?php echo strtoupper($tc['student_name']); ?></span></p>

            <p>2. Gender: <span class="data-field"><?php echo ucfirst($tc['gender']); ?></span></p>

            <p>3. General Register (GR) Number: <span class="data-field"><?php echo $tc['gr_number']; ?></span></p>

            <p>4. Date of Birth: <span
                    class="data-field"><?php echo date('d-m-Y', strtotime($tc['date_of_birth'])); ?></span></p>

            <p>5. Date of Admission: <span
                    class="data-field"><?php echo date('d-m-Y', strtotime($tc['admission_date'])); ?></span></p>

            <p>6. Class in which the pupil last studied: <span class="data-field"><?php echo $tc['class_name']; ?>
                    (<?php echo $tc['section']; ?>)</span></p>

            <p>7. Date of Leaving School: <span
                    class="data-field"><?php echo date('d-m-Y', strtotime($tc['leaving_date'])); ?></span></p>

            <p>8. Reason for leaving school: <span class="data-field"
                    style="width: 60%; display: inline-block;"><?php echo $tc['reason_for_leaving']; ?></span></p>

            <p>9. Conduct and Character: <span class="data-field">Good</span></p>

            <p>10. Remarks: <span class="data-field"
                    style="width: 80%; display: inline-block;"><?php echo $tc['remarks'] ?: 'None'; ?></span></p>
        </div>

        <p style="margin-top: 3rem; font-size: 0.875rem;">Certified that the above information is in accordance with the
            School Register.</p>

        <div class="tc-footer">
            <div class="sign-box">
                <div class="sign-line">Prepared By</div>
            </div>
            <div class="sign-box">
                <div class="sign-line">Checked By</div>
            </div>
            <div class="sign-box">
                <div class="sign-line">Principal</div>
            </div>
        </div>

        <div
            style="text-align: center; margin-top: 5rem; font-size: 0.75rem; color: #666; border-top: 1px solid #eee; padding-top: 1rem;">
            This is an official document of St. Xavier's International School. Any tampering or unauthorized alteration
            is strictly prohibited.
        </div>
    </div>
</body>

</html>