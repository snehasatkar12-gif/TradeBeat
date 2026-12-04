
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

// Search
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
    ");
}

$stmt->execute();
$applications = $stmt->get_result();

// Application status styling
function applicationStatusClass($status) {

    $classes = [
        'New' => 'status-new',
        'Contacted' => 'status-contacted',
        'Interested' => 'status-interested',
        'Follow-up Required' => 'status-followup',
        'Admission Confirmed' => 'status-confirmed',
        'Not Interested' => 'status-rejected'
    ];

    return $classes[$status] ?? 'status-new';
}

$adminName = $_SESSION['admin_name'] ?? 'Administrator';
$activePage = 'applications';

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Applications | TradeBeat Admin</title>

<link rel="stylesheet" href="assets/admin.css">

<style>

/* APPLICATIONS PAGE */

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
}

.applications-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;

    padding-bottom: 23px;
    margin-bottom: 26px;

    border-bottom: 1px solid #292929;
}

.applications-heading h1 {
    margin: 0;
    font-size: 28px;
    font-weight: 700;
    letter-spacing: -0.5px;
}

.applications-heading p {
    margin: 8px 0 0;
    color: #999;
    font-size: 14px;
}

.applications-welcome {
    color: #999;
    font-size: 13px;
}

.applications-welcome strong {
    color: #f0d27d;
}

/* PANEL */

.applications-panel {
    background: #141414;
    border: 1px solid #2a2a2a;
    border-radius: 12px;
    padding: 23px;
    min-width: 0;
}

.applications-panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 18px;
    margin-bottom: 22px;
}

.applications-panel-heading h2 {
    margin: 0;
    font-size: 20px;
}

.applications-panel-heading p {
    margin: 7px 0 0;
    color: #999;
    font-size: 13px;
}

/* SEARCH */

.applications-search {
    display: flex;
    align-items: center;
    gap: 8px;
    width: min(100%, 400px);
}

.applications-search input {
    flex: 1;
    min-width: 0;
    height: 42px;
    padding: 0 13px;
    background: #0b0b0b;
    border: 1px solid #373737;
    border-radius: 7px;
    color: white;
    font-size: 13px;
    outline: none;
}

.applications-search input:focus {
    border-color: #d4af37;
}

.applications-search button {
    height: 42px;
    padding: 0 17px;
    border: none;
    border-radius: 7px;
    background: #d4af37;
    color: #111;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
}

.applications-search button:hover {
    background: #f0d27d;
}

.applications-clear {
    color: #d4af37;
    text-decoration: none;
    font-size: 12px;
    white-space: nowrap;
}

/* TABLE */

.applications-table-wrap {
    width: 100%;
    overflow-x: auto;
    border-top: 1px solid #292929;
    padding-top: 18px;
}

.applications-table {
    width: 100%;
    min-width: 950px;
    border-collapse: collapse;
}

.applications-table th {
    padding: 14px 12px;
    text-align: left;
    background: #202020;
    color: #e9c969;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.applications-table th:first-child {
    border-radius: 6px 0 0 6px;
}

.applications-table th:last-child {
    border-radius: 0 6px 6px 0;
}

.applications-table td {
    padding: 16px 12px;
    border-bottom: 1px solid #292929;
    color: #dedede;
    font-size: 13px;
    vertical-align: middle;
}

.applications-table tbody tr:hover {
    background: #191919;
}

.applications-table tbody tr:last-child td {
    border-bottom: none;
}

.application-id {
    color: #c6a747;
    font-weight: 600;
    white-space: nowrap;
}

.application-student-name {
    display: block;
    color: #fff;
    font-weight: 700;
}

.application-email {
    display: block;
    margin-top: 4px;
    color: #999;
    font-size: 11px;
}

.application-mobile {
    white-space: nowrap;
}

.application-course {
    max-width: 190px;
    line-height: 1.5;
}

/* STATUS */

.application-status {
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

/* ACTIONS */

.application-actions {
    display: flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
}

.application-action {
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

.application-view {
    color: #f0d27d;
    background: #292315;
    border: 1px solid #594a25;
}

.application-call {
    color: #b9d8ff;
    background: #1d3047;
}

.application-whatsapp {
    color: #a9edbd;
    background: #173c2a;
}

.application-action:hover {
    filter: brightness(1.2);
}

/* EMPTY STATE */

.applications-empty {
    text-align: center;
    padding: 45px 20px !important;
    color: #999 !important;
}

/* FOOTER */

.applications-footer {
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

    .applications-header {
        align-items: flex-start;
    }

    .applications-heading h1 {
        font-size: 23px;
    }

    .applications-welcome {
        display: none;
    }

    .applications-panel {
        padding: 17px;
    }

    .applications-search {
        width: 100%;
    }
}

@media(max-width: 430px) {

    .admin-main {
        padding: 14px;
    }

    .applications-panel {
        padding: 13px;
    }

    .applications-heading h1 {
        font-size: 21px;
    }

    .applications-panel-heading h2 {
        font-size: 18px;
    }

    .applications-search button {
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

        <header class="applications-header">

            <div class="applications-heading">

                <h1>
                    Student <span class="admin-gold">Applications</span>
                </h1>

                <p>
                    View and manage all admission applications.
                </p>

            </div>

            <div class="applications-welcome">
                Welcome,
                <strong><?= e($adminName) ?></strong>
            </div>

        </header>

        <!-- APPLICATION LIST -->

        <section class="applications-panel">

            <div class="applications-panel-header">

                <div class="applications-panel-heading">

                    <h2>
                        All <span class="admin-gold">Applications</span>
                    </h2>

                    <p>
                        Search and view submitted student applications.
                    </p>

                </div>

                <!-- SEARCH -->

                <form method="GET" class="applications-search">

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

                        <a href="applications.php" class="applications-clear">
                            Clear
                        </a>

                    <?php endif; ?>

                </form>

            </div>

            <!-- TABLE -->

            <div class="applications-table-wrap">

                <table class="applications-table">

                    <thead>

                        <tr>
                            <th>Application ID</th>
                            <th>Student Details</th>
                            <th>Mobile</th>
                            <th>Course Interest</th>
                            <th>Applied On</th>
                            <th>Status</th>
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
                                    <span class="application-id">
                                        TB-<?= (int)$student['id'] ?>
                                    </span>
                                </td>

                                <td>

                                    <span class="application-student-name">
                                        <?= e($student['full_name']) ?>
                                    </span>

                                    <span class="application-email">
                                        <?= e($student['email']) ?>
                                    </span>

                                </td>

                                <td>
                                    <span class="application-mobile">
                                        <?= e($student['mobile']) ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="application-course">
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

                                    <span class="application-status <?= e(applicationStatusClass($student['status'])) ?>">
                                        <?= e($student['status']) ?>
                                    </span>

                                </td>

                                <td>

                                    <div class="application-actions">

                                        <a
                                            href="view-application.php?id=<?= (int)$student['id'] ?>"
                                            class="application-action application-view"
                                        >
                                            View
                                        </a>

                                        <a
                                            href="tel:<?= e($student['mobile']) ?>"
                                            class="application-action application-call"
                                        >
                                            Call
                                        </a>

                                        <a
                                            href="https://wa.me/<?= e($whatsappPhone) ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="application-action application-whatsapp"
                                        >
                                            WhatsApp
                                        </a>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="7" class="applications-empty">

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

        <footer class="applications-footer">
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
