
<?php
session_start();

require_once __DIR__ . '/config/database.php';

// Allow organisers only
if (empty($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'organiser') {
    header('Location: login.php');
    exit;
}

// Validate request and CSRF token
if ($_SERVER['REQUEST_METHOD'] !== 'POST' ||
    empty($_SESSION['csrf_token']) ||
    !is_string($_POST['csrf_token'] ?? null) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {

    http_response_code(403);
    exit('Invalid delete request.');
}

// Validate event ID
$eventId = filter_input(
    INPUT_POST,
    'event_id',
    FILTER_VALIDATE_INT
);

if (!$eventId) {
    $eventId = filter_input(
        INPUT_POST,
        'id',
        FILTER_VALIDATE_INT
    );
}

if (!$eventId || $eventId < 1) {
    exit('Invalid event ID.');
}

$organiserId = (int)$_SESSION['user_id'];

try {

    $conn->beginTransaction();

    // Check event ownership
    $stmt = $conn->prepare("
        SELECT event_id
        FROM events
        WHERE event_id = ?
        AND organiser_id = ?
        FOR UPDATE
    ");

    $stmt->execute([$eventId, $organiserId]);

    if (!$stmt->fetchColumn()) {
        throw new DomainException(
            'Event not found or access denied.'
        );
    }

    // Protect existing booking records
    $check = $conn->prepare("
        SELECT COUNT(*)
        FROM bookings
        WHERE event_id = ?
    ");

    $check->execute([$eventId]);

    if ((int)$check->fetchColumn() > 0) {
        throw new DomainException(
            'Cannot delete an event with existing booking records.'
        );
    }

    // Delete the event
    $delete = $conn->prepare("
        DELETE FROM events
        WHERE event_id = ?
        AND organiser_id = ?
    ");

    $delete->execute([$eventId, $organiserId]);

    $conn->commit();

    $_SESSION['event_success'] =
        'Event deleted successfully!';

} catch (DomainException $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    $_SESSION['event_error'] = $e->getMessage();

} catch (Throwable $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log($e->getMessage());

    $_SESSION['event_error'] =
        'Unable to delete event. Please try again.';
}

header('Location: organiser-dashboard.php');
exit;
