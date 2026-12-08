<?php
session_start();
require_once __DIR__ . '/config/database.php';

$error = '';
$email = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } elseif (empty($email) || empty($password)) {
        $error = 'Please complete all fields.';
    } else {
        try {
            $stmt = $conn->prepare(
                "SELECT user_id, name, email, password_hash, role
                 FROM users WHERE email = ?"
            );

            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
if ($user && password_verify($password, $user['password_hash'])) {
                if (in_array($user['role'], ['student', 'organiser', 'admin'], true)) {

                    session_regenerate_id(true);

                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['name'] = $user['name'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    if ($user['role'] === 'admin') {
    header('Location: admin-dashboard.php');
} elseif ($user['role'] === 'organiser') {
    header('Location: organiser-dashboard.php');
} else {
    header('Location: student-dashboard.php');
}
                    exit;

                } else {
                    $error = 'This account role is not currently supported.';
                }

            } else {
                $error = 'Invalid email or password.';
            }

        } catch (PDOException $e) {
            $error = 'Login failed. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | CampusEvents</title>

    <link rel="stylesheet" href="css/style.css">

    <style>
        body {
            background: #f1f5f9;
            font-family: Arial, sans-serif;
        }

        .login-container {
            max-width: 450px;
            margin: 70px auto;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        h1 {
            color: #142b50;
            text-align: center;
        }

        .login-container p {
            text-align: center;
            margin: 15px 0;
        }

        label {
            display: block;
            margin: 15px 0 6px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
        }

        button {
            width: 100%;
            padding: 14px;
            margin-top: 20px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            cursor: pointer;
        }

        button:hover {
            background: #1d4ed8;
        }

        .error-message {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            border-radius: 6px;
        }
    </style>
</head>

<body>

<div class="login-container">

    <h1>CampusEvents</h1>
    <p>Login to your student account</p>

    <?php if ($error): ?>
        <div class="error-message">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="login.php">

        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <label for="email">Email Address</label>

        <input type="email" id="email" name="email"
               placeholder="Enter your email"
               value="<?= htmlspecialchars($email) ?>"
               autocomplete="email" required>

        <label for="password">Password</label>

        <input type="password" id="password" name="password"
               placeholder="Enter your password"
               autocomplete="current-password" required>

        <button type="submit">Login</button>

    </form>

    <p>Don't have an account?
        <a href="register.php">Register</a>
    </p>

    <p><a href="index.php">Back to Homepage</a></p>

</div>

</body>
</html>
