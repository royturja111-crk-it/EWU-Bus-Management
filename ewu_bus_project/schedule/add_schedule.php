
<?php

session_start();

// Admin Authentication
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit();
}

include '../db_connect.php';

$message = "";

// Fetch Buses and Routes
$buses = $conn->query("SELECT * FROM Bus");
$routes = $conn->query("SELECT * FROM Route");

if (!$buses || !$routes) {
    die("Unable to load bus or route information!");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $bus_id = filter_var($_POST['bus_id'] ?? '', FILTER_VALIDATE_INT);
    $route_id = filter_var($_POST['route_id'] ?? '', FILTER_VALIDATE_INT);

    $departure_time = trim($_POST['departure_time'] ?? '');
    $arrival_time = trim($_POST['arrival_time'] ?? '');
    $travel_date = trim($_POST['travel_date'] ?? '');

    // Validate Time
    $validDeparture = preg_match(
        '/^(?:[01]\d|2[0-3]):[0-5]\d$/',
        $departure_time
    );

    $validArrival = preg_match(
        '/^(?:[01]\d|2[0-3]):[0-5]\d$/',
        $arrival_time
    );

    // Validate Date
    $dateObject = DateTime::createFromFormat('!Y-m-d', $travel_date);

    $validDate = $dateObject &&
        $dateObject->format('Y-m-d') === $travel_date &&
        $travel_date >= date('Y-m-d');

    // Validate Bus ID
    $validBus = false;

    if ($bus_id !== false && $bus_id > 0) {

        $checkBus = $conn->prepare(
            "SELECT bus_id FROM Bus WHERE bus_id = ?"
        );

        $checkBus->bind_param("i", $bus_id);
        $checkBus->execute();

        $validBus = $checkBus->get_result()->num_rows > 0;

        $checkBus->close();
    }

    // Validate Route ID
    $validRoute = false;

    if ($route_id !== false && $route_id > 0) {

        $checkRoute = $conn->prepare(
            "SELECT route_id FROM Route WHERE route_id = ?"
        );

        $checkRoute->bind_param("i", $route_id);
        $checkRoute->execute();

        $validRoute = $checkRoute->get_result()->num_rows > 0;

        $checkRoute->close();
    }

    // Final Validation
    if (
        !$validBus ||
        !$validRoute ||
        !$validDeparture ||
        !$validArrival ||
        !$validDate
    ) {

        $message = "Please enter valid schedule information!";

    } else {

        $sql = "INSERT INTO Schedule
        (bus_id, route_id, departure_time, arrival_time, travel_date)
        VALUES (?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);

        $stmt->bind_param(
            "iisss",
            $bus_id,
            $route_id,
            $departure_time,
            $arrival_time,
            $travel_date
        );

        if ($stmt->execute()) {
            $message = "Schedule Added Successfully!";
        } else {
            $message = "Unable to add schedule!";
        }

        $stmt->close();
    }
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Schedule</title>
</head>
<body>

<h2>Add New Bus Schedule</h2>

<p><?php echo htmlspecialchars($message); ?></p>

<form method="POST">

    Select Bus:
    <select name="bus_id" required>
        <option value="">Select Bus</option>

        <?php while ($bus = $buses->fetch_assoc()) { ?>
            <option value="<?php echo htmlspecialchars((string)$bus['bus_id']); ?>">
                <?php echo htmlspecialchars($bus['bus_name']); ?>
            </option>
        <?php } ?>

    </select>

    <br><br>

    Select Route:
    <select name="route_id" required>
        <option value="">Select Route</option>

        <?php while ($route = $routes->fetch_assoc()) { ?>
            <option value="<?php echo htmlspecialchars((string)$route['route_id']); ?>">
                <?php echo htmlspecialchars($route['route_name']); ?>
            </option>
        <?php } ?>

    </select>

    <br><br>

    Departure Time:
    <input type="time" name="departure_time" required>

    <br><br>

    Arrival Time:
    <input type="time" name="arrival_time" required>

    <br><br>

    Travel Date:
    <input type="date" name="travel_date"
           min="<?php echo date('Y-m-d'); ?>" required>

    <br><br>

    <input type="submit" value="Add Schedule">

</form>

<br>
<a href="view_schedule.php">View Schedules</a>

<br><br>
<a href="../admin/dashboard.php">Back to Dashboard</a>

</body>
</html>
