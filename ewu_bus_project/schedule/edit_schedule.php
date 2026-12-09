
<?php

session_start();

// Admin Authentication
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit();
}

include '../db_connect.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare(
    "SELECT * FROM Schedule WHERE schedule_id = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$schedule = $result->fetch_assoc();

$stmt->close();

if (!$schedule) {
    die("Schedule Not Found!");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $bus_id = (int)$_POST['bus_id'];
    $route_id = (int)$_POST['route_id'];
    $departure_time = $_POST['departure_time'];
    $arrival_time = $_POST['arrival_time'];
    $travel_date = $_POST['travel_date'];

    $sql = "UPDATE Schedule SET
        bus_id=?,
        route_id=?,
        departure_time=?,
        arrival_time=?,
        travel_date=?
        WHERE schedule_id=?";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "iisssi",
        $bus_id,
        $route_id,
        $departure_time,
        $arrival_time,
        $travel_date,
        $id
    );

    if ($stmt->execute()) {
        header("Location: view_schedule.php");
        exit;
    } else {
        echo "Error: " . htmlspecialchars($stmt->error);
    }

    $stmt->close();
}

$buses = $conn->query("SELECT * FROM Bus");
$routes = $conn->query("SELECT * FROM Route");

?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Schedule</title>
</head>
<body>

<h2>Update Schedule</h2>

<form method="POST">

    Bus:
    <select name="bus_id" required>
        <?php while ($bus = $buses->fetch_assoc()) { ?>
            <option value="<?php echo $bus['bus_id']; ?>"
                <?php echo $bus['bus_id']==$schedule['bus_id']?'selected':''; ?>>
                <?php echo htmlspecialchars($bus['bus_name']); ?>
            </option>
        <?php } ?>
    </select>

    <br><br>

    Route:
    <select name="route_id" required>
        <?php while ($route = $routes->fetch_assoc()) { ?>
            <option value="<?php echo $route['route_id']; ?>"
                <?php echo $route['route_id']==$schedule['route_id']?'selected':''; ?>>
                <?php echo htmlspecialchars($route['route_name']); ?>
            </option>
        <?php } ?>
    </select>

    <br><br>

    Departure Time:
    <input type="time" name="departure_time"
        value="<?php echo $schedule['departure_time']; ?>" required>

    <br><br>

    Arrival Time:
    <input type="time" name="arrival_time"
        value="<?php echo $schedule['arrival_time']; ?>" required>

    <br><br>

    Travel Date:
    <input type="date" name="travel_date"
        value="<?php echo $schedule['travel_date']; ?>" required>

    <br><br>

    <input type="submit" value="Update Schedule">

</form>

<br>
<a href="view_schedule.php">Back to Schedule List</a>

</body>
</html>
