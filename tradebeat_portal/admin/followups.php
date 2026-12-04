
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
if (empty($_SESSION['followup_csrf'])) {
    $_SESSION['followup_csrf'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['followup_csrf'];

$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($csrfToken, $_POST['csrf_token'])
    ) {
        $error = "Security validation failed. Please refresh the page.";

    } else {

        $action = $_POST['action'] ?? '';

        // Schedule a follow-up
        if ($action === 'schedule') {

            $admissionId = filter_var(
                $_POST['admission_id'] ?? '',
                FILTER_VALIDATE_INT
            );

            $followupDate = trim($_POST['followup_date'] ?? '');
            $notes = trim($_POST['notes'] ?? '');

            $dateObject = DateTime::createFromFormat(
                'Y-m-d\TH:i',
                $followupDate
            );

            if (
                !$admissionId ||
                !$dateObject ||
                $dateObject->format('Y-m-d\TH:i') !== $followupDate
            ) {
                $error = "Please select a valid applicant and follow-up date.";

            } elseif (strlen($notes) > 5000) {
                $error = "Notes cannot exceed 5000 characters.";

            } else {

                $check = $conn->prepare(
                    "SELECT id FROM admissions WHERE id = ?"
                );

                $check->bind_param("i", $admissionId);
                $check->execute();

                $applicant = $check->get_result()->fetch_assoc();
                $check->close();

                if (!$applicant) {
                    $error = "Selected application was not found.";

                } else {

                    $formattedDate = $dateObject->format('Y-m-d H:i:s');

                    $stmt = $conn->prepare("
                        INSERT INTO followups
                            (admission_id, followup_date, notes, status)
                        VALUES (?, ?, ?, 'Pending')
                    ");

                    $stmt->bind_param(
                        "iss",
                        $admissionId,
                        $formattedDate,
                        $notes
                    );

                    if ($stmt->execute()) {
                        $stmt->close();

                        header("Location: followups.php?scheduled=1");
                        exit;

                    } else {
                        $error = "Unable to schedule follow-up.";
                        $stmt->close();
                    }
                }
            }
        }

        // Mark a follow-up as completed
        if ($action === 'complete') {

            $followupId = filter_var(
                $_POST['followup_id'] ?? '',
                FILTER_VALIDATE_INT
            );

            if (!$followupId) {
                $error = "Invalid follow-up.";

            } else {

                $stmt = $conn->prepare("
                    UPDATE followups
                    SET status = 'Completed',
                        completed_at = NOW()
                    WHERE id = ? AND status = 'Pending'
                ");

                $stmt->bind_param("i", $followupId);

                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    $stmt->close();

                    header("Location: followups.php?completed=1");
                    exit;

                } else {
                    $error = "Follow-up could not be updated.";
                    $stmt->close();
                }
            }
        }
    }
}

// Success messages
if (isset($_GET['scheduled'])) {
    $success = "Follow-up scheduled successfully!";
}

if (isset($_GET['completed'])) {
    $success = "Follow-up marked as completed!";
}

// Follow-up statistics
$statsQuery = "
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status = 'Pending'), 0) AS pending,
        COALESCE(SUM(status = 'Completed'), 0) AS completed,
        COALESCE(
            SUM(status = 'Pending' AND followup_date < NOW()),
            0
        ) AS overdue
    FROM followups
";

$statsResult = $conn->query($statsQuery);
$stats = $statsResult ? $statsResult->fetch_assoc() : [];

