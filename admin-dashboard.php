<?php
session_start();

require_once __DIR__ . '/config/database.php';

// Allow only admin users
if (empty($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

// Generate security token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Dashboard statistics
$totalUsers = $conn->query(
    "SELECT COUNT(*) FROM users"
)->fetchColumn();

$totalStudents = $conn->query(
    "SELECT COUNT(*) FROM users WHERE role = 'student'"
)->fetchColumn();

$totalOrganisers = $conn->query(
    "SELECT COUNT(*) FROM users WHERE role = 'organiser'"
)->fetchColumn();

$totalEvents = $conn->query(
    "SELECT COUNT(*) FROM events"
)->fetchColumn();

$totalBookings = $conn->query(
    "SELECT COUNT(*) FROM bookings WHERE status = 'confirmed'"
)->fetchColumn();

// Retrieve registered users
$users = $conn->query(
    "SELECT user_id, name, email, role
     FROM users ORDER BY user_id DESC"
)->fetchAll(PDO::FETCH_ASSOC);

// Retrieve events
$events = $conn->query(
    "SELECT events.event_id, events.title,
            events.event_date, events.location,
            events.capacity, users.name AS organiser
     FROM events
     JOIN users ON events.organiser_id = users.user_id
     ORDER BY events.event_date ASC"
)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | CampusEvents</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #eaf0f5;
            color: #102344;
        }

        nav {
            background: #102344;
            color: white;
            padding: 22px 5%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
        }

        nav h2 {
            margin: 0;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 25px;
        }

        nav a, nav button {
            color: white;
            text-decoration: none;
            background: none;
            border: none;
            font-size: 16px;
            cursor: pointer;
        }

        .container {
            width: 90%;
            max-width: 1400px;
            margin: 45px auto;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }

        .stat-card h2 {
            color: #2563eb;
            font-size: 36px;
            margin-bottom: 0;
        }

        .table-container {
            background: white;
            padding: 20px;
            border-radius: 12px;
            overflow-x: auto;
            margin-bottom: 35px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 16px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }

        th {
            background: #102344;
            color: white;
        }

        .role {
            display: inline-block;
            background: #dbeafe;
            color: #1d4ed8;
            padding: 6px 12px;
            border-radius: 20px;
            text-transform: capitalize;
        }

        footer {
            text-align: center;
            background: #102344;
            color: white;
            padding: 20px;
        }
    </style>
</head>

<body>

<nav>
    <h2>CampusEvents</h2>

    <div class="nav-links">
        <a href="admin-dashboard.php">Dashboard</a>
        <a href="events.php">Events</a>

        <form action="logout.php" method="POST">
            <input type="hidden" name="csrf_token"
                   value="<?= escape($_SESSION['csrf_token']) ?>">
            <button type="submit">Logout</button>
        </form>
    </div>
</nav>

<main class="container">

    <h1>Admin Dashboard</h1>

    <p>
        Welcome, <?= escape($_SESSION['name'] ?? 'Admin') ?>.
        Monitor university events, users and bookings.
    </p>

    <section class="stats">

        <div class="stat-card">
            <p>Total Users</p>
            <h2><?= (int)$totalUsers ?></h2>
        </div>

        <div class="stat-card">
            <p>Total Students</p>
            <h2><?= (int)$totalStudents ?></h2>
        </div>

        <div class="stat-card">
            <p>Total Organisers</p>
            <h2><?= (int)$totalOrganisers ?></h2>
        </div>

        <div class="stat-card">
            <p>Total Events</p>
            <h2><?= (int)$totalEvents ?></h2>
        </div>

        <div class="stat-card">
            <p>Confirmed Bookings</p>
            <h2><?= (int)$totalBookings ?></h2>
        </div>

    </section>

    <h2>Registered Users</h2>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>User ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= (int)$user['user_id'] ?></td>
                        <td><?= escape($user['name']) ?></td>
                        <td><?= escape($user['email']) ?></td>
                        <td>
                            <span class="role">
                                <?= escape($user['role']) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <h2>All University Events</h2>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Event ID</th>
                    <th>Event Name</th>
                    <th>Organiser</th>
                    <th>Date</th>
                    <th>Location</th>
                    <th>Capacity</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($events as $event): ?>
                    <tr>
                        <td><?= (int)$event['event_id'] ?></td>
                        <td><?= escape($event['title']) ?></td>
                        <td><?= escape($event['organiser']) ?></td>
                        <td><?= escape($event['event_date']) ?></td>
                        <td><?= escape($event['location']) ?></td>
                        <td><?= (int)$event['capacity'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</main>

<footer>
    &copy; <?= date('Y') ?> CampusEvents. All rights reserved.
</footer>

</body>
</html>