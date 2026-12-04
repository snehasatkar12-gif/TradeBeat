
<?php
session_start();

require_once __DIR__ . '/../config/db.php';

// Admin authentication
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Safe output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Allowed application statuses
$allowedStatuses = [
    "New",
    "Contacted",
    "Interested",
    "Follow-up Required",
    "Admission Confirmed",
    "Not Interested"
];

$success = "";
$error = "";

// Update application status
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_status"])) {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        $error = "Invalid request. Please refresh the page.";
    } else {

        $applicationId = filter_var(
            $_POST["application_id"] ?? null,
            FILTER_VALIDATE_INT
        );

        $newStatus = $_POST["status"] ?? "";

        if (!$applicationId || !in_array($newStatus, $allowedStatuses, true)) {

            $error = "Invalid application or status.";

        } else {

            $stmt = $conn->prepare(
                "UPDATE admissions SET status = ? WHERE id = ?"
            );

            $stmt->bind_param("si", $newStatus, $applicationId);

            if ($stmt->execute()) {
                $success = "Application status updated successfully.";
            } else {
                $error = "Unable to update application status.";
            }

            $stmt->close();
        }
    }
}

// Dashboard statistics
$statsResult = $conn->query("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status = 'New'), 0) AS new_applications,
        COALESCE(SUM(status = 'Follow-up Required'), 0) AS followups,
        COALESCE(SUM(status = 'Admission Confirmed'), 0) AS confirmed
    FROM admissions
");

$stats = $statsResult->fetch_assoc();

$totalApplications = (int)$stats['total'];
$newApplications = (int)$stats['new_applications'];
$followUps = (int)$stats['followups'];
$confirmedAdmissions = (int)$stats['confirmed'];

// Search applications
$search = trim($_GET['search'] ?? '');

if ($search !== '') {

    $stmt = $conn->prepare("
        SELECT
            id,
            full_name,
            mobile,
            email,
            course_interest,
            status,
            submitted_at
        FROM admissions
        WHERE full_name LIKE ?
           OR mobile LIKE ?
           OR email LIKE ?
        ORDER BY submitted_at DESC
        LIMIT 50
    ");

    $like = "%" . $search . "%";
    $stmt->bind_param("sss", $like, $like, $like);

} else {

    $stmt = $conn->prepare("
        SELECT
            id,
            full_name,
            mobile,
            email,
            course_interest,
            status,
            submitted_at
        FROM admissions
        ORDER BY submitted_at DESC
        LIMIT 50
    ");
}

$stmt->execute();
$applications = $stmt->get_result();

$adminName = $_SESSION['admin_name'] ?? 'Administrator';

// Status style
function dashboardStatusClass($status) {

    switch ($status) {
        case 'Admission Confirmed':
            return 'status-confirmed';

        case 'Not Interested':
            return 'status-rejected';

        case 'Contacted':
            return 'status-contacted';

        case 'Interested':
            return 'status-interested';

        case 'Follow-up Required':
            return 'status-followup';

        default:
            return 'status-new';
    }
}

$activePage = 'dashboard';

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>TradeBeat | Admin Dashboard</title>

<link rel="stylesheet" href="assets/admin.css">

<style>

/* ======================================
   DASHBOARD PAGE REFINEMENT
====================================== */

body {
    background: #090909;
}

/* Main layout */

.admin-layout {
    display: flex;
    min-height: 100vh;
    align-items: flex-start;
}

/* Sidebar refinement */

.admin-sidebar {
    width: 245px;
    min-width: 245px;
    height: 100vh;
    min-height: 100vh;

    position: sticky;
    top: 0;

    overflow-y: visible;
    overflow-x: hidden;

    padding: 23px 17px;
}

.admin-brand {
    padding-bottom: 21px;
    margin-bottom: 22px;
}

.admin-brand-logo {
    width: 118px;
    height: 118px;
    margin-bottom: 8px;
}

/* Main area */

.admin-main {
    flex: 1;
    min-width: 0;
    padding: 30px 34px;
}

/* Page heading */

.dashboard-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;

    padding-bottom: 23px;
    margin-bottom: 26px;

    border-bottom: 1px solid #292929;
}

.dashboard-heading h1 {
    margin: 0;
    font-size: 28px;
    font-weight: 700;
    letter-spacing: -0.5px;
}

.dashboard-heading p {
    margin: 8px 0 0;
    color: #999;
    font-size: 14px;
}

.dashboard-welcome {
    color: #999;
    font-size: 13px;
    white-space: nowrap;
}

.dashboard-welcome strong {
    color: #f0d27d;
    font-weight: 600;
}

/* Statistics */

.dashboard-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 25px;
}

.dashboard-stat {
    background: #151515;
    border: 1px solid #2a2a2a;
    border-radius: 11px;
    padding: 21px 22px;
    min-width: 0;

    transition: border-color 0.2s ease;
}

.dashboard-stat:hover {
    border-color: #665323;
}

.dashboard-stat-label {
    color: #a4a4a4;
    font-size: 13px;
    font-weight: 500;
}

.dashboard-stat-value {
    display: block;
    margin-top: 12px;
    color: #f0d27d;
    font-size: 31px;
    line-height: 1.2;
    font-weight: 700;
}

/* Notifications */

.dashboard-alert {
    padding: 13px 16px;
    margin-bottom: 18px;
    border-radius: 8px;
    font-size: 13px;
}

.dashboard-alert.success {
    background: #173c2a;
    color: #a9edbd;
    border: 1px solid #285c3b;
}

.dashboard-alert.error {
    background: #432020;
    color: #ffaaaa;
    border: 1px solid #6b3333;
}

/* Applications panel */

.dashboard-panel {
    background: #141414;
    border: 1px solid #2a2a2a;
    border-radius: 12px;
    padding: 23px;
    min-width: 0;
}

.dashboard-panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
    margin-bottom: 22px;
}

