
<?php

include '../db_connect.php';

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    die("Invalid Route ID!");
}

$sql = "DELETE FROM Route WHERE route_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);

if ($stmt->execute()) {

    header("Location: view_route.php");
    exit;

} else {

    echo "Cannot delete this route.";
    echo "<br>This route may be connected to a Bus Stop or Schedule.";

}

$stmt->close();
$conn->close();

?>
