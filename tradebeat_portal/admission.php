
<?php
session_start();

require_once __DIR__ . "/config/db.php";

// Create CSRF token
if (empty($_SESSION['admission_token'])) {
    $_SESSION['admission_token'] = bin2hex(random_bytes(32));
}

$errors = [];
$debugError = '';
$successId = $_SESSION['admission_success'] ?? null;

unset($_SESSION['admission_success']);

$old = [
    'full_name' => '',
    'mobile' => '',
    'email' => '',
    'date_of_birth' => '',
    'city' => '',
    'course_interest' => '',
    'preferred_batch' => '',
    'message' => ''
];

function escape($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Process admission form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach ($old as $key => $value) {
        $old[$key] = trim($_POST[$key] ?? '');
    }

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['admission_token'], $token)
    ) {
        $errors[] = "Your form session expired. Please refresh and try again.";
    }

    // Validate student details
    if ($old['full_name'] === '' || strlen($old['full_name']) > 150) {
        $errors[] = "Please enter your full name.";
    }

    if (!preg_match('/^[0-9+\-\s]{10,16}$/', $old['mobile'])) {
        $errors[] = "Please enter a valid mobile number.";
    }

    if (
        !filter_var($old['email'], FILTER_VALIDATE_EMAIL) ||
        strlen($old['email']) > 150
    ) {
        $errors[] = "Please enter a valid email address.";
    }

    if ($old['city'] === '' || strlen($old['city']) > 100) {
        $errors[] = "Please enter your city.";
    }

    // Provisional course choices; confirm with the owner before launch
    $allowedCourses = [
        "Stock Market Trading",
        "Technical Analysis",
        "Advanced Trading & Strategy",
        "Other / Not Sure Yet"
    ];

    if (!in_array($old['course_interest'], $allowedCourses, true)) {
        $errors[] = "Please select a valid course interest.";
    }

    $allowedBatches = [
        "",
        "Morning",
        "Afternoon",
        "Evening",
        "Flexible"
    ];

    if (!in_array($old['preferred_batch'], $allowedBatches, true)) {
        $errors[] = "Please select a valid batch preference.";
    }

    if (strlen($old['message']) > 2000) {
        $errors[] = "Your message is too long.";
    }

    if ($old['date_of_birth'] !== '') {

        $date = DateTime::createFromFormat(
            'Y-m-d',
            $old['date_of_birth']
        );

        if (
            !$date ||
            $date->format('Y-m-d') !== $old['date_of_birth'] ||
            $old['date_of_birth'] > date('Y-m-d')
        ) {
            $errors[] = "Please enter a valid date of birth.";
        }
    }

    if (!isset($_POST['privacy_consent'])) {
        $errors[] = "Please accept the privacy notice.";
    }

    // Save application when validation succeeds
    if (empty($errors)) {

        try {

            $sql = "INSERT INTO admissions (
                full_name,
                mobile,
                email,
                date_of_birth,
                city,
                course_interest,
                preferred_batch,
                message,
                privacy_consent
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);

            $dob = $old['date_of_birth'] !== ''
                ? $old['date_of_birth']
                : null;

            $batch = $old['preferred_batch'] !== ''
                ? $old['preferred_batch']
                : null;

            $message = $old['message'] !== ''
                ? $old['message']
                : null;

            $consent = 1;

            $stmt->bind_param(
                "ssssssssi",
                $old['full_name'],
                $old['mobile'],
                $old['email'],
                $dob,
                $old['city'],
                $old['course_interest'],
                $batch,
                $message,
                $consent
            );

            $stmt->execute();

            $applicationId = $conn->insert_id;

            $stmt->close();

            // Redirect after successful submission
            $_SESSION['admission_success'] = $applicationId;
            $_SESSION['admission_token'] = bin2hex(random_bytes(32));

            header("Location: admission.php");
            exit;

        } catch (Throwable $e) {

            error_log("TradeBeat admission error: " . $e->getMessage());

            // Show technical details only on local development
            $host = $_SERVER['HTTP_HOST'] ?? '';

            if (
                $host === 'localhost' ||
                str_starts_with($host, 'localhost:')
            ) {
                $debugError = $e->getMessage();
            }

            $errors[] = "We couldn't submit your application. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admission Application | TradeBeat</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #080909;
            color: white;
        }

        .topbar {
            padding: 12px 7%;
            border-bottom: 1px solid #59451d;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .topbar img {
            width: 145px;
            height: 60px;
            object-fit: contain;
        }

        .topbar a {
            color: #f8d879;
            text-decoration: none;
        }

        .page {
            max-width: 900px;
            margin: 45px auto;
            padding: 20px;
        }

        .form-card {
            background: #f5f2eb;
            color: #171717;
            padding: 40px;
            border-radius: 14px;
            border: 1px solid #d4af37;
            box-shadow: 0 15px 50px #00000055;
        }

        .eyebrow {
            color: #a77b18;
            letter-spacing: 4px;
            font-size: 12px;
            font-weight: bold;
            text-align: center;
        }

        h1 {
            font-family: Georgia, serif;
            text-align: center;
            font-size: 40px;
            margin: 14px 0;
        }

        .intro {
            text-align: center;
            color: #666;
            line-height: 1.7;
            margin-bottom: 30px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .field {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .full {
            grid-column: 1 / -1;
        }

        label {
            font-weight: bold;
            font-size: 14px;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 14px;
            border: 1px solid #c9c5bb;
            border-radius: 6px;
            font-size: 14px;
            background: white;
        }

        input:focus,
        select:focus,
        textarea:focus {
            outline: 2px solid #d4af37;
            border-color: #d4af37;
        }

        textarea {
            min-height: 110px;
            resize: vertical;
        }

        .consent {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            margin: 24px 0;
            font-size: 13px;
            line-height: 1.6;
        }

        .consent input {
            width: auto;
            margin-top: 4px;
        }

        button {
            width: 100%;
            padding: 16px;
            border: none;
            border-radius: 7px;
            background: linear-gradient(110deg, #e6b93f, #f8d879);
            color: #17130a;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            filter: brightness(1.06);
        }

        .notice {
            padding: 18px;
            margin-bottom: 24px;
            border-radius: 8px;
            line-height: 1.6;
        }

        .error {
            background: #ffe5e5;
            color: #8b1515;
        }

        .debug {
            background: #fff3cd;
            color: #664d03;
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid #d4af37;
            border-radius: 7px;
            overflow-wrap: anywhere;
        }

        .success {
            background: #e0f5e6;
            color: #145c2c;
            text-align: center;
        }

        .success h2 {
            font-family: Georgia, serif;
            margin-bottom: 12px;
        }

        .success a {
            display: inline-block;
            margin-top: 20px;
            background: #171717;
            color: #f8d879;
            padding: 12px 20px;
            border-radius: 6px;
            text-decoration: none;
        }

        footer {
            text-align: center;
            color: #aaa;
            padding: 25px;
            border-top: 1px solid #40351f;
        }

        footer span {
            color: #f8d879;
        }

        @media(max-width: 600px) {

            .form-grid {
                grid-template-columns: 1fr;
            }

            .full {
                grid-column: auto;
            }

            .form-card {
                padding: 23px;
            }

            h1 {
                font-size: 30px;
            }

            .topbar {
                padding: 10px 4%;
            }

        }

    </style>

</head>

<body>

<header class="topbar">

    <a href="index.php">
        <img src="images/tradebeat-logo.webp.png" alt="TradeBeat Logo">
    </a>

    <a href="index.php">← Back to Home</a>

</header>

<main class="page">

    <div class="form-card">

        <p class="eyebrow">BEGIN YOUR JOURNEY</p>

        <h1>Admission Application</h1>

        <p class="intro">
            Interested in learning with TradeBeat?
            Complete the application form and our team
            can contact you.
        </p>

        <?php if ($successId): ?>

            <div class="notice success">

                <h2>Application Submitted Successfully!</h2>

                <p>Thank you for your interest in TradeBeat.</p>

                <p>
                    Your application reference:
                    <strong>TB-<?php echo (int)$successId; ?></strong>
                </p>

                <p>
                    The TradeBeat team can contact you
                    regarding your application.
                </p>

                <a href="index.php">Return to Homepage</a>

            </div>

        <?php else: ?>

            <?php if (!empty($errors)): ?>

                <div class="notice error">

                    <strong>Please check the following:</strong>

                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo escape($error); ?></li>
                        <?php endforeach; ?>
                    </ul>

                </div>

            <?php endif; ?>

            <?php if ($debugError !== ''): ?>

                <div class="debug">
                    <strong>Local database diagnostic:</strong>
                    <pre><?php echo escape($debugError); ?></pre>
                </div>

            <?php endif; ?>

            <form method="POST" action="admission.php">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo escape($_SESSION['admission_token']); ?>"
                >

                <div class="form-grid">

                    <div class="field">
                        <label for="full_name">Full Name *</label>
                        <input
                            type="text"
                            id="full_name"
                            name="full_name"
                            maxlength="150"
                            required
                            value="<?php echo escape($old['full_name']); ?>"
                        >
                    </div>

                    <div class="field">
                        <label for="mobile">Mobile Number *</label>
                        <input
                            type="tel"
                            id="mobile"
                            name="mobile"
                            maxlength="16"
                            required
                            value="<?php echo escape($old['mobile']); ?>"
                        >
                    </div>

                    <div class="field">
                        <label for="email">Email Address *</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            maxlength="150"
                            required
                            value="<?php echo escape($old['email']); ?>"
                        >
                    </div>

                    <div class="field">
                        <label for="date_of_birth">Date of Birth</label>
                        <input
                            type="date"
                            id="date_of_birth"
                            name="date_of_birth"
                            max="<?php echo date('Y-m-d'); ?>"
                            value="<?php echo escape($old['date_of_birth']); ?>"
                        >
                    </div>

                    <div class="field">
                        <label for="city">City *</label>
                        <input
                            type="text"
                            id="city"
                            name="city"
                            maxlength="100"
                            required
                            value="<?php echo escape($old['city']); ?>"
                        >
                    </div>

                    <div class="field">
                        <label for="course_interest">Course Interest *</label>

                        <select id="course_interest" name="course_interest" required>

                            <option value="">Select your interest</option>

                            <?php
                            $courses = [
                                "Stock Market Trading",
                                "Technical Analysis",
                                "Advanced Trading & Strategy",
                                "Other / Not Sure Yet"
                            ];

                            foreach ($courses as $course):
                            ?>

                                <option
                                    value="<?php echo escape($course); ?>"
                                    <?php echo $old['course_interest'] === $course ? 'selected' : ''; ?>
                                >
                                    <?php echo escape($course); ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="field full">
                        <label for="preferred_batch">
                            Preferred Batch (Optional)
                        </label>

                        <select id="preferred_batch" name="preferred_batch">

                            <option value="">Not decided yet</option>

                            <?php
                            $batches = [
                                "Morning",
                                "Afternoon",
                                "Evening",
                                "Flexible"
                            ];

                            foreach ($batches as $batch):
                            ?>

                                <option
                                    value="<?php echo escape($batch); ?>"
                                    <?php echo $old['preferred_batch'] === $batch ? 'selected' : ''; ?>
                                >
                                    <?php echo escape($batch); ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="field full">
                        <label for="message">
                            Additional Message (Optional)
                        </label>

                        <textarea
                            id="message"
                            name="message"
                            maxlength="2000"
                            placeholder="Tell us if you have any questions..."
                        ><?php echo escape($old['message']); ?></textarea>
                    </div>

                </div>

                <label class="consent">

                    <input
                        type="checkbox"
                        name="privacy_consent"
                        value="1"
                        required
                    >

                    <span>
                        I agree that TradeBeat may use the details
                        I provide to respond to my admission application.
                    </span>

                </label>

                <button type="submit">
                    Submit Admission Application →
                </button>

            </form>

        <?php endif; ?>

    </div>

</main>

<footer>

    © 2026 TradeBeat Trading Institute

    <p><span>Learn. Understand. Trade Smarter.</span></p>

</footer>

</body>
</html>
