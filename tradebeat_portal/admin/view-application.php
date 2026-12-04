
<?php
session_start();

require_once __DIR__ . '/../config/db.php';

// Protect this page: admin login required
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Get application ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    http_response_code(400);
    die("Invalid application ID. <a href='dashboard.php'>Return to dashboard</a>");
}

// Fetch complete application
$stmt = $conn->prepare(
    "SELECT * FROM admissions WHERE id = ? LIMIT 1"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$student = $result->fetch_assoc();
$stmt->close();

if (!$student) {
    http_response_code(404);
    die("Application not found. <a href='dashboard.php'>Return to dashboard</a>");
}

// Format date safely
function formatDate($date) {
    if (empty($date)) {
        return "Not provided";
    }

    $timestamp = strtotime($date);

    return $timestamp ? date("d F Y", $timestamp) : "Not provided";
}

$mobile = preg_replace('/\D/', '', $student['mobile'] ?? '');
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Application Details | TradeBeat</title>

<style>
:root {
    --gold: #D4AF37;
    --gold-light: #F0D27D;
    --black: #090909;
    --panel: #171717;
    --border: #333;
    --white: #f5f5f5;
    --muted: #aaa;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    background: var(--black);
    color: var(--white);
    font-family: Arial, sans-serif;
}

.container {
    max-width: 1100px;
    margin: auto;
    padding: 30px 20px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    border-bottom: 1px solid var(--border);
    padding-bottom: 20px;
    margin-bottom: 30px;
}

.logo {
    display: flex;
    align-items: center;
    gap: 12px;
}

.logo img {
    width: 65px;
    height: 55px;
    object-fit: contain;
}

.logo h2 {
    color: var(--gold);
    letter-spacing: 2px;
    font-size: 20px;
}

.logo p {
    color: var(--muted);
    font-size: 12px;
    margin-top: 4px;
}

.back-btn {
    color: var(--gold-light);
    text-decoration: none;
    border: 1px solid var(--gold);
    padding: 11px 16px;
    border-radius: 7px;
}

.page-heading {
    margin-bottom: 25px;
}

.page-heading h1 {
    font-size: 27px;
    margin-bottom: 8px;
}

.page-heading p {
    color: var(--muted);
}

.card {
    background: var(--panel);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 22px;
}

.card-heading {
    color: var(--gold-light);
    font-size: 19px;
    margin-bottom: 22px;
    padding-bottom: 13px;
    border-bottom: 1px solid var(--border);
}

.details-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 25px;
}

.detail-label {
    color: var(--muted);
    font-size: 13px;
    margin-bottom: 8px;
}

.detail-value {
    font-size: 15px;
    overflow-wrap: anywhere;
}

.application-id {
    color: var(--gold-light);
    font-weight: bold;
}

.status {
    display: inline-block;
    background: #3b321a;
    color: var(--gold-light);
    padding: 7px 12px;
    border-radius: 20px;
    font-size: 12px;
}

.message {
    line-height: 1.7;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

.actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 20px;
}

.action-btn {
    text-decoration: none;
    padding: 12px 18px;
    border-radius: 7px;
    font-weight: bold;
    font-size: 14px;
}

.call {
    background: #246a3a;
    color: white;
}

.whatsapp {
    background: #128C7E;
    color: white;
}

.footer {
    text-align: center;
    color: #777;
    font-size: 12px;
    margin-top: 30px;
}

@media(max-width: 650px) {
    .container {
        padding: 20px 13px;
    }

    .details-grid {
        grid-template-columns: 1fr;
        gap: 20px;
    }

    .card {
        padding: 18px;
    }

    .page-heading h1 {
        font-size: 23px;
    }
}
</style>

</head>

<body>

