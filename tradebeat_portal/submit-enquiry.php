
<?php
session_start();
require_once __DIR__ . '/config/db.php';

function redirectError() {
    header("Location: enquiry.php?error=1");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: enquiry.php");
    exit;
}

// Verify form token
if (
    !isset($_POST['csrf_token'], $_SESSION['enquiry_csrf']) ||
    !hash_equals($_SESSION['enquiry_csrf'], $_POST['csrf_token'])
) {
    redirectError();
}

$name = trim($_POST['full_name'] ?? '');
$mobile = trim($_POST['mobile'] ?? '');
$email = trim($_POST['email'] ?? '');
$message = trim($_POST['message'] ?? '');
$courseIdInput = trim($_POST['course_id'] ?? '');

if (
    $name === '' ||
    strlen($name) > 150 ||
    !preg_match('/^[0-9+ -]{10,15}$/', $mobile) ||
    $message === '' ||
    strlen($message) > 3000
) {
    redirectError();
}

if ($email !== '' &&
    (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150)
) {
    redirectError();
}

// Validate selected course
$courseId = null;

if ($courseIdInput !== '') {
    $courseId = filter_var($courseIdInput, FILTER_VALIDATE_INT);

    if (!$courseId || $courseId < 1) {
        redirectError();
    }

    $check = $conn->prepare(
        "SELECT id FROM courses WHERE id = ? AND is_active = 1"
    );

    $check->bind_param("i", $courseId);
    $check->execute();

    $validCourse = $check->get_result()->num_rows > 0;
    $check->close();

    if (!$validCourse) {
        redirectError();
    }
}

// Save enquiry
$stmt = $conn->prepare(
    "INSERT INTO enquiries
    (full_name, mobile, email, course_id, message, status)
    VALUES (?, ?, ?, ?, ?, 'New')"
);

$stmt->bind_param(
    "sssis",
    $name,
    $mobile,
    $email,
    $courseId,
    $message
);

if ($stmt->execute()) {
    $stmt->close();
    unset($_SESSION['enquiry_csrf']);

    header("Location: enquiry.php?success=1");
    exit;
}

$stmt->close();
redirectError();
?>
