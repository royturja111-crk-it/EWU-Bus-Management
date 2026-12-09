
<?php

include '../db_connect.php';

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    die("Invalid Booking ID!");
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $stmt = $conn->prepare(
        "DELETE FROM Booking WHERE booking_id = ?"
    );

    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        header("Location: view_booking.php");
        exit;
    } else {
        $message = "Cannot delete this booking!";
    }

    $stmt->close();
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Delete Booking</title>
</head>
<body>

<h2>Delete Booking</h2>

<p>Are you sure you want to delete this booking?</p>

<p><?php echo htmlspecialchars($message); ?></p>

<form method="POST">

    <input type="submit" value="Confirm Delete">

</form>

<br>

<a href="view_booking.php">Cancel</a>

</body>
</html>
