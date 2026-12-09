
<?php

include '../db_connect.php';

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    die("Invalid Schedule ID!");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $stmt = $conn->prepare(
        "DELETE FROM Schedule WHERE schedule_id = ?"
    );

    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        header("Location: view_schedule.php");
        exit;
    } else {
        $message = "Cannot delete this schedule. It may have bookings.";
    }

    $stmt->close();

} else {
    $message = "";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Delete Schedule</title>
</head>
<body>

<h2>Delete Schedule</h2>

<p>Are you sure you want to delete this schedule?</p>

<p><?php echo htmlspecialchars($message); ?></p>

<form method="POST">
    <input type="submit" value="Confirm Delete">
</form>

<br>

<a href="view_schedule.php">Cancel</a>

</body>
</html>
