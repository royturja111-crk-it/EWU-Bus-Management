
<?php

session_start();

// Admin Authentication
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit();
}

include '../db_connect.php';

// Allow POST Request Only
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Method Not Allowed");
}

// CSRF Token Verification
if (
    !isset($_POST['csrf_token']) ||
    !isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    http_response_code(403);
    exit("Invalid request. CSRF validation failed.");
}

// Validate Driver ID
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

if ($id === false || $id === null || $id <= 0) {
    exit("Invalid Driver ID.");
}

// Delete Driver
$sql = "DELETE FROM Driver WHERE driver_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);

if ($stmt->execute()) {

    if ($stmt->affected_rows > 0) {

        header("Location: view_driver.php");
        exit();

    } else {

        echo "Driver not found.";

    }

} else {

    echo "Cannot delete driver. This driver may be assigned to a bus.";

}

$stmt->close();
$conn->close();

?>

<br><br>
<a href="view_driver.php">Back to View Drivers</a>
