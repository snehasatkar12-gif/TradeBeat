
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
$searchLike = "%" . $search . "%";

// Student statistics: confirmed admissions only
$statsQuery = "
    SELECT
        COUNT(*) AS total_students,
        COUNT(DISTINCT course_interest) AS total_courses,
        COUNT(DATE(submitted_at)) AS total_admissions
    FROM admissions
    WHERE status = 'Admission Confirmed'
";

$statsResult = $conn->query($statsQuery);
$stats = $statsResult ? $statsResult->fetch_assoc() : [];

// Get confirmed students
$stmt = $conn->prepare("
    SELECT
        id,
        full_name,
        mobile,
        email,
        city,
        course_interest,
        preferred_batch,
        submitted_at
    FROM admissions
    WHERE status = 'Admission Confirmed'
      AND (
          full_name LIKE ?
          OR mobile LIKE ?
          OR email LIKE ?
          OR city LIKE ?
          OR course_interest LIKE ?
      )
    ORDER BY submitted_at DESC
");

$stmt->bind_param(
    "sssss",
    $searchLike,
    $searchLike,
    $searchLike,
    $searchLike,
    $searchLike
);

$stmt->execute();
$students = $stmt->get_result();

$adminName = $_SESSION['admin_name'] ?? 'Administrator';
$activePage = 'students';

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Students | TradeBeat Admin</title>

<link rel="stylesheet" href="assets/admin.css">

<style>

/* STUDENTS PAGE */

.admin-main {
    min-width: 0;
    padding: 30px 34px;
}

/* HEADER */

.students-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 18px;

    padding-bottom: 23px;
    margin-bottom: 26px;

    border-bottom: 1px solid #292929;
}

.students-heading h1 {
    margin: 0;
    font-size: 28px;
    font-weight: 700;
    letter-spacing: -0.5px;
}

.students-heading p {
    margin: 8px 0 0;
    color: #999;
    font-size: 14px;
}

.students-welcome {
    color: #999;
    font-size: 13px;
}

.students-welcome strong {
    color: #f0d27d;
}

/* STATISTICS */

.students-stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 25px;
}

.student-stat-card {
    background: #151515;
    border: 1px solid #2a2a2a;
    border-radius: 11px;
    padding: 21px 22px;
    min-width: 0;
    transition: border-color 0.2s ease;
}

.student-stat-card:hover {
    border-color: #665323;
}

.student-stat-label {
    color: #a4a4a4;
    font-size: 13px;
    font-weight: 500;
}

.student-stat-value {
    display: block;
    margin-top: 12px;
    color: #f0d27d;
    font-size: 31px;
    line-height: 1.2;
    font-weight: 700;
}

/* MAIN PANEL */

.students-panel {
    background: #141414;
    border: 1px solid #2a2a2a;
    border-radius: 12px;
    padding: 23px;
    min-width: 0;
}

.students-panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 18px;
    margin-bottom: 22px;
}

.students-panel-heading h2 {
    margin: 0;
    font-size: 20px;
}

.students-panel-heading p {
    margin: 7px 0 0;
    color: #999;
    font-size: 13px;
}

/* SEARCH */

.students-search {
    display: flex;
    align-items: center;
    gap: 8px;
    width: min(100%, 430px);
}