.dashboard-panel-title h2 {
    margin: 0;
    font-size: 20px;
    font-weight: 700;
}

.dashboard-panel-title p {
    color: #999;
    font-size: 13px;
    margin: 7px 0 0;
}

/* Search */

.dashboard-search {
    display: flex;
    align-items: center;
    gap: 8px;
    width: min(100%, 370px);
}

.dashboard-search input {
    flex: 1;
    min-width: 0;
    height: 42px;
    padding: 0 13px;

    background: #0b0b0b;
    border: 1px solid #373737;
    border-radius: 7px;

    color: #fff;
    font-size: 13px;
    outline: none;
}

.dashboard-search input:focus {
    border-color: #d4af37;
}

.dashboard-search button {
    height: 42px;
    padding: 0 18px;

    border: none;
    border-radius: 7px;

    background: #d4af37;
    color: #111;

    font-weight: 700;
    font-size: 13px;
    cursor: pointer;
    white-space: nowrap;
}

.dashboard-search button:hover {
    background: #f0d27d;
}

.dashboard-clear {
    color: #d4af37;
    text-decoration: none;
    font-size: 12px;
    white-space: nowrap;
}

/* Table */

.dashboard-table-wrap {
    width: 100%;
    overflow-x: auto;
    border-top: 1px solid #292929;
    padding-top: 18px;
}

.dashboard-table {
    width: 100%;
    min-width: 1120px;
    border-collapse: collapse;
}

.dashboard-table th {
    padding: 14px 12px;
    text-align: left;
    background: #202020;
    color: #e9c969;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.dashboard-table th:first-child {
    border-radius: 6px 0 0 6px;
}

.dashboard-table th:last-child {
    border-radius: 0 6px 6px 0;
}

.dashboard-table td {
    padding: 16px 12px;
    border-bottom: 1px solid #292929;
    color: #dedede;
    font-size: 13px;
    vertical-align: middle;
}

.dashboard-table tbody tr:hover {
    background: #191919;
}

.dashboard-table tbody tr:last-child td {
    border-bottom: none;
}

/* Student information */

.student-name {
    display: block;
    color: #fff;
    font-weight: 700;
    font-size: 13px;
}

.student-email {
    display: block;
    margin-top: 4px;
    color: #999;
    font-size: 11px;
}

.student-id {
    color: #c6a747;
    font-weight: 600;
    white-space: nowrap;
}

.student-mobile {
    white-space: nowrap;
}

.course-name {
    max-width: 180px;
    line-height: 1.5;
}

/* Status */

.dashboard-status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}

.status-new {
    background: #3c3218;
    color: #f0d27d;
}

.status-contacted {
    background: #242d48;
    color: #b9caff;
}

.status-interested {
    background: #183b38;
    color: #9de0d8;
}

.status-followup {
    background: #1d3450;
    color: #b3d5ff;
}

.status-confirmed {
    background: #173c2a;
    color: #a9edbd;
}

.status-rejected {
    background: #432020;
    color: #ffaaaa;
}

/* Status update form */

.dashboard-status-form {
    display: flex;
    align-items: center;
    gap: 7px;
    min-width: 225px;
}

.dashboard-status-form select {
    flex: 1;
    min-width: 0;
    height: 37px;
    padding: 0 9px;

    background: #0b0b0b;
    border: 1px solid #383838;
    border-radius: 6px;

    color: #eee;
    font-size: 12px;
}

