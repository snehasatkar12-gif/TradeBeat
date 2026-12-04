
<?php
session_start();
require_once __DIR__ . '/config/db.php';

if (empty($_SESSION['enquiry_csrf'])) {
    $_SESSION['enquiry_csrf'] = bin2hex(random_bytes(32));
}

$courses = $conn->query(
    "SELECT id, course_name FROM courses WHERE is_active = 1 ORDER BY course_name"
);

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Submit an Enquiry | TradeBeat</title>

<style>
* { box-sizing: border-box; }

body {
    margin: 0;
    background: #090909;
    color: #f5f5f5;
    font-family: Arial, sans-serif;
}

.container {
    max-width: 750px;
    margin: 45px auto;
    padding: 20px;
}

.header {
    text-align: center;
    margin-bottom: 30px;
}

.header img {
    width: 100px;
    height: 85px;
    object-fit: contain;
}

.header h1 {
    color: #D4AF37;
    letter-spacing: 2px;
}

.header p { color: #aaa; }

.form-card {
    background: #171717;
    border: 1px solid #383838;
    border-radius: 14px;
    padding: 30px;
}

.form-card h2 {
    color: #F0D27D;
    margin-top: 0;
}

label {
    display: block;
    margin: 18px 0 8px;
    font-size: 14px;
}

input, select, textarea {
    width: 100%;
    padding: 13px;
    background: #090909;
    color: white;
    border: 1px solid #444;
    border-radius: 7px;
    font-size: 14px;
}

textarea {
    min-height: 120px;
    resize: vertical;
}

button {
    width: 100%;
    margin-top: 25px;
    padding: 14px;
    background: linear-gradient(90deg, #b98d22, #edcc70);
    color: #111;
    font-weight: bold;
    border: none;
    border-radius: 7px;
    cursor: pointer;
    font-size: 15px;
}

.back {
    display: inline-block;
    margin-top: 20px;
    color: #F0D27D;
    text-decoration: none;
}

.notice {
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 15px;
    background: #12351e;
    color: #9ce6ae;
}

@media(max-width: 600px) {
    .container { margin: 15px auto; padding: 12px; }
    .form-card { padding: 20px; }
}
</style>
</head>

<body>

<div class="container">

    <header class="header">
        <img src="images/tradebeat-logo.webp.png" alt="TradeBeat Logo">
        <h1>TRADEBEAT</h1>
        <p>Learn. Understand. Trade Smarter.</p>
    </header>

    <section class="form-card">

        <h2>Submit an Enquiry</h2>
        <p style="color:#aaa">
            Interested in learning about trading? Send us your enquiry.
            Our team can contact you with further information.
        </p>

        <?php if (isset($_GET['success'])): ?>
            <div class="notice">
                Your enquiry has been submitted successfully!
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="notice" style="background:#421818;color:#ffaaaa">
                Please check your details and try again.
            </div>
        <?php endif; ?>

        <form action="submit-enquiry.php" method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?php echo e($_SESSION['enquiry_csrf']); ?>">

            <label for="full_name">Full Name *</label>
            <input type="text" id="full_name" name="full_name"
                   maxlength="150" required>

            <label for="mobile">Mobile Number *</label>
            <input type="tel" id="mobile" name="mobile"
                   maxlength="15" pattern="[0-9+ -]{10,15}"
                   placeholder="Enter your mobile number" required>

            <label for="email">Email Address</label>
            <input type="email" id="email" name="email"
                   maxlength="150" placeholder="Enter your email">

            <label for="course_id">Course Interested In</label>
            <select id="course_id" name="course_id">
                <option value="">General Enquiry / Not Sure Yet</option>

                <?php if ($courses): ?>
                    <?php while ($course = $courses->fetch_assoc()): ?>
                        <option value="<?php echo (int)$course['id']; ?>">
                            <?php echo e($course['course_name']); ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>

            <label for="message">Your Question / Message *</label>
            <textarea id="message" name="message"
                      maxlength="3000"
                      placeholder="Tell us what you would like to know..."
                      required></textarea>

            <button type="submit">Submit Enquiry</button>

        </form>

        <a href="index.php" class="back">← Back to Homepage</a>

    </section>

</div>

</body>
</html>
