
<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit();
}

include '../db_connect.php';

if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    die("Invalid Bus ID!");
}

$bus_id = (int) $_GET['id'];

$sql = "DELETE FROM Bus WHERE bus_id = ?";

$stmt = $conn->prepare($sql);

$stmt->bind_param("i", $bus_id);

if ($stmt->execute()) {

    if ($stmt->affected_rows > 0) {
        header("Location: view_bus.php?message=deleted");
        exit();
    } else {
        echo "Bus Not Found!";
    }

} else {

    echo "Error Deleting Bus!";

}

$stmt->close();
$conn->close();

?>
