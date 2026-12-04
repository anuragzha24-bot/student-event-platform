
<?php
session_start();
require_once __DIR__ . '/config/database.php';

$error = '';
$success = '';
$name = '';
$email = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } elseif (empty($name) || empty($email) || empty($password) || empty($confirm)) {
        $error = 'Please complete all fields.';
    } elseif (mb_strlen($name) > 100 || strlen($email) > 150) {
        $error = 'Name or email is too long.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8 || strlen($password) > 72) {
        $error = 'Password must be between 8 and 72 bytes.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $stmt = $conn->prepare(
                "SELECT user_id FROM users WHERE email = ?"
            );
            $stmt->execute([$email]);

            if ($stmt->fetch()) {
                $error = 'This email is already registered.';
            } else {
                $passwordHash = password_hash(
                    $password, PASSWORD_DEFAULT
                );

                $stmt = $conn->prepare(
                    "INSERT INTO users
                    (name, email, password_hash, role)
                    VALUES (?, ?, ?, 'student')"
                );

                $stmt->execute([
                    $name, $email, $passwordHash
                ]);

                $success = 'Account created successfully!';
                $name = '';
                $email = '';
            }
        } catch (PDOException $e) {
            $error = 'Registration failed. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Register | CampusEvents</title>

    <link rel="stylesheet" href="css/style.css">

    <style>
        body {
            background: #f1f5f9;
            font-family: Arial, sans-serif;
        }

        .register-container {
            max-width: 450px;
            margin: 50px auto;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .register-container h1 {
            color: #142b50;
            text-align: center;
        }

        .register-container p {
            text-align: center;
            margin: 15px 0;
        }

        .register-container label {
            display: block;
            margin: 15px 0 6px;
            font-weight: bold;
        }

        .register-container input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
        }

        .register-container button {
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

        .register-container button:hover {
            background: #1d4ed8;
        }

        .error-message {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            border-radius: 6px;
        }

        .success-message {
            background: #dcfce7;
            color: #166534;
            padding: 12px;
            border-radius: 6px;
        }
    </style>
</head>

<body>

<div class="register-container">

    <h1>CampusEvents</h1>
    <p>Create your student account</p>

    <?php if ($error): ?>
        <div class="error-message">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="success-message">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="register.php">

        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <label for="name">Full Name</label>
        <input type="text" id="name" name="name"
               placeholder="Enter your full name"
               maxlength="100"
               value="<?= htmlspecialchars($name) ?>"
               autocomplete="name" required>

        <label for="email">Email Address</label>
        <input type="email" id="email" name="email"
               placeholder="Enter your email"
               maxlength="150"
               value="<?= htmlspecialchars($email) ?>"
               autocomplete="email" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password"
               placeholder="Minimum 8 characters"
               autocomplete="new-password"
               minlength="8" required>

        <label for="confirm_password">Confirm Password</label>
        <input type="password" id="confirm_password"
               name="confirm_password"
               placeholder="Confirm your password"
               autocomplete="new-password" required>

        <button type="submit">Create Account</button>

    </form>

    <p><a href="index.php">Back to Homepage</a></p>

</div>

</body>
</html>
