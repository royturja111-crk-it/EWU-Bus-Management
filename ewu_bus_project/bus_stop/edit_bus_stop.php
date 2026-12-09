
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
    "SELECT * FROM Bus_Stop WHERE stop_id = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$stop = $result->fetch_assoc();

$stmt->close();

if (!$stop) {
    die("Bus Stop Not Found!");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $route_id = (int)$_POST['route_id'];
    $stop_name = trim($_POST['stop_name']);
    $stop_order = (int)$_POST['stop_order'];

    $sql = "UPDATE Bus_Stop
            SET route_id = ?,
                stop_name = ?,
                stop_order = ?
            WHERE stop_id = ?";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "isii",
        $route_id,
        $stop_name,
        $stop_order,
        $id
    );

    if ($stmt->execute()) {

        header("Location: view_bus_stop.php");
        exit;

    } else {

        echo "Error: " . htmlspecialchars($stmt->error);

    }

    $stmt->close();
}

$routes = $conn->query("SELECT * FROM Route");

?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Bus Stop</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<h2>Update Bus Stop</h2>

<form method="POST">

    Select Route:

    <select name="route_id" required>

        <?php while ($route = $routes->fetch_assoc()) { ?>

            <option
                value="<?php echo $route['route_id']; ?>"
                <?php
                echo ($route['route_id'] == $stop['route_id'])
                ? 'selected' : '';
                ?>
            >

                <?php echo htmlspecialchars($route['route_name']); ?>

            </option>

        <?php } ?>

    </select>

    <br><br>

    Stop Name:

    <input type="text"
        name="stop_name"
        value="<?php echo htmlspecialchars($stop['stop_name']); ?>"
        required>

    <br><br>

    Stop Order:

    <input type="number"
        name="stop_order"
        min="1"
        value="<?php echo $stop['stop_order']; ?>"
        required>

    <br><br>

    <input type="submit" value="Update Bus Stop">

</form>

<br>

<a href="view_bus_stop.php">Back to Bus Stops</a>

</body>
</html>
