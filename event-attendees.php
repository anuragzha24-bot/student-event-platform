
<?php
session_start();

require_once __DIR__ . '/config/database.php';

// Check organiser authentication
if (empty($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'organiser') {
    header('Location: login.php');
    exit;
}

$organiserId = (int) $_SESSION['user_id'];

$eventId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$eventId || $eventId < 1) {
    header('Location: organiser-dashboard.php');
    exit;
}

function escape($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

try {
    // Check event ownership
    $stmt = $conn->prepare(
        "SELECT event_id, title, event_date,
                event_time, location, capacity
         FROM events
         WHERE event_id = ?
         AND organiser_id = ?"
    );

    $stmt->execute([$eventId, $organiserId]);
    $event = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$event) {
        http_response_code(403);
        exit('Event not found or access denied.');
    }

    // Retrieve event attendees
    $stmt = $conn->prepare(
        "SELECT b.booking_id,
                u.name,
                u.email,
                b.booking_date,
                b.status
         FROM bookings b
         INNER JOIN users u
             ON b.user_id = u.user_id
         WHERE b.event_id = ?
         ORDER BY b.booking_date DESC"
    );

    $stmt->execute([$eventId]);
    $attendees = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $confirmed = 0;
    $cancelled = 0;

    foreach ($attendees as $attendee) {
        if ($attendee['status'] === 'confirmed') {
            $confirmed++;
        } elseif ($attendee['status'] === 'cancelled') {
            $cancelled++;
        }
    }

    $available = max(
        0,
        (int) $event['capacity'] - $confirmed
    );

} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Unable to load event attendees.');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Event Attendees | CampusEvents</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #edf2f7;
            color: #112544;
        }

        header {
            background: #112544;
            color: white;
            padding: 24px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        header h2 {
            margin: 0;
        }

        header a {
            color: white;
            text-decoration: none;
        }

        .container {
            width: 90%;
            max-width: 1250px;
            margin: 40px auto;
        }

        h1 {
            margin-bottom: 10px;
        }

        .event-info {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin: 25px 0;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .stats {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 25px 0;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .stat-card h2 {
            color: #2563eb;
            font-size: 34px;
            margin-bottom: 0;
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
            min-width: 700px;
        }

        th {
            background: #112544;
            color: white;
            text-align: left;
            padding: 16px;
        }

        td {
            padding: 16px;
            border-bottom: 1px solid #e2e8f0;
        }

        .status {
            display: inline-block;
            padding: 8px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
        }

        .confirmed {
            background: #dcfce7;
            color: #166534;
        }

        .cancelled {
            background: #fee2e2;
            color: #991b1b;
        }

        .back-btn {
            display: inline-block;
            background: #2563eb;
            color: white;
            padding: 12px 20px;
            text-decoration: none;
            border-radius: 6px;
            margin-top: 25px;
        }

        .empty {
            text-align: center;
            padding: 35px;
            color: #64748b;
        }
    </style>
</head>

<body>

<header>
    <h2>CampusEvents</h2>

    <a href="organiser-dashboard.php">
        Organiser Dashboard
    </a>
</header>

<main class="container">

    <h1>Event Attendees</h1>

    <p>View and monitor student registrations.</p>

    <section class="event-info">

        <h2><?= escape($event['title']) ?></h2>

        <p>
            <strong>Date:</strong>
            <?= date(
                'd M Y',
                strtotime($event['event_date'])
            ) ?>
        </p>

        <p>
            <strong>Time:</strong>
            <?= escape(substr($event['event_time'], 0, 5)) ?>
        </p>

        <p>
            <strong>Location:</strong>
            <?= escape($event['location']) ?>
        </p>

    </section>

    <section class="stats">

        <div class="stat-card">
            <p>Event Capacity</p>
            <h2><?= (int) $event['capacity'] ?></h2>
        </div>

        <div class="stat-card">
            <p>Confirmed Attendees</p>
            <h2><?= $confirmed ?></h2>
        </div>

        <div class="stat-card">
            <p>Cancelled Bookings</p>
            <h2><?= $cancelled ?></h2>
        </div>

        <div class="stat-card">
            <p>Available Spaces</p>
            <h2><?= $available ?></h2>
        </div>

    </section>

    <h2>Student Booking Records</h2>

    <div class="table-container">

        <?php if (empty($attendees)): ?>

            <p class="empty">
                No students have booked this event yet.
            </p>

        <?php else: ?>

            <table>
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Student Name</th>
                        <th>Email Address</th>
                        <th>Booking Date</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($attendees as $attendee): ?>

                    <tr>

                        <td>
                            #<?= (int) $attendee['booking_id'] ?>
                        </td>

                        <td>
                            <?= escape($attendee['name']) ?>
                        </td>

                        <td>
                            <?= escape($attendee['email']) ?>
                        </td>

                        <td>
                            <?= date(
                                'd M Y, H:i',
                                strtotime($attendee['booking_date'])
                            ) ?>
                        </td>

                        <td>
                            <span class="status <?= 
                                $attendee['status'] === 'confirmed'
                                ? 'confirmed'
                                : 'cancelled'
                            ?>">
                                <?= escape(ucfirst(
                                    $attendee['status']
                                )) ?>
                            </span>
                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>
            </table>

        <?php endif; ?>

    </div>

    <a class="back-btn"
       href="organiser-dashboard.php">
        Back to Dashboard
    </a>

</main>

</body>
</html>
