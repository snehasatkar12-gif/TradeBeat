
<?php
session_start();

require_once __DIR__ . '/../config/db.php';

// Admin authentication
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

// Escape output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Allowed enquiry statuses
$allowedStatuses = [
    'New',
    'Contacted',
    'Resolved',
    'Not Interested'
];

$success = '';
$error = '';

// Update enquiry status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please refresh the page.";
    } else {

        $enquiryId = filter_var(
            $_POST['enquiry_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $newStatus = $_POST['status'] ?? '';

        if (
            !$enquiryId ||
            !in_array($newStatus, $allowedStatuses, true)
        ) {
            $error = "Invalid enquiry or status.";
        } else {

            $update = $conn->prepare(
                "UPDATE enquiries SET status = ? WHERE id = ?"
            );

            $update->bind_param("si", $newStatus, $enquiryId);

            if ($update->execute()) {
                $success = "Enquiry status updated successfully.";
            } else {
                $error = "Unable to update enquiry status.";
            }

            $update->close();
        }
    }
}

// Search enquiries
$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT
        e.id,
        e.full_name,
        e.mobile,
        e.email,
        e.message,
        e.status,
        e.submitted_at,
        c.course_name
    FROM enquiries e
    LEFT JOIN courses c ON e.course_id = c.id
";

if ($search !== '') {
    $sql .= "
        WHERE e.full_name LIKE ?
           OR e.mobile LIKE ?
           OR e.email LIKE ?
           OR e.message LIKE ?
           OR c.course_name LIKE ?
    ";
}

$sql .= " ORDER BY e.submitted_at DESC";

$stmt = $conn->prepare($sql);

if ($search !== '') {
    $like = "%" . $search . "%";
    $stmt->bind_param(
        "sssss",
        $like,
        $like,
        $like,
        $like,
        $like
    );
}

$stmt->execute();
$enquiries = $stmt->get_result();

// Enquiry statistics
$totalEnquiries = 0;
$newEnquiries = 0;
$contactedEnquiries = 0;
$resolvedEnquiries = 0;

$result = $conn->query("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status = 'New'), 0) AS new_count,
        COALESCE(SUM(status = 'Contacted'), 0) AS contacted_count,
        COALESCE(SUM(status = 'Resolved'), 0) AS resolved_count
    FROM enquiries
");

if ($result) {
    $stats = $result->fetch_assoc();

    $totalEnquiries = (int)$stats['total'];
    $newEnquiries = (int)$stats['new_count'];
    $contactedEnquiries = (int)$stats['contacted_count'];
    $resolvedEnquiries = (int)$stats['resolved_count'];
}

// Status styling
function enquiryStatusClass($status) {

    switch ($status) {
        case 'New':
            return 'status-new';

        case 'Contacted':
            return 'status-contacted';

        case 'Resolved':
            return 'status-confirmed';

        case 'Not Interested':
            return 'status-rejected';

        default:
            return 'status-new';
    }
}

// Message preview
function enquiryMessagePreview($message) {

    $message = trim((string)$message);

    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($message, 0, 65, '...');
    }

    if (strlen($message) > 65) {
        return substr($message, 0, 62) . '...';
    }

    return $message;
}

$adminName = $_SESSION['admin_name'] ?? 'Administrator';
$activePage = 'enquiries';

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Enquiries | TradeBeat Admin</title>

<link rel="stylesheet" href="assets/admin.css">

<style>

/* ENQUIRIES PAGE */

.admin-layout {
    align-items: flex-start;
}

.admin-sidebar {
    width: 245px;
    min-width: 245px;
    height: 100vh;
    min-height: 100vh;
    position: sticky;
    top: 0;
    overflow: visible;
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

.admin-main {
    padding: 30px 34px;
    min-width: 0;
}

/* HEADER */

.enquiries-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;

    padding-bottom: 23px;
    margin-bottom: 26px;

    border-bottom: 1px solid #292929;
}

.enquiries-heading h1 {
    margin: 0;
    font-size: 28px;
    font-weight: 700;
    letter-spacing: -0.5px;
}

.enquiries-heading p {
    margin: 8px 0 0;
    color: #999;
    font-size: 14px;
}

.enquiries-welcome {
    color: #999;
    font-size: 13px;
}

.enquiries-welcome strong {
    color: #f0d27d;
}

/* ALERTS */

.enquiries-alert {
    padding: 13px 16px;
    margin-bottom: 18px;
    border-radius: 8px;
    font-size: 13px;
}

.enquiries-alert.success {
    background: #173c2a;
    color: #a9edbd;
    border: 1px solid #285c3b;
}

.enquiries-alert.error {
    background: #432020;
    color: #ffaaaa;
    border: 1px solid #6b3333;
}

/* STATISTICS */

.enquiries-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 25px;
}