// Applicants for dropdown
$applicants = $conn->query("
    SELECT id, full_name, mobile
    FROM admissions
    ORDER BY submitted_at DESC
");

// Search follow-ups
$search = trim($_GET['search'] ?? '');
$searchLike = "%" . $search . "%";

$sql = "
    SELECT
        f.id,
        f.admission_id,
        f.followup_date,
        f.notes,
        f.status,
        f.completed_at,
        a.full_name,
        a.mobile,
        a.course_interest
    FROM followups f
    INNER JOIN admissions a ON f.admission_id = a.id
    WHERE (
        a.full_name LIKE ?
        OR a.mobile LIKE ?
        OR f.notes LIKE ?
    )
    ORDER BY
        CASE WHEN f.status = 'Pending' THEN 0 ELSE 1 END,
        f.followup_date ASC
";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "sss",
    $searchLike,
    $searchLike,
    $searchLike
);

$stmt->execute();
$followups = $stmt->get_result();

$adminName = $_SESSION['admin_name'] ?? 'Administrator';
$activePage = 'followups';

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Follow-ups | TradeBeat Admin</title>

<link rel="stylesheet" href="assets/admin.css">

<style>

/* FOLLOW-UP PAGE */

.admin-main {
    min-width: 0;
    padding: 30px 34px;
}

.followups-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 18px;

    padding-bottom: 23px;
    margin-bottom: 26px;

    border-bottom: 1px solid #292929;
}

.followups-heading h1 {
    margin: 0;
    font-size: 28px;
    font-weight: 700;
    letter-spacing: -0.5px;
}

.followups-heading p {
    margin: 8px 0 0;
    color: #999;
    font-size: 14px;
}

.followups-welcome {
    color: #999;
    font-size: 13px;
}

.followups-welcome strong {
    color: #f0d27d;
}

/* ALERTS */

.followups-alert {
    padding: 13px 16px;
    margin-bottom: 18px;
    border-radius: 8px;
    font-size: 13px;
}

.followups-alert.success {
    background: #173c2a;
    color: #a9edbd;
    border: 1px solid #285c3b;
}

.followups-alert.error {
    background: #432020;
    color: #ffaaaa;
    border: 1px solid #6b3333;
}

/* STATISTICS */

.followups-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 25px;
}

.followup-stat-card {
    background: #151515;
    border: 1px solid #2a2a2a;
    border-radius: 11px;
    padding: 21px 22px;
    min-width: 0;
    transition: border-color 0.2s ease;
}

.followup-stat-card:hover {
    border-color: #665323;
}

.followup-stat-label {
    color: #a4a4a4;
    font-size: 13px;
}

.followup-stat-value {
    display: block;
    margin-top: 12px;
    color: #f0d27d;
    font-size: 31px;
    line-height: 1.2;
    font-weight: 700;
}

/* PANELS */

.followups-panel {
    background: #141414;
    border: 1px solid #2a2a2a;
    border-radius: 12px;
    padding: 23px;
    margin-bottom: 24px;
    min-width: 0;
}

.followups-panel-heading {
    margin-bottom: 21px;
}

.followups-panel-heading h2 {
    margin: 0;
    font-size: 20px;
}

.followups-panel-heading p {
    margin: 7px 0 0;
    color: #999;
    font-size: 13px;
}

/* FORM */

.followup-form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 17px;
}

.followup-field {
    min-width: 0;
}

.followup-field.full {
    grid-column: 1 / -1;
}

.followup-field label {
    display: block;
    margin-bottom: 8px;
    color: #ccc;
    font-size: 13px;
    font-weight: 500;
}

.followup-field input,
.followup-field select,
.followup-field textarea {
    display: block;
    width: 100%;
    min-width: 0;
    padding: 12px 13px;

    background: #0b0b0b;
    border: 1px solid #383838;
    border-radius: 7px;

    color: #fff;
    font-family: inherit;
    font-size: 13px;
    outline: none;
}

.followup-field input:focus,
.followup-field select:focus,
.followup-field textarea:focus {
    border-color: #d4af37;
}

.followup-field textarea {
    min-height: 100px;
    resize: vertical;
}

.followup-field input::placeholder,
.followup-field textarea::placeholder {
    color: #777;
}

/* BUTTONS */

