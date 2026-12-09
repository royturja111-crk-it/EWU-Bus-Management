
<?php

include '../db_connect.php';

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    die("Invalid Bus Stop ID!");
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $stmt = $conn->prepare(
        "DELETE FROM Bus_Stop WHERE stop_id = ?"
    );

    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {

        header("Location: view_bus_stop.php");
        exit;

    } else {

        $message = "Cannot delete this Bus Stop.";

    }

    $stmt->close();
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Delete Bus Stop</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<h2>Delete Bus Stop</h2>

<p>Are you sure you want to delete this Bus Stop?</p>

<p><?php echo htmlspecialchars($message); ?></p>

<form method="POST">

    <input type="submit" value="Confirm Delete">

</form>

<br>

<a href="view_bus_stop.php">Cancel</a>

</body>
</html>