.students-search input {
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

.students-search input:focus {
    border-color: #d4af37;
}

.students-search input::placeholder {
    color: #777;
}

.students-search button {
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

.students-search button:hover {
    background: #f0d27d;
}

.students-clear {
    color: #d4af37;
    font-size: 12px;
    text-decoration: none;
    white-space: nowrap;
}

/* TABLE */

.students-table-wrap {
    width: 100%;
    overflow-x: auto;
    border-top: 1px solid #292929;
    padding-top: 18px;
}

.students-table {
    width: 100%;
    min-width: 1050px;
    border-collapse: collapse;
}

.students-table th {
    padding: 14px 12px;
    text-align: left;
    background: #202020;
    color: #e9c969;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.students-table th:first-child {
    border-radius: 6px 0 0 6px;
}

.students-table th:last-child {
    border-radius: 0 6px 6px 0;
}

.students-table td {
    padding: 16px 12px;
    border-bottom: 1px solid #292929;
    color: #dedede;
    font-size: 13px;
    vertical-align: middle;
}

.students-table tbody tr:hover {
    background: #191919;
}

.students-table tbody tr:last-child td {
    border-bottom: none;
}

/* STUDENT DETAILS */

.student-name {
    display: block;
    color: #fff;
    font-weight: 700;
}

.student-id {
    display: block;
    margin-top: 4px;
    color: #c6a747;
    font-size: 11px;
}

.student-contact {
    white-space: nowrap;
}

.student-email {
    display: block;
    margin-top: 4px;
    color: #999;
    font-size: 11px;
}

.student-course {
    max-width: 180px;
    line-height: 1.5;
}

.student-city,
.student-batch {
    white-space: nowrap;
}

/* ADMISSION STATUS */

.student-status {
    display: inline-block;
    padding: 6px 10px;
    background: #173c2a;
    color: #a9edbd;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}

/* ACTIONS */

.student-actions {
    display: flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
}

.student-action {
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

.student-view {
    color: #f0d27d;
    background: #292315;
    border: 1px solid #594a25;
}

.student-call {
    color: #b9d8ff;
    background: #1d3047;
}

.student-whatsapp {
    color: #a9edbd;
    background: #173c2a;
}

.student-action:hover {
    filter: brightness(1.2);
}

/* EMPTY STATE */

.students-empty {
    text-align: center;
    padding: 45px 20px !important;
    color: #999 !important;
    line-height: 1.7;
}

/* FOOTER */

.students-footer {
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

    .students-stats {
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

    .students-heading h1 {
        font-size: 23px;
    }

    .students-welcome {
        display: none;
    }

    .students-panel {
        padding: 17px;
    }

    .students-search {
        width: 100%;
    }
}

@media(max-width: 500px) {

    .admin-main {
        padding: 14px;
    }

    .students-stats {
        gap: 9px;
    }

    .student-stat-card {
        padding: 15px;
    }

    .student-stat-label {
        font-size: 11px;
    }

    .student-stat-value {
        font-size: 25px;
    }

    .students-heading h1 {
        font-size: 21px;
    }

    .students-panel {
        padding: 13px;
    }

    .students-panel-heading h2 {
        font-size: 18px;
    }

    .students-search button {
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

        <header class="students-header">

            <div class="students-heading">

                <h1>
                    Student <span class="admin-gold">Management</span>
                </h1>

                <p>
                    View and manage confirmed TradeBeat students.
                </p>

            </div>

            <div class="students-welcome">
                Welcome,
                <strong><?= e($adminName) ?></strong>
            </div>

        </header>

        <!-- STATISTICS -->

        <section class="students-stats">

            <div class="student-stat-card">

                <div class="student-stat-label">
                    Total Confirmed Students
                </div>

                <span class="student-stat-value">
                    <?= (int)($stats['total_students'] ?? 0) ?>
                </span>

            </div>

            <div class="student-stat-card">

                <div class="student-stat-label">
                    Course Interests
                </div>

                <span class="student-stat-value">
                    <?= (int)($stats['total_courses'] ?? 0) ?>
                </span>

            </div>

            <div class="student-stat-card">

                <div class="student-stat-label">
                    Confirmed Admission Records
                </div>

                <span class="student-stat-value">
                    <?= (int)($stats['total_admissions'] ?? 0) ?>
                </span>

            </div>

        </section>

        <!-- STUDENTS LIST -->

        <section class="students-panel">

            <div class="students-panel-header">

                <div class="students-panel-heading">

                    <h2>
                        Confirmed <span class="admin-gold">Students</span>
                    </h2>

                    <p>
                        Search and view students with confirmed admissions.
                    </p>

                </div>

                <!-- SEARCH -->

                <form method="GET" class="students-search">

                    <input
                        type="text"
                        name="search"
                        value="<?= e($search) ?>"
                        placeholder="Search name, mobile, email, city or course..."
                    >

                    <button type="submit">
                        Search
                    </button>

                    <?php if ($search !== ''): ?>

                        <a
                            href="students.php"
                            class="students-clear"
                        >
                            Clear
                        </a>

                    <?php endif; ?>

                </form>

            </div>

            <!-- TABLE -->

            <div class="students-table-wrap">

                <table class="students-table">

                    <thead>

                        <tr>
                            <th>Student</th>
                            <th>Contact</th>
                            <th>Course Interest</th>
                            <th>City</th>
                            <th>Preferred Batch</th>
                            <th>Admission Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if ($students->num_rows > 0): ?>

                        <?php while ($student = $students->fetch_assoc()): ?>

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

                                    <span class="student-name">
                                        <?= e($student['full_name']) ?>
                                    </span>

                                    <span class="student-id">
                                        Student ID: TB-<?= (int)$student['id'] ?>
                                    </span>

                                </td>

                                <td>

                                    <span class="student-contact">
                                        <?= e($student['mobile']) ?>
                                    </span>

                                    <span class="student-email">
                                        <?= e($student['email'] ?: 'No email') ?>
                                    </span>

                                </td>

                                <td>

                                    <div class="student-course">
                                        <?= e($student['course_interest']) ?>
                                    </div>

                                </td>

                                <td>
                                    <span class="student-city">
                                        <?= e($student['city']) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="student-batch">
                                        <?= e($student['preferred_batch']) ?>
                                    </span>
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

                                    <span class="student-status">
                                        Admission Confirmed
                                    </span>

                                </td>

                                <td>

                                    <div class="student-actions">

                                        <a
                                            href="view-application.php?id=<?= (int)$student['id'] ?>"
                                            class="student-action student-view"
                                        >
                                            View
                                        </a>

                                        <a
                                            href="tel:<?= e($student['mobile']) ?>"
                                            class="student-action student-call"
                                        >
                                            Call
                                        </a>

                                        <a
                                            href="https://wa.me/<?= e($whatsappPhone) ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="student-action student-whatsapp"
                                        >
                                            WhatsApp
                                        </a>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="8" class="students-empty">

                                <?php if ($search !== ''): ?>

                                    No confirmed students match your search.

                                <?php else: ?>

                                    No confirmed students found yet.

                                    <br>

                                    Confirm an applicant's admission from the
                                    Applications section to display them here.

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <footer class="students-footer">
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
