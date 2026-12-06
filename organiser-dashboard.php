
<?php
session_start();

require_once __DIR__ . '/config/database.php';

// Allow organisers only
if (empty($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'organiser') {
    header('Location: login.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$organiserId = $_SESSION['user_id'];

$success = $_SESSION['event_success'] ?? '';
$error = $_SESSION['event_error'] ?? '';

unset($_SESSION['event_success'], $_SESSION['event_error']);

// Retrieve events belonging to this organiser
$stmt = $conn->prepare("
    SELECT e.*,
        (
            SELECT COUNT(*)
            FROM bookings b
            WHERE b.event_id = e.event_id
            AND b.status = 'confirmed'
        ) AS attendees
    FROM events e
    WHERE e.organiser_id = ?
    ORDER BY e.event_date ASC
");

$stmt->execute([$organiserId]);
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalEvents = count($events);
$totalAttendees = array_sum(array_column($events, 'attendees'));
$totalCapacity = array_sum(array_column($events, 'capacity'));

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Organiser Dashboard | CampusEvents</title>

    <link rel="stylesheet" href="css/style.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #edf2f7;
            color: #102548;
        }

        .dashboard-nav {
            background: #102548;
            color: white;
            padding: 20px 5%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
        }

        .dashboard-nav a {
            color: white;
            text-decoration: none;
            margin-right: 20px;
        }

        .dashboard-nav form {
            display: inline;
        }

        .logout-btn {
            background: none;
            color: white;
            border: none;
            font: inherit;
            cursor: pointer;
        }

        .dashboard-container {
            max-width: 1300px;
            margin: 35px auto;
            padding: 20px;
        }

        .welcome {
            margin-bottom: 30px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 35px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.06);
        }

        .stat-card h2 {
            color: #2563eb;
            font-size: 36px;
            margin: 10px 0;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
        }

        .action-btn {
            display: inline-block;
            padding: 10px 15px;
            border-radius: 6px;
            text-decoration: none;
            color: white;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }

        .create-btn {
            background: #2563eb;
        }

        .edit-btn {
            background: #2563eb;
        }

        .attendees-btn {
            background: #047857;
        }

        .delete-btn {
            background: #dc2626;
        }

        .table-container {
            background: white;
            padding: 20px;
            border-radius: 12px;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }

        th, td {
            padding: 16px 12px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }

        th {
            background: #102548;
            color: white;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .actions form {
            margin: 0;
        }

        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
        }

        .success {
            background: #dcfce7;
            color: #166534;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
        }
    </style>
</head>

<body>

<nav class="dashboard-nav">

    <h2>CampusEvents</h2>

    <div>
        <a href="organiser-dashboard.php">Dashboard</a>
        <a href="events.php">Events</a>

        <form action="logout.php" method="POST">

            <input type="hidden" name="csrf_token"
                value="<?= escape($_SESSION['csrf_token']) ?>">

            <button type="submit" class="logout-btn">
                Logout
            </button>

        </form>
    </div>

</nav>

<main class="dashboard-container">

    <section class="welcome">

        <h1>Organiser Dashboard</h1>

        <p>
            Welcome, <?= escape($_SESSION['name'] ?? 'Organiser') ?>.
            Manage your university events and attendees.
        </p>

    </section>

    <?php if ($success !== ''): ?>
        <div class="message success" role="status">
            <?= escape($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="message error" role="alert">
            <?= escape($error) ?>
        </div>
    <?php endif; ?>

    <section class="stats-grid">

        <div class="stat-card">
            <p>Total Events</p>
            <h2><?= $totalEvents ?></h2>
        </div>

        <div class="stat-card">
            <p>Confirmed Bookings</p>
            <h2><?= $totalAttendees ?></h2>
        </div>

        <div class="stat-card">
            <p>Total Event Capacity</p>
            <h2><?= $totalCapacity ?></h2>
        </div>

    </section>

    <section>

        <div class="section-header">

            <h2>Manage My Events</h2>

            <a href="create-event.php"
               class="action-btn create-btn">
                + Create New Event
            </a>

        </div>

        <div class="table-container">

            <?php if (empty($events)): ?>

                <p>You have not created any events yet.</p>

            <?php else: ?>

                <table>

                    <thead>
                        <tr>
                            <th>Event Name</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Location</th>
                            <th>Capacity</th>
                            <th>Attendees</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($events as $event): ?>

                        <tr>

                            <td><?= escape($event['title']) ?></td>

                            <td>
                                <?= date('d M Y', strtotime($event['event_date'])) ?>
                            </td>

                            <td>
                                <?= date('H:i', strtotime($event['event_time'])) ?>
                            </td>

                            <td><?= escape($event['location']) ?></td>

                            <td><?= escape($event['capacity']) ?></td>

                            <td><?= escape($event['attendees']) ?></td>

                            <td>
                                <div class="actions">

                                    <a href="edit-event.php?id=<?= (int)$event['event_id'] ?>"
                                       class="action-btn edit-btn">
                                        Edit
                                    </a>

                                    <a href="event-attendees.php?id=<?= (int)$event['event_id'] ?>"
                                       class="action-btn attendees-btn">
                                        Attendees
                                    </a>

                                    <form action="delete-event.php"
                                          method="POST"
                                          onsubmit="return confirm('Are you sure you want to delete this event?');">

                                        <input type="hidden"
                                               name="event_id"
                                               value="<?= (int)$event['event_id'] ?>">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= escape($_SESSION['csrf_token']) ?>">

                                        <button type="submit"
                                                class="action-btn delete-btn">
                                            Delete
                                        </button>

                                    </form>

                                </div>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            <?php endif; ?>

        </div>

    </section>

</main>

</body>
</html>
