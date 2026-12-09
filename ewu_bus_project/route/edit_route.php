
<?php

session_start();

// Admin Authentication
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit();
}

include '../db_connect.php';

// Get Route ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    die("Invalid Route ID!");
}

// Generate CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fetch Existing Route
$stmt = $conn->prepare(
    "SELECT * FROM Route WHERE route_id = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$route = $result->fetch_assoc();

$stmt->close();

if (!$route) {
    die("Route Not Found!");
}

$message = "";

// Form Values
$route_name = $route['route_name'];
$starting_point = $route['starting_point'];
$destination = $route['destination'];
$distance = $route['distance'];

// Update Route
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // CSRF Verification
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid CSRF Token!");
    }

    $route_name = trim($_POST['route_name'] ?? '');
    $starting_point = trim($_POST['starting_point'] ?? '');
    $destination = trim($_POST['destination'] ?? '');
    $distance_input = trim($_POST['distance'] ?? '');

    // Input Validation
    if (
        $route_name === "" ||
        $starting_point === "" ||
        $destination === "" ||
        !is_numeric($distance_input) ||
        (float)$distance_input <= 0
    ) {

        $message = "Please enter valid route information!";

    } else {

        $distance = (float)$distance_input;

        $sql = "UPDATE Route
                SET route_name = ?,
                    starting_point = ?,
                    destination = ?,
                    distance = ?
                WHERE route_id = ?";

        $stmt = $conn->prepare($sql);

        $stmt->bind_param(
            "sssdi",
            $route_name,
            $starting_point,
            $destination,
            $distance,
            $id
        );

        if ($stmt->execute()) {

            header("Location: view_route.php");
            exit();

        } else {

            $message = "Unable to update route!";

        }

        $stmt->close();
    }
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Route</title>
</head>
<body>

<h2>Update Route Information</h2>

<p style="color:red;">
    <?php echo htmlspecialchars($message); ?>
</p>

<form method="POST">

    <input type="hidden" name="csrf_token"
    value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

    Route Name:
    <input type="text" name="route_name"
    value="<?php echo htmlspecialchars($route_name); ?>"
    required>
    <br><br>

    Starting Point:
    <input type="text" name="starting_point"
    value="<?php echo htmlspecialchars($starting_point); ?>"
    required>
    <br><br>

    Destination:
    <input type="text" name="destination"
    value="<?php echo htmlspecialchars($destination); ?>"
    required>
    <br><br>

    Distance (KM):
    <input type="number" name="distance"
    step="0.01" min="0.01"
    value="<?php echo htmlspecialchars((string)$distance); ?>"
    required>
    <br><br>

    <input type="submit" value="Update Route">

</form>

<br>

<a href="view_route.php">Back to Route List</a>

</body>
</html>
