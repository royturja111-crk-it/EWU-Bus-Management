
<?php

include '../db_connect.php';

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    die("Invalid Seat ID!");
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $stmt = $conn->prepare(
        "DELETE FROM Seat WHERE seat_id = ?"
    );

    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {

        header("Location: view_seat.php");
        exit;

    } else {

        $message = "Cannot delete this seat. It may have an existing booking.";

    }

    $stmt->close();
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Delete Seat</title>
</head>
<body>

<h2>Delete Seat</h2>

<p>Are you sure you want to delete this seat?</p>

<p><?php echo htmlspecialchars($message); ?></p>

<form method="POST">

    <input type="submit" value="Confirm Delete">

</form>

<br>

<a href="view_seat.php">Cancel</a>

</body>
</html>
