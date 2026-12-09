
<?php
include '../db_connect.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare(
    "SELECT * FROM Booking WHERE booking_id = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$booking = $result->fetch_assoc();

$stmt->close();

if (!$booking) {
    die("Booking Not Found!");
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $status = $_POST['booking_status'];

    $allowed = ['Pending', 'Confirmed', 'Cancelled'];

    if (in_array($status, $allowed, true)) {

        $stmt = $conn->prepare(
            "UPDATE Booking
             SET booking_status = ?
             WHERE booking_id = ?"
        );

        $stmt->bind_param("si", $status, $id);

        if ($stmt->execute()) {
            header("Location: view_booking.php");
            exit;
        } else {
            $message = "Update Failed!";
        }

        $stmt->close();

    } else {
        $message = "Invalid Status!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Booking</title>
</head>
<body>

<h2>Update Booking Status</h2>

<p><?php echo htmlspecialchars($message); ?></p>

<form method="POST">

    Booking ID:

    <input type="text"
        value="<?php echo $booking['booking_id']; ?>"
        disabled>

    <br><br>

    Student ID:

    <input type="text"
        value="<?php echo $booking['student_id']; ?>"
        disabled>

    <br><br>

    Booking Status:

    <select name="booking_status" required>

        <?php
        $statuses = ['Pending', 'Confirmed', 'Cancelled'];

        foreach ($statuses as $status) {
            $selected = ($booking['booking_status'] == $status)
                ? 'selected' : '';

            echo "<option value='$status' $selected>
                $status
            </option>";
        }
        ?>

    </select>

    <br><br>

    <input type="submit" value="Update Booking">

</form>

<br>

<a href="view_booking.php">Back to Bookings</a>

</body>
</html>
