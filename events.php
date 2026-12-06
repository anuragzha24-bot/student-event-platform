<?php
session_start();
require_once __DIR__ . '/config/database.php';

$search = trim($_GET['search'] ?? '');
$category = (int) ($_GET['category'] ?? 0);

$categories = $conn->query(
    "SELECT category_id, category_name
     FROM categories
     ORDER BY category_name"
)->fetchAll(PDO::FETCH_ASSOC);

$sql = "SELECT events.*, categories.category_name
        FROM events
        INNER JOIN categories
        ON events.category_id = categories.category_id
        WHERE TIMESTAMP(events.event_date, events.event_time) >= NOW()";

$params = [];

if ($search !== '') {
    $sql .= " AND (events.title LIKE :title
              OR events.description LIKE :description)";
    $params['title'] = '%' . $search . '%';
    $params['description'] = '%' . $search . '%';
}

if ($category > 0) {
    $sql .= " AND events.category_id = :category";
    $params['category'] = $category;
}

$sql .= " ORDER BY events.event_date ASC,
          events.event_time ASC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

function escape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Explore Events | CampusEvents</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #eff4f8;
            color: #14284b;
        }

        .navbar {
            background: #10213e;
            color: white;
            padding: 22px 8%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .logo {
            font-size: 26px;
            font-weight: bold;
        }

        nav {
            display: flex;
            flex-wrap: wrap;
            gap: 22px;
        }

        nav a {
            color: white;
            text-decoration: none;
        }

        .hero {
            background: #14284b;
            color: white;
            text-align: center;
            padding: 50px 20px;
        }

        .hero h1 {
            font-size: 38px;
            margin: 0 0 15px;
        }

        .container {
            max-width: 1150px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .search-form {
            background: white;
            padding: 22px;
            border-radius: 12px;
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px #0000000d;
        }

        input, select {
            padding: 13px;
            border: 1px solid #cccccc;
            border-radius: 6px;
            font-size: 15px;
        }

        input {
            flex: 1;
            min-width: 200px;
        }

        button, .button {
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 6px;
            padding: 13px 22px;
            font-size: 15px;
            cursor: pointer;
            text-decoration: none;
        }

        .button:hover, button:hover {
            background: #1d4ed8;
        }

        .event-grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(min(280px, 100%), 1fr));
            gap: 22px;
        }

        .event-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 15px #0000000d;
            overflow-wrap: anywhere;
        }

        .category {
            background: #dbeafe;
            color: #1d4ed8;
            padding: 7px 12px;
            border-radius: 20px;
            display: inline-block;
            font-size: 13px;
        }

        .event-card h2 {
            font-size: 23px;
        }

        .description {
            color: #555555;
            line-height: 1.6;
        }

        .booking-btn {
            width: 100%;
            margin-top: 15px;
            background: #64748b;
            cursor: not-allowed;
        }

        .empty {
            background: white;
            padding: 40px;
            text-align: center;
            border-radius: 12px;
        }

        footer {
            text-align: center;
            padding: 30px;
            color: #64748b;
        }

        @media (max-width: 600px) {
            .search-form {
                flex-direction: column;
            }

            input, select {
                width: 100%;
                min-width: 0;
            }

            .hero h1 {
                font-size: 28px;
            }
        }
    </style>
</head>

<body>

<header class="navbar">
    <div class="logo">CampusEvents</div>

    <nav aria-label="Main navigation">
        <a href="index.php">Home</a>
        <a href="events.php">Events</a>

        <?php if (isset($_SESSION['user_id'])): ?>
            <?php if (($_SESSION['role'] ?? '') === 'student'): ?>
                <a href="student-dashboard.php">Dashboard</a>
            <?php endif; ?>
            <form action="logout.php" method="POST" style="display:inline; margin:0;">
    <input type="hidden" name="csrf_token"
        value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

    <button type="submit" style="background:none; border:none; color:inherit; font:inherit; cursor:pointer; padding:0;">
        Logout
    </button>
</form>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
        <?php endif; ?>
    </nav>
</header>

<section class="hero">
    <h1>Explore University Events</h1>
    <p>Discover new opportunities and connect with students.</p>
</section>

<main class="container">
<?php if (!empty($_SESSION['booking_success'])): ?>

    <div style="background:#d1fae5; color:#065f46; padding:15px; border-radius:8px; margin-bottom:20px;">

        <?= htmlspecialchars($_SESSION['booking_success']) ?>

    </div>

    <?php unset($_SESSION['booking_success']); ?>

<?php endif; ?>

<?php if (!empty($_SESSION['booking_error'])): ?>

    <div style="background:#fee2e2; color:#991b1b; padding:15px; border-radius:8px; margin-bottom:20px;">

        <?= htmlspecialchars($_SESSION['booking_error']) ?>

    </div>

    <?php unset($_SESSION['booking_error']); ?>

<?php endif; ?>
    <form method="GET" action="events.php"
          class="search-form">

        <input type="search"
               name="search"
               aria-label="Search events"
               placeholder="Search events..."
               value="<?= escape($search) ?>">

        <select name="category" aria-label="Event category">
            <option value="0">All Categories</option>

            <?php foreach ($categories as $item): ?>

                <option value="<?= (int) $item['category_id'] ?>"
                    <?= $category === (int) $item['category_id']
                        ? 'selected' : '' ?>>

                    <?= escape($item['category_name']) ?>

                </option>

            <?php endforeach; ?>
        </select>

        <button type="submit">Search</button>

        <a href="events.php" class="button">Reset</a>

    </form>

    <h2>Upcoming Events (<?= count($events) ?>)</h2>

    <?php if (empty($events)): ?>

        <div class="empty">
            <h2>No events found</h2>
            <p>Try another search or check back later.</p>
        </div>

    <?php else: ?>

        <div class="event-grid">

            <?php foreach ($events as $event): ?>

                <article class="event-card">

                    <span class="category">
                        <?= escape($event['category_name']) ?>
                    </span>

                    <h2><?= escape($event['title']) ?></h2>

                    <p class="description">
                        <?= escape($event['description']) ?>
                    </p>

                    <p>
                        <strong>Date:</strong>
                        <?= date('d M Y',
                            strtotime($event['event_date'])) ?>
                    </p>

                    <p>
                        <strong>Time:</strong>
                        <?= date('H:i',
                            strtotime($event['event_time'])) ?>
                    </p>

                    <p>
                        <strong>Location:</strong>
                        <?= escape($event['location']) ?>
                    </p>

                    <p>
                        <strong>Total Capacity:</strong>
                        <?= (int) $event['capacity'] ?>
                    </p>

                   <?php if (!empty($_SESSION['user_id']) &&
          ($_SESSION['role'] ?? '') === 'student'): ?>

    <form action="book-event.php" method="POST">

        <input type="hidden" name="event_id"
               value="<?= (int) $event['event_id'] ?>">

        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">

        <button type="submit" class="booking-btn">
            Book Now
        </button>

    </form>

<?php else: ?>

    <a href="login.php" class="booking-btn">
        Login to Book
    </a>

<?php endif; ?>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</main>

<footer>
    &copy; <?= date('Y') ?> CampusEvents.
    Designed for students, by students.
</footer>

</body>
</html>