.followup-primary {
    display: inline-flex;
    align-items: center;
    justify-content: center;

    min-height: 42px;
    padding: 0 18px;

    background: #d4af37;
    color: #111;

    border: none;
    border-radius: 7px;

    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.2s ease;
}

.followup-primary:hover {
    background: #f0d27d;
}

.followup-complete {
    min-height: 33px;
    padding: 0 11px;

    background: #173c2a;
    color: #a9edbd;

    border: none;
    border-radius: 6px;

    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
}

.followup-complete:hover {
    background: #245638;
}

/* LIST HEADER AND SEARCH */

.followups-list-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 20px;
}

.followups-search {
    display: flex;
    align-items: center;
    gap: 8px;
    width: min(100%, 410px);
}

.followups-search input {
    flex: 1;
    min-width: 0;
    height: 42px;
    padding: 0 13px;

    background: #0b0b0b;
    border: 1px solid #383838;
    border-radius: 7px;

    color: white;
    font-size: 13px;
    outline: none;
}

.followups-search input:focus {
    border-color: #d4af37;
}

.followups-search button {
    height: 42px;
    padding: 0 16px;
    background: #d4af37;
    color: #111;
    border: none;
    border-radius: 7px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}

.followups-clear {
    color: #d4af37;
    font-size: 12px;
    text-decoration: none;
    white-space: nowrap;
}

/* TABLE */

.followups-table-wrap {
    width: 100%;
    overflow-x: auto;
    border-top: 1px solid #292929;
    padding-top: 18px;
}

.followups-table {
    width: 100%;
    min-width: 1050px;
    border-collapse: collapse;
}

.followups-table th {
    padding: 14px 12px;
    text-align: left;
    background: #202020;
    color: #e9c969;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.followups-table th:first-child {
    border-radius: 6px 0 0 6px;
}

.followups-table th:last-child {
    border-radius: 0 6px 6px 0;
}

.followups-table td {
    padding: 16px 12px;
    border-bottom: 1px solid #292929;
    color: #dedede;
    font-size: 13px;
    vertical-align: middle;
}

.followups-table tbody tr:hover {
    background: #191919;
}

.followups-table tbody tr:last-child td {
    border-bottom: none;
}

/* APPLICANT */

.followup-applicant-name {
    display: block;
    color: #fff;
    font-weight: 700;
}

.followup-applicant-mobile {
    display: block;
    margin-top: 4px;
    color: #999;
    font-size: 11px;
}

.followup-course {
    max-width: 170px;
    line-height: 1.5;
}

.followup-notes {
    max-width: 220px;
    line-height: 1.5;
    color: #aaa;
    overflow-wrap: anywhere;
}

/* STATUS */

.followup-status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}

.followup-status.pending {
    background: #3c3218;
    color: #f0d27d;
}

.followup-status.overdue {
    background: #432020;
    color: #ffaaaa;
}

.followup-status.completed {
    background: #173c2a;
    color: #a9edbd;
}

/* ACTIONS */

.followup-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
    white-space: nowrap;
}

