
<?php
session_start();

require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'organiser') {
    header('Location: login.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$organiserId = (int)$_SESSION['user_id'];

$eventId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$eventId) {
    $eventId = filter_input(INPUT_GET, 'event_id', FILTER_VALIDATE_INT);
}

if (!$eventId || $eventId < 1) {
    exit('Invalid event ID.');
}

$stmt = $conn->prepare("
    SELECT * FROM events
    WHERE event_id = ? AND organiser_id = ?
");

$stmt->execute([$eventId, $organiserId]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$event) {
    http_response_code(404);
    exit('Event not found or access denied.');
}

$categories = $conn->query("
    SELECT * FROM categories
    ORDER BY category_id ASC
")->fetchAll(PDO::FETCH_ASSOC);

$error = '';

$title = $event['title'];
$description = $event['description'];
$eventDate = $event['event_date'];
$eventTime = substr($event['event_time'], 0, 5);
$location = $event['location'];
$capacity = $event['capacity'];
$categoryId = $event['category_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!is_string($_POST['csrf_token'] ?? null) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        http_response_code(403);
        exit('Invalid request.');
    }

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $eventDate = $_POST['event_date'] ?? '';
    $eventTime = $_POST['event_time'] ?? '';
    $location = trim($_POST['location'] ?? '');

    $capacity = filter_input(
        INPUT_POST, 'capacity', FILTER_VALIDATE_INT
    );

    $categoryId = filter_input(
        INPUT_POST, 'category_id', FILTER_VALIDATE_INT
    );

    $validCategories = array_map(
        'intval',
        array_column($categories, 'category_id')
    );

    $date = DateTime::createFromFormat('!Y-m-d', $eventDate);

    if ($title === '' ||
        $description === '' ||
        $location === '' ||
        !$date ||
        $date->format('Y-m-d') !== $eventDate ||
        !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $eventTime) ||
        !$capacity ||
        $capacity < 1 ||
        !in_array($categoryId, $validCategories, true)) {

        $error = 'Please complete all fields correctly.';

    } elseif (mb_strlen($title) > 150 ||
              mb_strlen($location) > 200 ||
              mb_strlen($description) > 10000 ||
              $capacity > 100000) {

        $error = 'One or more fields exceed the allowed limit.';

    } elseif (strtotime($eventDate . ' ' . $eventTime) <= time()) {

        $error = 'Event date and time must be in the future.';

    } else {

        try {

            $conn->beginTransaction();

            $lock = $conn->prepare("
                SELECT event_id FROM events
                WHERE event_id = ? AND organiser_id = ?
                FOR UPDATE
            ");

            $lock->execute([$eventId, $organiserId]);

            if (!$lock->fetchColumn()) {
                throw new DomainException('Event not found or access denied.');
            }

            $check = $conn->prepare("
                SELECT COUNT(*) FROM bookings
                WHERE event_id = ?
                AND status = 'confirmed'
            ");

            $check->execute([$eventId]);
            $confirmed = (int)$check->fetchColumn();

            if ($capacity < $confirmed) {
                throw new DomainException(
                    'Capacity cannot be lower than confirmed bookings.'
                );
            }

            $update = $conn->prepare("
                UPDATE events SET
                    title = ?,
                    description = ?,
                    event_date = ?,
                    event_time = ?,
                    location = ?,
                    capacity = ?,
                    category_id = ?
                WHERE event_id = ?
                AND organiser_id = ?
            ");

            $update->execute([
                $title,
                $description,
                $eventDate,
                $eventTime,
                $location,
                $capacity,
                $categoryId,
                $eventId,
                $organiserId
            ]);

            $conn->commit();

            $_SESSION['event_success'] =
                'Event updated successfully!';

            header('Location: organiser-dashboard.php');
            exit;

        } catch (DomainException $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $error = $e->getMessage();

        } catch (Throwable $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            error_log($e->getMessage());
            $error = 'Unable to update event. Please try again.';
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

    <title>Edit Event | CampusEvents</title>

    <link rel="stylesheet" href="css/style.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #edf2f7;
            font-family: Arial, sans-serif;
            color: #102548;
        }

        .event-header {
            background: #102548;
            color: white;
            padding: 25px 5%;
        }

        .event-header a {
            color: white;
            text-decoration: none;
        }

        .form-container {
            max-width: 750px;
            margin: 40px auto;
            background: white;
            padding: 35px;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }

        .form-group {
            margin-top: 20px;
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
        }

        input, textarea, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font: inherit;
        }

        textarea {
            min-height: 120px;
            resize: vertical;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .submit-btn {
            width: 100%;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 6px;
            padding: 14px;
            font-size: 16px;
            cursor: pointer;
            margin-top: 25px;
        }

        .submit-btn:hover {
            background: #1d4ed8;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #2563eb;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 15px;
            border-radius: 6px;
            margin: 20px 0;
        }

        @media (max-width: 600px) {
            .form-container {
                margin: 20px 12px;
                padding: 20px;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }
        }
    </style>
</head>

<body>

<header class="event-header">
    <h2>
        <a href="organiser-dashboard.php">CampusEvents</a>
    </h2>
</header>

<main class="form-container">

    <h1>Edit Event</h1>
    <p>Update your university event details.</p>

    <?php if ($error !== ''): ?>
        <div class="error" role="alert">
            <?= escape($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <input type="hidden"
               name="csrf_token"
               value="<?= escape($_SESSION['csrf_token']) ?>">

        <div class="form-group">
            <label for="title">Event Title</label>
            <input type="text"
                   id="title"
                   name="title"
                   maxlength="150"
                   value="<?= escape($title) ?>"
                   required>
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description"
                      name="description"
                      maxlength="10000"
                      required><?= escape($description) ?></textarea>
        </div>

        <div class="form-group">
            <label for="category_id">Category</label>

            <select id="category_id" name="category_id" required>

                <?php foreach ($categories as $category): ?>

                    <option
                        value="<?= (int)$category['category_id'] ?>"
                        <?= $categoryId == $category['category_id'] ? 'selected' : '' ?>>

                        <?= escape($category['category_name'] ?? $category['name'] ?? ('Category ' . $category['category_id'])) ?>

                    </option>

                <?php endforeach; ?>

            </select>
        </div>

        <div class="form-row">

            <div class="form-group">
                <label for="event_date">Event Date</label>
                <input type="date"
                       id="event_date"
                       name="event_date"
                       min="<?= date('Y-m-d') ?>"
                       value="<?= escape($eventDate) ?>"
                       required>
            </div>

            <div class="form-group">
                <label for="event_time">Event Time</label>
                <input type="time"
                       id="event_time"
                       name="event_time"
                       value="<?= escape($eventTime) ?>"
                       required>
            </div>

        </div>

        <div class="form-group">
            <label for="location">Location</label>
            <input type="text"
                   id="location"
                   name="location"
                   maxlength="200"
                   value="<?= escape($location) ?>"
                   required>
        </div>

        <div class="form-group">
            <label for="capacity">Maximum Capacity</label>
            <input type="number"
                   id="capacity"
                   name="capacity"
                   min="1"
                   max="100000"
                   value="<?= escape($capacity) ?>"
                   required>
        </div>

        <button type="submit" class="submit-btn">
            Update Event
        </button>

        <a href="organiser-dashboard.php" class="back-link">
            Back to Dashboard
        </a>

    </form>

</main>

</body>
</html>
