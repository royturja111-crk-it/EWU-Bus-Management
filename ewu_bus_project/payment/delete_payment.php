
<?php

include '../db_connect.php';

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    die("Invalid Payment ID!");
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $stmt = $conn->prepare(
        "DELETE FROM Payment WHERE payment_id = ?"
    );

    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {

        header("Location: view_payment.php");
        exit;

    } else {

        $message = "Payment Delete Failed!";

    }

    $stmt->close();
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Delete Payment</title>
</head>
<body>

<h2>Delete Payment</h2>

<p>Are you sure you want to delete this payment record?</p>

<p><?php echo htmlspecialchars($message); ?></p>

<form method="POST">

    <input type="submit" value="Confirm Delete">

</form>

<br>

<a href="view_payment.php">Cancel</a>

</body>
</html>
