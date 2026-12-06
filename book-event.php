
<?php
session_start();
require_once __DIR__ . '/config/database.php';

// Only logged-in students can book events
if (empty($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'student') {
    header('Location: login.php');
    exit;
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: events.php');
    exit;
}

// Validate security token
$token = $_POST['csrf_token'] ?? '';

if (empty($_SESSION['csrf_token']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)) {
    http_response_code(403);
    exit('Invalid request. Please try again.');
}

$userId = (int) $_SESSION['user_id'];

$eventId = filter_input(
    INPUT_POST,
    'event_id',
    FILTER_VALIDATE_INT
);

if (!$eventId || $eventId < 1) {
    $_SESSION['booking_error'] = 'Invalid event.';
    header('Location: events.php');
    exit;
}

try {
    $conn->beginTransaction();

    // Lock event to prevent simultaneous overbooking
    $stmt = $conn->prepare(
        "SELECT event_id, capacity,
        (TIMESTAMP(event_date, event_time) > NOW()) AS is_upcoming
        FROM events
        WHERE event_id = ?
        FOR UPDATE"
    );

    $stmt->execute([$eventId]);
    $event = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$event) {
        throw new DomainException('Event not found.');
    }

    if (!$event['is_upcoming']) {
        throw new DomainException(
            'This event is no longer available.'
        );
    }

    // Check existing booking
    $stmt = $conn->prepare(
        "SELECT booking_id, status
        FROM bookings
        WHERE user_id = ? AND event_id = ?"
    );

    $stmt->execute([$userId, $eventId]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($booking && $booking['status'] === 'confirmed') {
        throw new DomainException(
            'You have already booked this event.'
        );
    }

    // Check available capacity
    $stmt = $conn->prepare(
        "SELECT COUNT(*) FROM bookings
        WHERE event_id = ?
        AND status = 'confirmed'"
    );

    $stmt->execute([$eventId]);
    $totalBookings = (int) $stmt->fetchColumn();

    if ($totalBookings >= (int) $event['capacity']) {
        throw new DomainException(
            'Sorry, this event is fully booked.'
        );
    }

    // Reactivate cancelled booking
    if ($booking) {
        $stmt = $conn->prepare(
            "UPDATE bookings
            SET status = 'confirmed',
            booking_date = CURRENT_TIMESTAMP
            WHERE booking_id = ?"
        );

        $stmt->execute([$booking['booking_id']]);

    } else {

        // Create new booking
        $stmt = $conn->prepare(
            "INSERT INTO bookings
            (user_id, event_id, status)
            VALUES (?, ?, 'confirmed')"
        );

        $stmt->execute([$userId, $eventId]);
    }

    $conn->commit();

    $_SESSION['booking_success'] =
        'Event booked successfully!';

} catch (DomainException $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    $_SESSION['booking_error'] = $e->getMessage();

} catch (Throwable $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log($e->getMessage());

    $_SESSION['booking_error'] =
        'Booking failed. Please try again.';
}

header('Location: events.php');
exit;