.dashboard-save {
    height: 37px;
    padding: 0 13px;

    background: #d4af37;
    color: #111;

    border: none;
    border-radius: 6px;

    font-weight: 700;
    font-size: 12px;
    cursor: pointer;
}

.dashboard-save:hover {
    background: #f0d27d;
}

/* Action buttons */

.dashboard-actions {
    display: flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
}

.dashboard-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;

    height: 33px;
    padding: 0 11px;

    border-radius: 6px;
    text-decoration: none;
    font-size: 11px;
    font-weight: 600;

    transition: 0.2s ease;
}

.action-view {
    color: #f0d27d;
    background: #292315;
    border: 1px solid #594a25;
}

.action-call {
    color: #b9d8ff;
    background: #1d3047;
}

.action-whatsapp {
    color: #a9edbd;
    background: #173c2a;
}

.dashboard-action:hover {
    filter: brightness(1.2);
}

/* Empty state */

.dashboard-empty {
    text-align: center;
    padding: 45px 20px !important;
    color: #999 !important;
}

/* Footer */

.dashboard-footer {
    text-align: center;
    color: #777;
    font-size: 12px;
    padding: 24px 0 5px;
}

/* Tablet */

@media(max-width: 1150px) {

    .admin-main {
        padding: 25px 22px;
    }

    .dashboard-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

/* Mobile */

@media(max-width: 760px) {

    .admin-layout {
        display: block;
    }

    .admin-sidebar {
        position: relative;
        width: 100%;
        min-width: 0;
        height: auto;
        min-height: 0;
        overflow: visible;
        padding: 14px;
    }

    .admin-brand {
        padding-bottom: 12px;
        margin-bottom: 13px;
    }

    .admin-brand-logo {
        width: 90px;
        height: 90px;
    }

    .admin-navigation {
        flex-direction: row;
        flex-wrap: wrap;
    }

    .admin-sidebar-bottom {
        margin-top: 12px;
    }

    .admin-main {
        padding: 20px 15px;
    }

    .dashboard-header {
        align-items: flex-start;
    }

    .dashboard-heading h1 {
        font-size: 23px;
    }

    .dashboard-welcome {
        display: none;
    }

    .dashboard-panel {
        padding: 17px;
    }

    .dashboard-panel-header {
        align-items: flex-start;
    }

    .dashboard-search {
        width: 100%;
    }
}

/* Small phones */

@media(max-width: 430px) {

    .dashboard-stats {
        grid-template-columns: 1fr 1fr;
        gap: 9px;
    }

    .dashboard-stat {
        padding: 15px;
    }

    .dashboard-stat-label {
        font-size: 11px;
    }

    .dashboard-stat-value {
        font-size: 25px;
    }

    .dashboard-heading h1 {
        font-size: 21px;
    }

    .dashboard-panel {
        padding: 13px;
    }

    .dashboard-panel-title h2 {
        font-size: 18px;
    }

    .dashboard-search button {
        padding: 0 12px;
    }
}

</style>

</head>

<body>

<div class="admin-layout">

    <!-- SHARED SIDEBAR -->

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <!-- MAIN DASHBOARD -->

    <main class="admin-main">

        <!-- HEADER -->

        <header class="dashboard-header">

            <div class="dashboard-heading">

                <h1>
                    Admin <span class="admin-gold">Dashboard</span>
                </h1>

                <p>
                    Manage applications, follow-ups and admissions.
                </p>

            </div>

            <div class="dashboard-welcome">
                Welcome,
                <strong><?= e($adminName) ?></strong>
            </div>

        </header>

        <!-- ALERTS -->

        <?php if ($success): ?>

            <div class="dashboard-alert success">
                <?= e($success) ?>
            </div>

        <?php endif; ?>

        <?php if ($error): ?>

            <div class="dashboard-alert error">
                <?= e($error) ?>
            </div>

        <?php endif; ?>

        <!-- STATISTICS -->

        <section class="dashboard-stats">

            <div class="dashboard-stat">

                <div class="dashboard-stat-label">
                    Total Applications
                </div>

                <span class="dashboard-stat-value">
                    <?= $totalApplications ?>
                </span>

            </div>

            <div class="dashboard-stat">

                <div class="dashboard-stat-label">
                    New Applications
                </div>

                <span class="dashboard-stat-value">
                    <?= $newApplications ?>
                </span>

            </div>

            <div class="dashboard-stat">

                <div class="dashboard-stat-label">
                    Follow-ups Required
                </div>

                <span class="dashboard-stat-value">
                    <?= $followUps ?>
                </span>

            </div>

            <div class="dashboard-stat">

                <div class="dashboard-stat-label">
                    Confirmed Admissions
                </div>

                <span class="dashboard-stat-value">
                    <?= $confirmedAdmissions ?>
                </span>

            </div>

        </section>

        <!-- APPLICATIONS -->

        <section class="dashboard-panel">

            <div class="dashboard-panel-header">

                <div class="dashboard-panel-title">

                    <h2>
                        Recent <span class="admin-gold">Applications</span>
                    </h2>

                    <p>
                        View applications and manage their status.
                    </p>

                </div>

                <!-- SEARCH -->

                <form method="GET" class="dashboard-search">

                    <input
                        type="text"
                        name="search"
                        placeholder="Search name, mobile or email..."
                        value="<?= e($search) ?>"
                    >

                    <button type="submit">
                        Search
                    </button>

                    <?php if ($search !== ''): ?>

                        <a
                            href="dashboard.php"
                            class="dashboard-clear"
                        >
                            Clear
                        </a>

                    <?php endif; ?>

                </form>

            </div>

            <!-- TABLE -->

            <div class="dashboard-table-wrap">

                <table class="dashboard-table">

                    <thead>

                        <tr>
                            <th>Application ID</th>
                            <th>Student Details</th>
                            <th>Mobile</th>
                            <th>Course Interest</th>
                            <th>Applied On</th>
                            <th>Status</th>
                            <th>Update Status</th>
                            <th>Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if ($applications->num_rows > 0): ?>

                        <?php while ($student = $applications->fetch_assoc()): ?>

                            <?php

                            $phone = preg_replace(
                                '/\D+/',
                                '',
                                $student['mobile']
                            );

                            $whatsappPhone = $phone;

                            if (strlen($whatsappPhone) === 10) {
                                $whatsappPhone = '91' . $whatsappPhone;
                            }

                            ?>

                            <tr>

                                <td>
                                    <span class="student-id">
                                        TB-<?= (int)$student['id'] ?>
                                    </span>
                                </td>

                                <td>

                                    <span class="student-name">
                                        <?= e($student['full_name']) ?>
                                    </span>

                                    <span class="student-email">
                                        <?= e($student['email']) ?>
                                    </span>

                                </td>

                                <td>
                                    <span class="student-mobile">
                                        <?= e($student['mobile']) ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="course-name">
                                        <?= e($student['course_interest']) ?>
                                    </div>
                                </td>

                                <td>

                                    <?php if ($student['submitted_at']): ?>

                                        <?= e(date(
                                            'd M Y',
                                            strtotime($student['submitted_at'])
                                        )) ?>

                                    <?php else: ?>

                                        —

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <span class="dashboard-status <?= e(dashboardStatusClass($student['status'])) ?>">
                                        <?= e($student['status']) ?>
                                    </span>

                                </td>

                                <td>

                                    <form
                                        method="POST"
                                        class="dashboard-status-form"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($_SESSION['csrf_token']) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="application_id"
                                            value="<?= (int)$student['id'] ?>"
                                        >

                                        <select name="status">

                                            <?php foreach ($allowedStatuses as $status): ?>

                                                <option
                                                    value="<?= e($status) ?>"
                                                    <?= $student['status'] === $status ? 'selected' : '' ?>
                                                >
                                                    <?= e($status) ?>
                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                        <button
                                            type="submit"
                                            name="update_status"
                                            value="1"
                                            class="dashboard-save"
                                        >
                                            Save
                                        </button>

                                    </form>

                                </td>

                                <td>

                                    <div class="dashboard-actions">

                                        <a
                                            href="view-application.php?id=<?= (int)$student['id'] ?>"
                                            class="dashboard-action action-view"
                                        >
                                            View
                                        </a>

                                        <a
                                            href="tel:<?= e($student['mobile']) ?>"
                                            class="dashboard-action action-call"
                                        >
                                            Call
                                        </a>

                                        <a
                                            href="https://wa.me/<?= e($whatsappPhone) ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="dashboard-action action-whatsapp"
                                        >
                                            WhatsApp
                                        </a>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="8" class="dashboard-empty">

                                <?php if ($search !== ''): ?>

                                    No applications match your search.

                                <?php else: ?>

                                    No applications have been submitted yet.

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <footer class="dashboard-footer">

            © <?= date('Y') ?> TradeBeat Trading Institute.
            Admin Management Portal.

        </footer>

    </main>

</div>

</body>
</html>

<?php
$stmt->close();
?>
