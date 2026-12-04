
<?php
session_start();

require_once __DIR__ . "/../config/db.php";

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = "Invalid email or password.";
    } else {

        try {
            $stmt = $conn->prepare(
                "SELECT id, full_name, email, password_hash, role, is_active
                 FROM admins
                 WHERE email = ?
                 LIMIT 1"
            );

            $stmt->bind_param("s", $email);
            $stmt->execute();

            $result = $stmt->get_result();
            $admin = $result->fetch_assoc();

            $stmt->close();

            if (
                $admin &&
                (int)$admin['is_active'] === 1 &&
                password_verify($password, $admin['password_hash'])
            ) {

                session_regenerate_id(true);

                $_SESSION['admin_id'] = (int)$admin['id'];
                $_SESSION['admin_name'] = $admin['full_name'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['admin_role'] = $admin['role'];

                header("Location: dashboard.php");
                exit;

            } else {
                $error = "Invalid email or password.";
            }

        } catch (Throwable $e) {
            error_log("TradeBeat login error: " . $e->getMessage());
            $error = "Login is temporarily unavailable. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Login | TradeBeat</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            font-family: Arial, sans-serif;
            background: #080909;
        }

        .login-card {
            width: 100%;
            max-width: 430px;
            padding: 35px;
            background: #f5f2eb;
            color: #171717;
            border: 1px solid #d4af37;
            border-radius: 14px;
        }

        .logo {
            text-align: center;
            margin-bottom: 20px;
        }

        .logo img {
            width: 150px;
            height: 70px;
            object-fit: contain;
        }

        h1 {
            text-align: center;
            font-family: Georgia, serif;
        }

        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 28px;
        }

        label {
            display: block;
            font-weight: bold;
            margin: 17px 0 8px;
        }

        input {
            width: 100%;
            padding: 14px;
            border: 1px solid #bbb;
            border-radius: 6px;
            font-size: 15px;
        }

        button {
            width: 100%;
            margin-top: 25px;
            padding: 15px;
            border: none;
            border-radius: 7px;
            background: linear-gradient(110deg, #e6b93f, #f8d879);
            color: #17130a;
            font-weight: bold;
            font-size: 16px;
            cursor: pointer;
        }

        .error {
            padding: 12px;
            background: #ffe5e5;
            color: #8b1515;
            border-radius: 6px;
            margin-bottom: 15px;
        }

        .back {
            display: block;
            text-align: center;
            margin-top: 22px;
            color: #8a671a;
            text-decoration: none;
        }
    </style>
</head>

<body>

<div class="login-card">

    <div class="logo">
        <img src="../images/tradebeat-logo.webp.png"
             alt="TradeBeat Logo">
    </div>

    <h1>Admin Login</h1>

    <p class="subtitle">
        Welcome to TradeBeat Admission Management
    </p>

    <?php if ($error !== ''): ?>
        <div class="error">
            <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="login.php">

        <label for="email">Email Address</label>

        <input
            type="email"
            id="email"
            name="email"
            required
            autocomplete="username"
        >

        <label for="password">Password</label>

        <input
            type="password"
            id="password"
            name="password"
            required
            autocomplete="current-password"
        >

        <button type="submit">
            Login to Dashboard →
        </button>

    </form>

    <a href="../index.php" class="back">
        ← Back to TradeBeat Website
    </a>

</div>

</body>
</html>