.enquiry-stat-card {
    background: #151515;
    border: 1px solid #2a2a2a;
    border-radius: 11px;
    padding: 21px 22px;
    min-width: 0;
    transition: border-color 0.2s ease;
}

.enquiry-stat-card:hover {
    border-color: #665323;
}

.enquiry-stat-label {
    color: #a4a4a4;
    font-size: 13px;
    font-weight: 500;
}

.enquiry-stat-value {
    display: block;
    margin-top: 12px;
    color: #f0d27d;
    font-size: 31px;
    line-height: 1.2;
    font-weight: 700;
}

/* PANEL */

.enquiries-panel {
    background: #141414;
    border: 1px solid #2a2a2a;
    border-radius: 12px;
    padding: 23px;
    min-width: 0;
}

.enquiries-panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 18px;
    margin-bottom: 22px;
}

.enquiries-panel-heading h2 {
    margin: 0;
    font-size: 20px;
}

.enquiries-panel-heading p {
    margin: 7px 0 0;
    color: #999;
    font-size: 13px;
}

/* SEARCH */

.enquiries-search {
    display: flex;
    align-items: center;
    gap: 8px;
    width: min(100%, 420px);
}

.enquiries-search input {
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

.enquiries-search input:focus {
    border-color: #d4af37;
}

.enquiries-search button {
    height: 42px;
    padding: 0 17px;

    background: #d4af37;
    color: #111;

    border: none;
    border-radius: 7px;

    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
}

.enquiries-search button:hover {
    background: #f0d27d;
}

.enquiries-clear {
    color: #d4af37;
    text-decoration: none;
    font-size: 12px;
    white-space: nowrap;
}

/* TABLE */

.enquiries-table-wrap {
    width: 100%;
    overflow-x: auto;
    border-top: 1px solid #292929;
    padding-top: 18px;
}

.enquiries-table {
    width: 100%;
    min-width: 1200px;
    border-collapse: collapse;
}

.enquiries-table th {
    padding: 14px 12px;
    text-align: left;
    background: #202020;
    color: #e9c969;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.enquiries-table th:first-child {
    border-radius: 6px 0 0 6px;
}

.enquiries-table th:last-child {
    border-radius: 0 6px 6px 0;
}

.enquiries-table td {
    padding: 16px 12px;
    border-bottom: 1px solid #292929;
    color: #dedede;
    font-size: 13px;
    vertical-align: middle;
}

.enquiries-table tbody tr:hover {
    background: #191919;
}

.enquiries-table tbody tr:last-child td {
    border-bottom: none;
}

/* STUDENT DETAILS */

.enquiry-id {
    color: #c6a747;
    font-weight: 600;
    white-space: nowrap;
}

.enquiry-student-name {
    display: block;
    color: #fff;
    font-weight: 700;
}

.enquiry-email {
    display: block;
    margin-top: 4px;
    color: #999;
    font-size: 11px;
}

.enquiry-mobile {
    white-space: nowrap;
}

.enquiry-course {
    max-width: 160px;
    line-height: 1.5;
}

.enquiry-message {
    max-width: 190px;
    line-height: 1.5;
    color: #aaa;
}

/* STATUS */

.enquiry-status {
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

.status-confirmed {
    background: #173c2a;
    color: #a9edbd;
}

.status-rejected {
    background: #432020;
    color: #ffaaaa;
}

/* STATUS UPDATE */

.enquiry-status-form {
    display: flex;
    align-items: center;
    gap: 7px;
    min-width: 190px;
}

.enquiry-status-form select {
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

.enquiry-save {
    height: 37px;
    padding: 0 13px;

    background: #d4af37;
    color: #111;

    border: none;
    border-radius: 6px;

    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
}

.enquiry-save:hover {
    background: #f0d27d;
}

/* CONTACT ACTIONS */

.enquiry-actions {
    display: flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
}

.enquiry-action {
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

.enquiry-call {
    color: #b9d8ff;
    background: #1d3047;
}

.enquiry-whatsapp {
    color: #a9edbd;
    background: #173c2a;
}

.enquiry-action:hover {
    filter: brightness(1.2);
}

/* EMPTY STATE */

.enquiries-empty {
    text-align: center;
    padding: 45px 20px !important;
    color: #999 !important;
}

/* FOOTER */

.enquiries-footer {
    text-align: center;
    color: #777;
    font-size: 12px;
    padding: 24px 0 5px;
}

/* RESPONSIVE */

@media(max-width: 1150px) {
    .admin-main {
        padding: 25px 22px;
    }

    .enquiries-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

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

    .enquiries-heading h1 {
        font-size: 23px;
    }

    .enquiries-welcome {
        display: none;
    }

    .enquiries-panel {
        padding: 17px;
    }

    .enquiries-search {
        width: 100%;
    }
}

@media(max-width: 430px) {

    .admin-main {
        padding: 14px;
    }

    .enquiries-stats {
        gap: 9px;
    }

    .enquiry-stat-card {
        padding: 15px;
    }

    .enquiry-stat-label {
        font-size: 11px;
    }

    .enquiry-stat-value {
        font-size: 25px;
    }

    .enquiries-heading h1 {
        font-size: 21px;
    }

    .enquiries-panel {
        padding: 13px;
    }

    .enquiries-panel-heading h2 {
        font-size: 18px;
    }

    .enquiries-search button {
        padding: 0 12px;
    }
}

</style>

</head>

<body>

<div class="admin-layout">

    <!-- SHARED SIDEBAR -->

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <!-- MAIN CONTENT -->

    <main class="admin-main">

        <!-- HEADER -->

        <header class="enquiries-header">

            <div class="enquiries-heading">

                <h1>
                    Enquiry <span class="admin-gold">Management</span>
                </h1>

                <p>
                    Manage student questions and course enquiries.
                </p>

            </div>

            <div class="enquiries-welcome">
                Welcome,
                <strong><?= e($adminName) ?></strong>
            </div>

        </header>

        <!-- ALERTS -->

        <?php if ($success): ?>

            <div class="enquiries-alert success">
                <?= e($success) ?>
            </div>

        <?php endif; ?>

        <?php if ($error): ?>

            <div class="enquiries-alert error">
                <?= e($error) ?>
            </div>

        <?php endif; ?>

        <!-- STATISTICS -->

        <section class="enquiries-stats">

            <div class="enquiry-stat-card">

                <div class="enquiry-stat-label">
                    Total Enquiries
                </div>

                <span class="enquiry-stat-value">
                    <?= $totalEnquiries ?>
                </span>

            </div>

            <div class="enquiry-stat-card">

                <div class="enquiry-stat-label">
                    New Enquiries
                </div>

                <span class="enquiry-stat-value">
                    <?= $newEnquiries ?>
                </span>

            </div>

            <div class="enquiry-stat-card">

                <div class="enquiry-stat-label">
                    Contacted
                </div>

                <span class="enquiry-stat-value">
                    <?= $contactedEnquiries ?>
                </span>

            </div>

            <div class="enquiry-stat-card">

                <div class="enquiry-stat-label">
                    Resolved
                </div>

                <span class="enquiry-stat-value">
                    <?= $resolvedEnquiries ?>
                </span>

            </div>

        </section>

        <!-- ENQUIRIES TABLE -->

        <section class="enquiries-panel">

            <div class="enquiries-panel-header">

                <div class="enquiries-panel-heading">

                    <h2>
                        Student <span class="admin-gold">Enquiries</span>
                    </h2>

                    <p>
                        Review enquiries and manage their status.
                    </p>

                </div>

                <!-- SEARCH -->

                <form method="GET" class="enquiries-search">

                    <input
                        type="text"
                        name="search"
                        placeholder="Search name, mobile, email or message..."
                        value="<?= e($search) ?>"
                    >

                    <button type="submit">
                        Search
                    </button>

                    <?php if ($search !== ''): ?>

                        <a
                            href="enquiries.php"
                            class="enquiries-clear"
                        >
                            Clear
                        </a>

                    <?php endif; ?>

                </form>

            </div>

            <!-- TABLE -->

            <div class="enquiries-table-wrap">

                <table class="enquiries-table">

                    <thead>

                        <tr>
                            <th>Enquiry ID</th>
                            <th>Student Details</th>
                            <th>Mobile</th>
                            <th>Course</th>
                            <th>Message</th>
                            <th>Submitted On</th>
                            <th>Status</th>
                            <th>Update Status</th>
                            <th>Contact</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if ($enquiries->num_rows > 0): ?>

                        <?php while ($enquiry = $enquiries->fetch_assoc()): ?>

                            <?php

                            $phone = preg_replace(
                                '/\D+/',
                                '',
                                $enquiry['mobile']
                            );

                            $whatsappPhone = $phone;

                            if (strlen($whatsappPhone) === 10) {
                                $whatsappPhone = '91' . $whatsappPhone;
                            }

                            ?>

                            <tr>

                                <td>
                                    <span class="enquiry-id">
                                        ENQ-<?= (int)$enquiry['id'] ?>
                                    </span>
                                </td>

                                <td>

                                    <span class="enquiry-student-name">
                                        <?= e($enquiry['full_name']) ?>
                                    </span>

                                    <span class="enquiry-email">
                                        <?= e($enquiry['email']) ?>
                                    </span>

                                </td>

                                <td>
                                    <span class="enquiry-mobile">
                                        <?= e($enquiry['mobile']) ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="enquiry-course">
                                        <?= e($enquiry['course_name'] ?: 'General Enquiry') ?>
                                    </div>
                                </td>

                                <td>
                                    <div class="enquiry-message">
                                        <?= e(enquiryMessagePreview($enquiry['message'])) ?>
                                    </div>
                                </td>

                                <td>

                                    <?php if ($enquiry['submitted_at']): ?>

                                        <?= e(date(
                                            'd M Y',
                                            strtotime($enquiry['submitted_at'])
                                        )) ?>

                                    <?php else: ?>

                                        —

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <span class="enquiry-status <?= e(enquiryStatusClass($enquiry['status'])) ?>">
                                        <?= e($enquiry['status']) ?>
                                    </span>

                                </td>

                                <td>

                                    <form
                                        method="POST"
                                        class="enquiry-status-form"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($_SESSION['csrf_token']) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="enquiry_id"
                                            value="<?= (int)$enquiry['id'] ?>"
                                        >

                                        <select name="status">

                                            <?php foreach ($allowedStatuses as $status): ?>

                                                <option
                                                    value="<?= e($status) ?>"
                                                    <?= $enquiry['status'] === $status ? 'selected' : '' ?>
                                                >
                                                    <?= e($status) ?>
                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                        <button
                                            type="submit"
                                            name="update_status"
                                            value="1"
                                            class="enquiry-save"
                                        >
                                            Save
                                        </button>

                                    </form>

                                </td>

                                <td>

                                    <div class="enquiry-actions">

                                        <a
                                            href="tel:<?= e($enquiry['mobile']) ?>"
                                            class="enquiry-action enquiry-call"
                                        >
                                            Call
                                        </a>

                                        <a
                                            href="https://wa.me/<?= e($whatsappPhone) ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="enquiry-action enquiry-whatsapp"
                                        >
                                            WhatsApp
                                        </a>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="9" class="enquiries-empty">

                                <?php if ($search !== ''): ?>

                                    No enquiries match your search.

                                <?php else: ?>

                                    No enquiries have been submitted yet.

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <footer class="enquiries-footer">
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