<div class="container">

    <header class="topbar">

        <div class="logo">
            <img src="../images/tradebeat-logo.webp.png"
                 alt="TradeBeat Logo">

            <div>
                <h2>TRADEBEAT</h2>
                <p>Trading Institute | Admin Portal</p>
            </div>
        </div>

        <a href="dashboard.php" class="back-btn">
            ← Back to Dashboard
        </a>

    </header>

    <section class="page-heading">
        <h1>Application Details</h1>
        <p>Complete student admission information</p>
    </section>

    <!-- APPLICATION SUMMARY -->
    <section class="card">

        <h2 class="card-heading">Application Summary</h2>

        <div class="details-grid">

            <div>
                <p class="detail-label">Application ID</p>
                <p class="detail-value application-id">
                    TB-<?php echo (int)$student['id']; ?>
                </p>
            </div>

            <div>
                <p class="detail-label">Application Status</p>
                <span class="status">
                    <?php echo e($student['status'] ?: 'New'); ?>
                </span>
            </div>

            <div>
                <p class="detail-label">Submitted On</p>
                <p class="detail-value">
                    <?php echo e(formatDate($student['submitted_at'])); ?>
                </p>
            </div>

        </div>

    </section>

    <!-- STUDENT INFORMATION -->
    <section class="card">

        <h2 class="card-heading">Student Information</h2>

        <div class="details-grid">

            <div>
                <p class="detail-label">Full Name</p>
                <p class="detail-value">
                    <?php echo e($student['full_name']); ?>
                </p>
            </div>

            <div>
                <p class="detail-label">Mobile Number</p>
                <p class="detail-value">
                    <?php echo e($student['mobile']); ?>
                </p>
            </div>

            <div>
                <p class="detail-label">Email Address</p>
                <p class="detail-value">
                    <?php echo e($student['email'] ?: 'Not provided'); ?>
                </p>
            </div>

            <div>
                <p class="detail-label">Date of Birth</p>
                <p class="detail-value">
                    <?php echo e(formatDate($student['date_of_birth'])); ?>
                </p>
            </div>

            <div>
                <p class="detail-label">City</p>
                <p class="detail-value">
                    <?php echo e($student['city']); ?>
                </p>
            </div>

        </div>

    </section>

    <!-- COURSE INFORMATION -->
    <section class="card">

        <h2 class="card-heading">Course Information</h2>

        <div class="details-grid">

            <div>
                <p class="detail-label">Course Interest</p>
                <p class="detail-value">
                    <?php echo e($student['course_interest']); ?>
                </p>
            </div>

            <div>
                <p class="detail-label">Preferred Batch</p>
                <p class="detail-value">
                    <?php echo e($student['preferred_batch'] ?: 'Not provided'); ?>
                </p>
            </div>

        </div>

    </section>

    <!-- ADDITIONAL INFORMATION -->
    <section class="card">

        <h2 class="card-heading">Additional Information</h2>

        <p class="detail-label">Student Message</p>

        <p class="detail-value message">
            <?php
            echo !empty($student['message'])
                ? e($student['message'])
                : 'No additional message provided.';
            ?>
        </p>

        <br>

        <p class="detail-label">Privacy Consent</p>

        <p class="detail-value">
            <?php
            echo !empty($student['privacy_consent'])
                ? 'Consent given'
                : 'Consent not recorded';
            ?>
        </p>

    </section>

    <!-- CONTACT ACTIONS -->
    <section class="card">

        <h2 class="card-heading">Contact Student</h2>

        <p class="detail-label">
            Contact the student to discuss their admission application.
        </p>

        <div class="actions">

            <a href="tel:<?php echo e($mobile); ?>"
               class="action-btn call">
                ☎ Call Student
            </a>

            <?php if ($mobile): ?>
            <a href="https://wa.me/<?php echo e($mobile); ?>"
               target="_blank"
               rel="noopener noreferrer"
               class="action-btn whatsapp">
                WhatsApp Student
            </a>
            <?php endif; ?>

        </div>

    </section>

    <footer class="footer">
        © <?php echo date('Y'); ?> TradeBeat Trading Institute
    </footer>

</div>

</body>
</html>
