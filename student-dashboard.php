
<?php
session_start();

if (!isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'student') {

    header('Location: login.php');
    exit;
}

header('Cache-Control: no-store');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Dashboard | CampusEvents</title>

    <link rel="stylesheet" href="css/style.css">

    <style>
        body {
            background: #f1f5f9;
            font-family: Arial, sans-serif;
        }

        .dashboard {
            max-width: 1100px;
            margin: 40px auto;
            padding: 20px;
        }

        .welcome {
            background: #142b50;
            color: white;
            padding: 35px;
            border-radius: 12px;
            margin-bottom: 30px;
        }

        .welcome p {
            margin-top: 15px;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
        }

        .dashboard-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }

        .dashboard-card h2 {
            color: #142b50;
            margin-bottom: 15px;
        }

        .logout-btn {
            background: #dc2626;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }
    </style>
</head>

<body>

<header class="navbar">

    <div class="logo">CampusEvents</div>

    <nav aria-label="Dashboard navigation">
        <a href="index.php">Home</a>
        <a href="student-dashboard.php">Dashboard</a>

        <form method="POST" action="logout.php">
            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <button type="submit" class="logout-btn">
                Logout
            </button>
        </form>
    </nav>

</header>

<main class="dashboard">

    <section class="welcome">

        <h1>Welcome, <?= htmlspecialchars($_SESSION['name']) ?>!</h1>

        <p>You have successfully logged into CampusEvents.</p>

    </section>

    <section class="dashboard-grid">

        <div class="dashboard-card">
            <h2>Explore Events</h2>
            <p>Discover upcoming university events.</p>
            <br>
            <a href="events.php">View Events</a>
        </div>

        <div class="dashboard-card">
            <h2>My Bookings</h2>
            <p>Manage your event registrations.</p>
            <br>
           <a href="my-bookings.php">View My Bookings</a>
        </div>

        <div class="dashboard-card">
            <h2>My Profile</h2>

            <p>Name: <?= htmlspecialchars($_SESSION['name']) ?></p>

            <p>Email: <?= htmlspecialchars($_SESSION['email']) ?></p>

            <p>Role: Student</p>
        </div>

    </section>

</main>

</body>
</html>
