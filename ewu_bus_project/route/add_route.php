
<?php

session_start();

// Admin Authentication
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit();
}

include '../db_connect.php';

$message = "";

// Generate CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // CSRF Verification
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid CSRF Token!");
    }

    $route_name = trim($_POST['route_name']);
    $starting_point = trim($_POST['starting_point']);
    $destination = trim($_POST['destination']);
    $distance = (float)$_POST['distance'];

    if (
        $route_name === "" ||
        $starting_point === "" ||
        $destination === "" ||
        $distance <= 0
    ) {
        $message = "Please enter valid route information!";
    } else {

        $sql = "INSERT INTO Route
        (route_name, starting_point, destination, distance)
        VALUES (?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);

        $stmt->bind_param(
            "sssd",
            $route_name,
            $starting_point,
            $destination,
            $distance
        );

        if ($stmt->execute()) {
            $message = "Route Added Successfully!";
        } else {
            $message = "Unable to add route!";
        }

        $stmt->close();
    }
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Route</title>
</head>
<body>

<h2>Add New Route</h2>

<p><?php echo htmlspecialchars($message); ?></p>

<form method="POST">

    <input type="hidden" name="csrf_token"
           value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

    Route Name:
    <input type="text" name="route_name" required>
    <br><br>

    Starting Point:
    <input type="text" name="starting_point" required>
    <br><br>

    Destination:
    <input type="text" name="destination" required>
    <br><br>

    Distance (KM):
    <input type="number" name="distance"
           step="0.01" min="0.01" required>
    <br><br>

    <input type="submit" value="Add Route">

</form>

<br>

<a href="view_route.php">View Routes</a>
<br><br>

<a href="../admin/dashboard.php">Back to Dashboard</a>

</body>
</html>
