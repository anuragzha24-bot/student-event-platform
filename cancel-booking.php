<?php
session_start();

require_once __DIR__ . '/config/database.php';

// Check student authentication
if (empty($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'student') {
    header('Location: login.php');
    exit;
}

// Validate request and CSRF token
if ($_SERVER['REQUEST_METHOD'] !== 'POST' ||
    empty($_SESSION['csrf_token']) ||
    !is_string($_POST['csrf_token'] ?? null) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {

    http_response_code(403);
    exit('Invalid cancellation request.');
}

// Validate booking ID
$bookingId = filter_input(
    INPUT_POST,
    'booking_id',
    FILTER_VALIDATE_INT
);

$userId = $_SESSION['user_id'];

if (!$bookingId || $bookingId < 1) {
    $_SESSION['booking_error'] = 'Invalid booking ID.';
    header('Location: my-bookings.php');
    exit;
}

try {

    // Cancel only bookings belonging to this student
    $stmt = $conn->prepare("
        UPDATE bookings
        SET status = 'cancelled'
        WHERE booking_id = ?
        AND user_id = ?
        AND status = 'confirmed'
    ");

    $stmt->execute([$bookingId, $userId]);

    if ($stmt->rowCount() === 1) {
        $_SESSION['booking_success'] =
            'Booking cancelled successfully!';
    } else {
        $_SESSION['booking_error'] =
            'Booking not found or already cancelled.';
    }

} catch (PDOException $e) {

    error_log($e->getMessage());

    $_SESSION['booking_error'] =
        'Unable to cancel booking. Please try again.';

}

header('Location: my-bookings.php');
exit;
