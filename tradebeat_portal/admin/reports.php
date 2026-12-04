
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

// ------------------------------------------------
// 1. APPLICATION STATISTICS
// ------------------------------------------------

$applicationStats = $conn->query("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status = 'New'), 0) AS new_applications,
        COALESCE(SUM(status = 'Contacted'), 0) AS contacted,
        COALESCE(SUM(status = 'Interested'), 0) AS interested,
        COALESCE(SUM(status = 'Follow-up Required'), 0) AS followup_required,
        COALESCE(SUM(status = 'Admission Confirmed'), 0) AS confirmed,
        COALESCE(SUM(status = 'Not Interested'), 0) AS not_interested
    FROM admissions
")->fetch_assoc();

// ------------------------------------------------
// 2. ENQUIRY STATISTICS
// ------------------------------------------------

$enquiryStats = $conn->query("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status = 'New'), 0) AS new_enquiries,
        COALESCE(SUM(status = 'Contacted'), 0) AS contacted,
        COALESCE(SUM(status = 'Resolved'), 0) AS resolved
    FROM enquiries
")->fetch_assoc();

// ------------------------------------------------
// 3. FOLLOW-UP STATISTICS
// ------------------------------------------------

$followupStats = $conn->query("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status = 'Pending'), 0) AS pending,
        COALESCE(SUM(status = 'Completed'), 0) AS completed,
        COALESCE(
            SUM(status = 'Pending' AND followup_date < NOW()),
            0
        ) AS overdue
    FROM followups
")->fetch_assoc();

// ------------------------------------------------
// 4. MONTHLY APPLICATION REPORT - LAST 6 MONTHS
// ------------------------------------------------

$monthlyResult = $conn->query("
    SELECT
        DATE_FORMAT(submitted_at, '%Y-%m') AS month_key,
        COUNT(*) AS total
    FROM admissions
    WHERE submitted_at >= DATE_FORMAT(
        DATE_SUB(CURDATE(), INTERVAL 5 MONTH),
        '%Y-%m-01'
    )
    AND submitted_at < DATE_ADD(
        LAST_DAY(CURDATE()),
        INTERVAL 1 DAY
    )
    GROUP BY DATE_FORMAT(submitted_at, '%Y-%m')
    ORDER BY month_key ASC
");

$monthlyData = [];

while ($row = $monthlyResult->fetch_assoc()) {
    $monthlyData[$row['month_key']] = (int)$row['total'];
}

// Fill months with zero applications
$monthlyLabels = [];
$monthlyValues = [];

for ($i = 5; $i >= 0; $i--) {

    $date = new DateTime('first day of this month');
    $date->modify("-" . $i . " months");

    $key = $date->format('Y-m');
    $label = $date->format('M Y');

    $monthlyLabels[] = $label;
    $monthlyValues[] = $monthlyData[$key] ?? 0;
}

$maxMonthly = max($monthlyValues ?: [0]);

// ------------------------------------------------
// 5. COURSE INTEREST REPORT
// ------------------------------------------------

$courseResult = $conn->query("
    SELECT
        COALESCE(NULLIF(course_interest, ''), 'Not Specified') AS course_name,
        COUNT(*) AS total
    FROM admissions
    GROUP BY course_interest
    ORDER BY total DESC, course_name ASC
");

$courseData = [];

while ($row = $courseResult->fetch_assoc()) {
    $courseData[] = $row;
}

$maxCourse = 0;

foreach ($courseData as $course) {
    $maxCourse = max($maxCourse, (int)$course['total']);
}

// ------------------------------------------------
// 6. APPLICATION STATUS REPORT
// ------------------------------------------------

$statusResult = $conn->query("
    SELECT
        status,
        COUNT(*) AS total
    FROM admissions
    GROUP BY status
    ORDER BY total DESC
");

$statusData = [];

while ($row = $statusResult->fetch_assoc()) {
    $statusData[] = $row;
}

$totalApplications = (int)($applicationStats['total'] ?? 0);

// Current report date
$reportDate = date('d M Y');

$adminName = $_SESSION['admin_name'] ?? 'Administrator';
$activePage = 'reports';

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Reports | TradeBeat Admin</title>

<link rel="stylesheet" href="assets/admin.css">

<style>

/* REPORTS PAGE */

.admin-main {
    min-width: 0;
    padding: 30px 34px;
}

/* HEADER */

.reports-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 18px;

    padding-bottom: 23px;
    margin-bottom: 26px;

    border-bottom: 1px solid #292929;
}

.reports-heading h1 {
    margin: 0;
    font-size: 28px;
    font-weight: 700;
    letter-spacing: -0.5px;
}

.reports-heading p {
    margin: 8px 0 0;
    color: #999;
    font-size: 14px;
}

.reports-meta {
    text-align: right;
    color: #999;
    font-size: 12px;
    line-height: 1.8;
}

.reports-meta strong {
    color: #f0d27d;
}

/* STATISTICS */

.reports-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 25px;
}

.report-stat-card {
    min-width: 0;
    padding: 21px 22px;

    background: #151515;
    border: 1px solid #2a2a2a;
    border-radius: 11px;

    transition: border-color 0.2s ease;
}

.report-stat-card:hover {
    border-color: #665323;
}

.report-stat-label {
    color: #a4a4a4;
    font-size: 13px;
}

.report-stat-value {
    display: block;
    margin-top: 12px;

    color: #f0d27d;
    font-size: 31px;
    line-height: 1.2;
    font-weight: 700;
}

/* REPORT PANELS */

.report-panel {
    min-width: 0;
    padding: 23px;
    margin-bottom: 22px;

    background: #141414;
    border: 1px solid #2a2a2a;
    border-radius: 12px;
}

.report-panel-heading {
    margin-bottom: 22px;
}

.report-panel-heading h2 {
    margin: 0;
    font-size: 20px;
}

.report-panel-heading p {
    margin: 7px 0 0;
    color: #999;
    font-size: 13px;
}

/* TWO COLUMN LAYOUT */

.reports-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
    align-items: stretch;
}

.reports-grid .report-panel {
    margin-bottom: 22px;
}

/* MONTHLY BAR CHART */

.chart-list {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.chart-row {
    display: grid;
    grid-template-columns: 75px minmax(0, 1fr) 30px;
    align-items: center;
    gap: 12px;
}

.chart-label {
    color: #bbb;
    font-size: 12px;
}

.bar-track {
    height: 13px;
    background: #292929;
    border-radius: 20px;
    overflow: hidden;
}

.bar-fill {
    height: 100%;
    background: linear-gradient(90deg, #a98422, #f0d27d);
    border-radius: 20px;
}

.chart-number {
    color: #f0d27d;
    font-weight: 700;
    font-size: 13px;
    text-align: right;
}

/* COURSE BREAKDOWN */

.course-list {
    display: flex;
    flex-direction: column;
    gap: 19px;
}

.course-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 9px;
}

.course-name {
    color: #ddd;
    font-size: 13px;
    overflow-wrap: anywhere;
}

.course-count {
    color: #f0d27d;
    font-size: 13px;
    font-weight: 700;
    white-space: nowrap;
}

.course-bar {
    height: 8px;
    background: #292929;
    border-radius: 20px;
    overflow: hidden;
}

.course-bar-fill {
    height: 100%;
    background: #d4af37;
    border-radius: 20px;
}

/* STATUS TABLE */

.report-table-wrap {
    width: 100%;
    overflow-x: auto;
}

.report-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 450px;
}

.report-table th {
    padding: 14px 12px;
    text-align: left;
    background: #202020;
    color: #e9c969;
    font-size: 12px;
    white-space: nowrap;
}

.report-table th:first-child {
    border-radius: 6px 0 0 6px;
}

.report-table th:last-child {
    border-radius: 0 6px 6px 0;
}

.report-table td {
    padding: 14px 12px;
    border-bottom: 1px solid #292929;
    color: #ddd;
    font-size: 13px;
}

.report-table tbody tr:last-child td {
    border-bottom: none;
}

.status-label {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    background: #292315;
    color: #f0d27d;
    font-size: 11px;
    white-space: nowrap;
}

/* BREAKDOWN CARDS */

.report-breakdown {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
}

.breakdown-item {
    min-width: 0;
    padding: 15px;

    background: #1b1b1b;
    border: 1px solid #303030;
    border-radius: 9px;
}

.breakdown-item p {
    color: #999;
    font-size: 12px;
    line-height: 1.4;
}

.breakdown-item h3 {
    margin-top: 9px;
    color: #f0d27d;
    font-size: 23px;
}

/* EMPTY STATE */

.report-empty {
    padding: 25px;
    text-align: center;
    color: #999;
    font-size: 13px;
}

/* FOOTER */

.reports-footer {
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

    .reports-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .reports-grid {
        grid-template-columns: 1fr;
        gap: 0;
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

    .reports-heading h1 {
        font-size: 23px;
    }

    .reports-meta {
        text-align: left;
    }

    .report-panel {
        padding: 17px;
    }
}

@media(max-width: 500px) {

    .admin-main {
        padding: 14px;
    }

    .reports-stats {
        gap: 9px;
    }

    .report-stat-card {
        padding: 15px;
    }

    .report-stat-label {
        font-size: 11px;
    }

    .report-stat-value {
        font-size: 25px;
    }

    .reports-heading h1 {
        font-size: 21px;
    }

    .report-panel {
        padding: 13px;
    }

    .report-panel-heading h2 {
        font-size: 18px;
    }

    .report-breakdown {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .chart-row {
        grid-template-columns: 60px minmax(0, 1fr) 25px;
        gap: 7px;
    }

    .chart-label {
        font-size: 11px;
    }
}

@media(max-width: 350px) {

    .report-breakdown {
        grid-template-columns: 1fr;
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

        <header class="reports-header">

            <div class="reports-heading">

                <h1>
                    Business <span class="admin-gold">Reports</span>
                </h1>

                <p>
                    Track applications, admissions, enquiries and follow-ups.
                </p>

            </div>

            <div class="reports-meta">
                <div>
                    Report generated:
                    <strong><?= e($reportDate) ?></strong>
                </div>

                <div>
                    Welcome,
                    <strong><?= e($adminName) ?></strong>
                </div>
            </div>

        </header>

        <!-- APPLICATION STATISTICS -->

        <section class="reports-stats">

            <div class="report-stat-card">

                <div class="report-stat-label">
                    Total Applications
                </div>

                <span class="report-stat-value">
                    <?= (int)$applicationStats['total'] ?>
                </span>

            </div>

            <div class="report-stat-card">

                <div class="report-stat-label">
                    Confirmed Admissions
                </div>

                <span class="report-stat-value">
                    <?= (int)$applicationStats['confirmed'] ?>
                </span>

            </div>

            <div class="report-stat-card">

                <div class="report-stat-label">
                    Total Enquiries
                </div>

                <span class="report-stat-value">
                    <?= (int)$enquiryStats['total'] ?>
                </span>

            </div>

            <div class="report-stat-card">

                <div class="report-stat-label">
                    Total Follow-ups
                </div>

                <span class="report-stat-value">
                    <?= (int)$followupStats['total'] ?>
                </span>

            </div>

        </section>

        <!-- MONTHLY AND COURSE REPORTS -->

        <section class="reports-grid">

            <!-- MONTHLY APPLICATIONS -->

            <div class="report-panel">

                <div class="report-panel-heading">

                    <h2>
                        Monthly <span class="admin-gold">Applications</span>
                    </h2>

                    <p>
                        Application records over the last six months.
                    </p>

                </div>

                <div class="chart-list">

                    <?php foreach ($monthlyLabels as $index => $label): ?>

                        <?php

                        $value = $monthlyValues[$index];

                        $width = $maxMonthly > 0
                            ? ($value / $maxMonthly) * 100
                            : 0;

                        ?>

                        <div class="chart-row">

                            <div class="chart-label">
                                <?= e($label) ?>
                            </div>

                            <div class="bar-track">

                                <div
                                    class="bar-fill"
                                    style="width: <?= e($width) ?>%;"
                                ></div>

                            </div>

                            <div class="chart-number">
                                <?= (int)$value ?>
                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

            <!-- COURSE INTEREST -->

            <div class="report-panel">

                <div class="report-panel-heading">

                    <h2>
                        Course Interest <span class="admin-gold">Breakdown</span>
                    </h2>

                    <p>
                        Applications grouped by selected course interest.
                    </p>

                </div>

                <?php if (count($courseData) > 0): ?>

                    <div class="course-list">

                        <?php foreach ($courseData as $course): ?>

                            <?php

                            $courseCount = (int)$course['total'];

                            $width = $maxCourse > 0
                                ? ($courseCount / $maxCourse) * 100
                                : 0;

                            ?>

                            <div>

                                <div class="course-item">

                                    <span class="course-name">
                                        <?= e($course['course_name']) ?>
                                    </span>

                                    <span class="course-count">
                                        <?= $courseCount ?>
                                    </span>

                                </div>

                                <div class="course-bar">

                                    <div
                                        class="course-bar-fill"
                                        style="width: <?= e($width) ?>%;"
                                    ></div>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="report-empty">
                        No course-interest data available yet.
                    </div>

                <?php endif; ?>

            </div>

        </section>

        <!-- APPLICATION STATUS -->

        <section class="report-panel">

            <div class="report-panel-heading">

                <h2>
                    Application Status <span class="admin-gold">Breakdown</span>
                </h2>

                <p>
                    Current status of all submitted applications.
                </p>

            </div>

            <div class="report-table-wrap">

                <table class="report-table">

                    <thead>

                        <tr>
                            <th>Application Status</th>
                            <th>Number of Applications</th>
                            <th>Percentage</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if (count($statusData) > 0): ?>

                            <?php foreach ($statusData as $status): ?>

                                <?php

                                $count = (int)$status['total'];

                                $percentage = $totalApplications > 0
                                    ? round(($count / $totalApplications) * 100, 1)
                                    : 0;

                                ?>

                                <tr>

                                    <td>

                                        <span class="status-label">
                                            <?= e($status['status']) ?>
                                        </span>

                                    </td>

                                    <td>
                                        <?= $count ?>
                                    </td>

                                    <td>
                                        <?= e($percentage) ?>%
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="3" class="report-empty">
                                    No application records available.
                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <!-- ENQUIRY AND FOLLOW-UP BREAKDOWN -->

        <section class="reports-grid">

            <!-- ENQUIRY OVERVIEW -->

            <div class="report-panel">

                <div class="report-panel-heading">

                    <h2>
                        Enquiry <span class="admin-gold">Overview</span>
                    </h2>

                    <p>
                        Current enquiry management statistics.
                    </p>

                </div>

                <div class="report-breakdown">

                    <div class="breakdown-item">

                        <p>New</p>

                        <h3>
                            <?= (int)$enquiryStats['new_enquiries'] ?>
                        </h3>

                    </div>

                    <div class="breakdown-item">

                        <p>Contacted</p>

                        <h3>
                            <?= (int)$enquiryStats['contacted'] ?>
                        </h3>

                    </div>

                    <div class="breakdown-item">

                        <p>Resolved</p>

                        <h3>
                            <?= (int)$enquiryStats['resolved'] ?>
                        </h3>

                    </div>

                </div>

            </div>

            <!-- FOLLOW-UP OVERVIEW -->

            <div class="report-panel">

                <div class="report-panel-heading">

                    <h2>
                        Follow-up <span class="admin-gold">Overview</span>
                    </h2>

                    <p>
                        Current callback management statistics.
                    </p>

                </div>

                <div class="report-breakdown">

                    <div class="breakdown-item">

                        <p>Pending</p>

                        <h3>
                            <?= (int)$followupStats['pending'] ?>
                        </h3>

                    </div>

                    <div class="breakdown-item">

                        <p>Completed</p>

                        <h3>
                            <?= (int)$followupStats['completed'] ?>
                        </h3>

                    </div>

                    <div class="breakdown-item">

                        <p>Overdue</p>

                        <h3>
                            <?= (int)$followupStats['overdue'] ?>
                        </h3>

                    </div>

                </div>

            </div>

        </section>

        <!-- APPLICATION PIPELINE -->

        <section class="report-panel">

            <div class="report-panel-heading">

                <h2>
                    Application <span class="admin-gold">Pipeline</span>
                </h2>

                <p>
                    Overview of application progress.
                </p>

            </div>

            <div class="report-breakdown">

                <div class="breakdown-item">

                    <p>New Applications</p>

                    <h3>
                        <?= (int)$applicationStats['new_applications'] ?>
                    </h3>

                </div>

                <div class="breakdown-item">

                    <p>Contacted</p>

                    <h3>
                        <?= (int)$applicationStats['contacted'] ?>
                    </h3>

                </div>

                <div class="breakdown-item">

                    <p>Interested</p>

                    <h3>
                        <?= (int)$applicationStats['interested'] ?>
                    </h3>

                </div>

                <div class="breakdown-item">

                    <p>Follow-up Required</p>

                    <h3>
                        <?= (int)$applicationStats['followup_required'] ?>
                    </h3>

                </div>

                <div class="breakdown-item">

                    <p>Admission Confirmed</p>

                    <h3>
                        <?= (int)$applicationStats['confirmed'] ?>
                    </h3>

                </div>

                <div class="breakdown-item">

                    <p>Not Interested</p>

                    <h3>
                        <?= (int)$applicationStats['not_interested'] ?>
                    </h3>

                </div>

            </div>

        </section>

        <footer class="reports-footer">
            © <?= date('Y') ?> TradeBeat Trading Institute.
            Admin Reports.
        </footer>

    </main>

</div>

</body>
</html>
