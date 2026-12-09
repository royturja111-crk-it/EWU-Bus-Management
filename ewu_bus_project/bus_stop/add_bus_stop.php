
<?php

session_start();

// Admin Authentication
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit();
}

include '../db_connect.php';

$message = "";

// Get All Routes
$routes = $conn->query("SELECT route_id, route_name FROM Route ORDER BY route_id");

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Check Required Fields
    if (
        !isset($_POST['route_id']) ||
        !isset($_POST['stop_name']) ||
        !isset($_POST['stop_order'])
    ) {
        $message = "Please fill in all fields.";

    } else {

        $route_id = filter_var($_POST['route_id'], FILTER_VALIDATE_INT);
        $stop_name = trim($_POST['stop_name']);
        $stop_order = filter_var($_POST['stop_order'], FILTER_VALIDATE_INT);

        // Input Validation
        if ($route_id === false || $route_id <= 0) {

            $message = "Please select a valid route.";

        } elseif ($stop_name === "") {

            $message = "Stop name cannot be empty.";

        } elseif ($stop_order === false || $stop_order < 1) {

            $message = "Stop order must be at least 1.";

        } else {

            // Verify Route Exists
            $check_route = $conn->prepare(
                "SELECT route_id FROM Route WHERE route_id = ?"
            );

            $check_route->bind_param("i", $route_id);
            $check_route->execute();
            $check_route->store_result();

            if ($check_route->num_rows == 0) {

                $message = "Selected route does not exist.";

            } else {

                // Insert Bus Stop
                $sql = "INSERT INTO Bus_Stop
                        (route_id, stop_name, stop_order)
                        VALUES (?, ?, ?)";

                $stmt = $conn->prepare($sql);

                $stmt->bind_param(
                    "isi",
                    $route_id,
                    $stop_name,
                    $stop_order
                );

                if ($stmt->execute()) {

                    $message = "Bus Stop Added Successfully!";

                } else {

                    $message = "Unable to add bus stop. Please check the information.";

                }

                $stmt->close();
            }

            $check_route->close();
        }
    }
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Bus Stop</title>
</head>
<body>

<h2>Add New Bus Stop</h2>

<p><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>

<form method="POST">

    Select Route:

    <select name="route_id" required>

        <option value="">Select Route</option>

        <?php if ($routes) { ?>

            <?php while ($route = $routes->fetch_assoc()) { ?>

                <option value="<?php echo (int)$route['route_id']; ?>">
                    <?php echo htmlspecialchars($route['route_name'], ENT_QUOTES, 'UTF-8'); ?>
                </option>

            <?php } ?>

        <?php } ?>

    </select>

    <br><br>

    Stop Name:
    <input type="text" name="stop_name" required>

    <br><br>

    Stop Order:
    <input type="number" name="stop_order" min="1" required>

    <br><br>

    <input type="submit" value="Add Bus Stop">

</form>

<br>

<a href="view_bus_stop.php">View Bus Stops</a>

<br><br>

<a href="../admin/dashboard.php">Back to Dashboard</a>

</body>
</html>