.followup-action {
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

.followup-call {
    background: #1d3047;
    color: #b9d8ff;
}

.followup-whatsapp {
    background: #173c2a;
    color: #a9edbd;
}

.followup-action:hover {
    filter: brightness(1.2);
}

.followup-complete-form {
    display: inline-flex;
}

/* EMPTY STATE */

.followups-empty {
    padding: 45px 20px !important;
    text-align: center;
    color: #999 !important;
}

/* FOOTER */

.followups-footer {
    padding: 20px 0 5px;
    text-align: center;
    color: #777;
    font-size: 12px;
}

/* RESPONSIVE */

@media(max-width: 1150px) {
    .admin-main {
        padding: 25px 22px;
    }

    .followups-stats {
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

    .followups-heading h1 {
        font-size: 23px;
    }

    .followups-welcome {
        display: none;
    }

    .followups-panel {
        padding: 17px;
    }

    .followups-search {
        width: 100%;
    }
}

@media(max-width: 500px) {

    .admin-main {
        padding: 14px;
    }

    .followups-stats {
        gap: 9px;
    }

    .followup-stat-card {
        padding: 15px;
    }

    .followup-stat-label {
        font-size: 11px;
    }

    .followup-stat-value {
        font-size: 25px;
    }

    .followups-heading h1 {
        font-size: 21px;
    }

    .followups-panel {
        padding: 13px;
    }

    .followup-form-grid {
        grid-template-columns: 1fr;
    }

    .followup-field.full {
        grid-column: auto;
    }

    .followups-search button {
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

        <!-- PAGE HEADER -->

        <header class="followups-header">

            <div class="followups-heading">

                <h1>
                    Follow-up <span class="admin-gold">Management</span>
                </h1>

                <p>
                    Schedule callbacks and manage applicant conversations.
                </p>

            </div>

            <div class="followups-welcome">
                Welcome,
                <strong><?= e($adminName) ?></strong>
            </div>

        </header>

        <!-- ALERTS -->

        <?php if ($success): ?>

            <div class="followups-alert success">
                <?= e($success) ?>
            </div>

        <?php endif; ?>

        <?php if ($error): ?>

            <div class="followups-alert error">
                <?= e($error) ?>
            </div>

        <?php endif; ?>

        <!-- STATISTICS -->

        <section class="followups-stats">

            <div class="followup-stat-card">

                <div class="followup-stat-label">
                    Total Follow-ups
                </div>

                <span class="followup-stat-value">
                    <?= (int)($stats['total'] ?? 0) ?>
                </span>

            </div>

            <div class="followup-stat-card">

                <div class="followup-stat-label">
                    Pending
                </div>

                <span class="followup-stat-value">
                    <?= (int)($stats['pending'] ?? 0) ?>
                </span>

            </div>

            <div class="followup-stat-card">

                <div class="followup-stat-label">
                    Overdue
                </div>

                <span class="followup-stat-value">
                    <?= (int)($stats['overdue'] ?? 0) ?>
                </span>

            </div>

            <div class="followup-stat-card">

                <div class="followup-stat-label">
                    Completed
                </div>

                <span class="followup-stat-value">
                    <?= (int)($stats['completed'] ?? 0) ?>
                </span>

            </div>

        </section>

        <!-- SCHEDULE NEW FOLLOW-UP -->

        <section class="followups-panel">

            <div class="followups-panel-heading">

                <h2>
                    + Schedule New Follow-up
                </h2>

                <p>
                    Choose an applicant and set a callback date and time.
                </p>

            </div>

            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($csrfToken) ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="schedule"
                >

                <div class="followup-form-grid">

                    <div class="followup-field">

                        <label for="admission_id">
                            Select Applicant *
                        </label>

                        <select
                            name="admission_id"
                            id="admission_id"
                            required
                        >

                            <option value="">
                                Choose an applicant
                            </option>

                            <?php if ($applicants): ?>

                                <?php while ($person = $applicants->fetch_assoc()): ?>

                                    <option value="<?= (int)$person['id'] ?>">
                                        <?= e($person['full_name']) ?>
                                        - <?= e($person['mobile']) ?>
                                    </option>

                                <?php endwhile; ?>

                            <?php endif; ?>

                        </select>

                    </div>

                    <div class="followup-field">

                        <label for="followup_date">
                            Follow-up Date &amp; Time *
                        </label>

                        <input
                            type="datetime-local"
                            name="followup_date"
                            id="followup_date"
                            min="<?= date('Y-m-d\TH:i') ?>"
                            required
                        >

                    </div>

                    <div class="followup-field full">

                        <label for="notes">
                            Notes / Reason for Follow-up
                        </label>

                        <textarea
                            name="notes"
                            id="notes"
                            maxlength="5000"
                            placeholder="Example: Call to discuss course details and batch availability..."
                        ></textarea>

                    </div>

                </div>

                <button type="submit" class="followup-primary">
                    Schedule Follow-up
                </button>

            </form>

        </section>

        <!-- FOLLOW-UP LIST -->

        <section class="followups-panel">

            <div class="followups-list-header">

                <div class="followups-panel-heading" style="margin:0;">

                    <h2>
                        All <span class="admin-gold">Follow-ups</span>
                    </h2>

                    <p>
                        View pending, overdue and completed callbacks.
                    </p>

                </div>

                <!-- SEARCH -->

                <form method="GET" class="followups-search">

                    <input
                        type="text"
                        name="search"
                        value="<?= e($search) ?>"
                        placeholder="Search student, mobile or notes..."
                    >

                    <button type="submit">
                        Search
                    </button>

                    <?php if ($search !== ''): ?>

                        <a
                            href="followups.php"
                            class="followups-clear"
                        >
                            Clear
                        </a>

                    <?php endif; ?>

                </form>

            </div>

            <!-- TABLE -->

            <div class="followups-table-wrap">

                <table class="followups-table">

                    <thead>

                        <tr>
                            <th>Applicant</th>
                            <th>Course Interest</th>
                            <th>Follow-up Date</th>
                            <th>Notes</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if ($followups->num_rows > 0): ?>

                        <?php while ($item = $followups->fetch_assoc()): ?>

                            <?php

                            $isOverdue =
                                $item['status'] === 'Pending' &&
                                strtotime($item['followup_date']) < time();

                            $phone = preg_replace(
                                '/\D+/',
                                '',
                                $item['mobile']
                            );

                            $whatsappPhone = $phone;

                            if (strlen($whatsappPhone) === 10) {
                                $whatsappPhone = '91' . $whatsappPhone;
                            }

                            ?>

                            <tr>

                                <td>

                                    <span class="followup-applicant-name">
                                        <?= e($item['full_name']) ?>
                                    </span>

                                    <span class="followup-applicant-mobile">
                                        <?= e($item['mobile']) ?>
                                    </span>

                                </td>

                                <td>

                                    <div class="followup-course">
                                        <?= e($item['course_interest']) ?>
                                    </div>

                                </td>

                                <td>

                                    <?= e(date(
                                        'd M Y, h:i A',
                                        strtotime($item['followup_date'])
                                    )) ?>

                                </td>

                                <td>

                                    <div class="followup-notes">
                                        <?= e($item['notes'] ?: 'No notes added') ?>
                                    </div>

                                </td>

                                <td>

                                    <?php if ($item['status'] === 'Completed'): ?>

                                        <span class="followup-status completed">
                                            Completed
                                        </span>

                                    <?php elseif ($isOverdue): ?>

                                        <span class="followup-status overdue">
                                            Overdue
                                        </span>

                                    <?php else: ?>

                                        <span class="followup-status pending">
                                            Pending
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <div class="followup-actions">

                                        <a
                                            class="followup-action followup-call"
                                            href="tel:<?= e($item['mobile']) ?>"
                                        >
                                            Call
                                        </a>

                                        <a
                                            class="followup-action followup-whatsapp"
                                            href="https://wa.me/<?= e($whatsappPhone) ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            WhatsApp
                                        </a>

                                        <?php if ($item['status'] === 'Pending'): ?>

                                            <form
                                                method="POST"
                                                class="followup-complete-form"
                                                onsubmit="return confirm('Mark this follow-up as completed?');"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= e($csrfToken) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="complete"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="followup_id"
                                                    value="<?= (int)$item['id'] ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="followup-complete"
                                                >
                                                    Mark Done
                                                </button>

                                            </form>

                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="6" class="followups-empty">

                                <?php if ($search !== ''): ?>

                                    No follow-ups match your search.

                                <?php else: ?>

                                    No follow-ups have been scheduled yet.
                                    Schedule your first follow-up above.

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <footer class="followups-footer">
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
