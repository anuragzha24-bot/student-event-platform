<?php
session_start();

require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'student') {
    header('Location: login.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$userId = $_SESSION['user_id'];

$success = $_SESSION['booking_success'] ?? '';
$error = $_SESSION['booking_error'] ?? '';

unset($_SESSION['booking_success']);
unset($_SESSION['booking_error']);

$stmt = $conn->prepare("
    SELECT
        b.booking_id,
        b.booking_date,
        b.status,
        e.title,
        e.event_date,
        e.event_time,
        e.location
    FROM bookings b
    INNER JOIN events e ON b.event_id = e.event_id
    WHERE b.user_id = ?
    ORDER BY e.event_date ASC
");

$stmt->execute([$userId]);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings | CampusEvents</title>
    <link rel="stylesheet" href="css/style.css">

    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #edf2f7;
            color: #102548;
        }

        .booking-nav {
            background: #102548;
            color: white;
            padding: 20px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .booking-nav a {
            color: white;
            text-decoration: none;
            margin-right: 20px;
        }

        .booking-nav form {
            display: inline;
        }

        .logout-btn {
            background: none;
            border: none;
            color: white;
            font: inherit;
            cursor: pointer;
        }

        .booking-container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 20px;
        }

        .booking-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr));
            gap: 24px;
            margin-top: 30px;
        }

        .booking-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.06);
        }

        .booking-card p {
            margin: 12px 0;
        }

        .status {
            display: inline-block;
            padding: 7px 14px;
            border-radius: 20px;
            font-size: 14px;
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

        .cancel-btn {
            background: #dc2626;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            cursor: pointer;
            width: 100%;
            margin-top: 15px;
        }

        .cancel-btn:hover {
            background: #b91c1c;
        }

        .browse-btn {
            display: inline-block;
            background: #2563eb;
            color: white;
            padding: 12px 20px;
            text-decoration: none;
            border-radius: 6px;
            margin-top: 15px;
        }

        .message {
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }

        .success {
            background: #dcfce7;
            color: #166534;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
        }

        .empty-bookings {
            background: white;
            padding: 40px;
            text-align: center;
            border-radius: 12px;
            margin-top: 30px;
        }
    </style>
</head>

<body>

<nav class="booking-nav">
    <h2>CampusEvents</h2>

    <div>
        <a href="index.php">Home</a>
        <a href="events.php">Events</a>
        <a href="student-dashboard.php">Dashboard</a>
        <a href="my-bookings.php">My Bookings</a>

        <form action="logout.php" method="POST">
            <input type="hidden" name="csrf_token"
                value="<?= escape($_SESSION['csrf_token']) ?>">

            <button type="submit" class="logout-btn">
                Logout
            </button>
        </form>
    </div>
</nav>

<main class="booking-container">

    <h1>My Bookings</h1>

    <p>View and manage your university event bookings.</p>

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

    <?php if (empty($bookings)): ?>

        <div class="empty-bookings">
            <h2>No bookings yet</h2>
            <p>You have not booked any events.</p>

            <a href="events.php" class="browse-btn">
                Explore Events
            </a>
        </div>

    <?php else: ?>

        <h2>Total Bookings (<?= count($bookings) ?>)</h2>

        <div class="booking-grid">

            <?php foreach ($bookings as $booking): ?>

                <article class="booking-card">

                    <span class="status <?= $booking['status'] === 'confirmed' ? 'confirmed' : 'cancelled' ?>">
                        <?= escape(ucfirst($booking['status'])) ?>
                    </span>

                    <h2><?= escape($booking['title']) ?></h2>

                    <p>
                        <strong>Booking ID:</strong>
                        #<?= escape($booking['booking_id']) ?>
                    </p>

                    <p>
                        <strong>Date:</strong>
                        <?= date('d M Y', strtotime($booking['event_date'])) ?>
                    </p>

                    <p>
                        <strong>Time:</strong>
                        <?= date('H:i', strtotime($booking['event_time'])) ?>
                    </p>

                    <p>
                        <strong>Location:</strong>
                        <?= escape($booking['location']) ?>
                    </p>

                    <p>
                        <strong>Booked on:</strong>
                        <?= date('d M Y', strtotime($booking['booking_date'])) ?>
                    </p>

                    <?php if ($booking['status'] === 'confirmed'): ?>

                        <form action="cancel-booking.php"
                              method="POST"
                              onsubmit="return confirm('Are you sure you want to cancel this booking?');">

                            <input type="hidden"
                                   name="booking_id"
                                   value="<?= escape($booking['booking_id']) ?>">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= escape($_SESSION['csrf_token']) ?>">

                            <button type="submit" class="cancel-btn">
                                Cancel Booking
                            </button>

                        </form>

                    <?php else: ?>

                        <a href="events.php" class="browse-btn">
                            Explore Events
                        </a>

                    <?php endif; ?>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</main>

</body>
</html>
