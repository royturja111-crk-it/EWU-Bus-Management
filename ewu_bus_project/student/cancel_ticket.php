
<?php

require_once __DIR__ . '/student_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: my_tickets.php");
    exit();
}

$booking_id = (int)($_POST['booking_id'] ?? 0);
$student_id = (int)$_SESSION['student_id'];

if ($booking_id <= 0) {
    $_SESSION['ticket_message'] = "Invalid booking ID.";
    header("Location: my_tickets.php");
    exit();
}

$stmt = $conn->prepare(
    "UPDATE booking
     SET booking_status = 'Cancelled'
     WHERE booking_id = ?
     AND student_id = ?
     AND (
         booking_status IS NULL
         OR booking_status <> 'Cancelled'
     )"
);

$stmt->bind_param("ii", $booking_id, $student_id);
$stmt->execute();

if ($stmt->affected_rows > 0) {

    $_SESSION['ticket_message'] =
        "Ticket cancelled successfully.";

} else {

    $_SESSION['ticket_message'] =
        "Ticket not found or already cancelled.";

}

$stmt->close();

header("Location: my_tickets.php");
exit();

?>
