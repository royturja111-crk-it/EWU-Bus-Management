
<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit();
}

include '../db_connect.php';

$message = "";

if (!isset($_GET['id']) && !isset($_POST['bus_id'])) {
    die("Invalid Bus ID!");
}

$bus_id = (int)($_POST['bus_id'] ?? $_GET['id']);

if ($bus_id <= 0) {
    die("Invalid Bus ID!");
}

// Get current bus information
$sql = "SELECT * FROM Bus WHERE bus_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $bus_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Bus Not Found!");
}

$bus = $result->fetch_assoc();
$stmt->close();

// Set existing values
$bus_number = $bus['bus_number'];
$bus_name = $bus['bus_name'];
$bus_type = $bus['bus_type'];
$capacity = $bus['capacity'];
$selected_driver = $bus['driver_id'];

// Process update
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $bus_number = trim($_POST['bus_number']);
    $bus_name = trim($_POST['bus_name']);
    $bus_type = trim($_POST['bus_type']);
    $capacity = (int) $_POST['capacity'];

    $selected_driver = !empty($_POST['driver_id'])
        ? (int) $_POST['driver_id']
        : null;

    if ($capacity <= 0) {

        $message = "Capacity must be greater than zero!";

    } elseif (!in_array($bus_type, ['AC', 'Non-AC', 'Mini Bus'], true)) {

        $message = "Please select a valid Bus Type!";

    } else {

        // Check duplicate bus number
        $check = $conn->prepare(
            "SELECT bus_id FROM Bus
             WHERE bus_number = ? AND bus_id != ?"
        );

        $check->bind_param("si", $bus_number, $bus_id);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $message = "Bus Number Already Exists!";

        } else {

            // Verify selected driver
            if ($selected_driver !== null) {

                $driver_check = $conn->prepare(
                    "SELECT driver_id
                     FROM driver
                     WHERE driver_id = ?
                     AND status = 'Active'"
                );

                $driver_check->bind_param("i", $selected_driver);
                $driver_check->execute();

                if ($driver_check->get_result()->num_rows == 0) {

                    $message = "Selected Driver is not active!";

                }

                $driver_check->close();
            }

            if ($message == "") {

                // Update bus and driver assignment
                $sql = "UPDATE Bus
                        SET bus_number = ?,
                            bus_name = ?,
                            bus_type = ?,
                            capacity = ?,
                            driver_id = ?
                        WHERE bus_id = ?";

                $stmt = $conn->prepare($sql);

                $stmt->bind_param(
                    "sssiii",
                    $bus_number,
                    $bus_name,
                    $bus_type,
                    $capacity,
                    $selected_driver,
                    $bus_id
                );

                if ($stmt->execute()) {

                    header("Location: view_bus.php");
                    exit();

                } else {

                    $message = "Bus Update Failed!";

                }

                $stmt->close();

            }

        }

        $check->close();

    }

}

// Get active drivers
$drivers = $conn->query(
    "SELECT driver_id, driver_name, phone
     FROM driver
     WHERE status = 'Active'
     ORDER BY driver_name"
);

?>

<!DOCTYPE html>
<html>

<head>

    <title>Edit Bus Information</title>

    <link rel="stylesheet" href="../css/style.css">

</head>

<body>

<header>

    <h1>EWU Bus Management System</h1>
    <p>Edit Bus Information</p>

</header>

<section class="welcome">

    <h2>Update Bus Details</h2>

    <form method="POST" action="">

        <input type="hidden"
               name="bus_id"
               value="<?php echo $bus_id; ?>">

        <label>Bus Number:</label><br>

        <input type="text"
               name="bus_number"
               value="<?php echo htmlspecialchars($bus_number); ?>"
               required>

        <br><br>

        <label>Bus Name:</label><br>

        <input type="text"
               name="bus_name"
               value="<?php echo htmlspecialchars($bus_name); ?>"
               required>

        <br><br>

        <label>Bus Type:</label><br>

        <select name="bus_type" required>

            <option value="AC"
                <?php if ($bus_type == 'AC') echo 'selected'; ?>>
                AC
            </option>

            <option value="Non-AC"
                <?php if ($bus_type == 'Non-AC') echo 'selected'; ?>>
                Non-AC
            </option>

            <option value="Mini Bus"
                <?php if ($bus_type == 'Mini Bus') echo 'selected'; ?>>
                Mini Bus
            </option>

        </select>

        <br><br>

        <label>Seat Capacity:</label><br>

        <input type="number"
               name="capacity"
               min="1"
               value="<?php echo htmlspecialchars((string)$capacity); ?>"
               required>

        <br><br>

        <label>Assign Driver:</label><br>

        <select name="driver_id">

            <option value="">No Driver Assigned</option>

            <?php if ($drivers): ?>

                <?php while ($driver = $drivers->fetch_assoc()): ?>

                    <option
                        value="<?php echo (int)$driver['driver_id']; ?>"
                        <?php
                        if ($selected_driver == $driver['driver_id']) {
                            echo 'selected';
                        }
                        ?>
                    >

                        <?php
                        echo htmlspecialchars(
                            $driver['driver_name'] .
                            ' - ' .
                            ($driver['phone'] ?? 'No Phone')
                        );
                        ?>

                    </option>

                <?php endwhile; ?>

            <?php endif; ?>

        </select>

        <br><br>

        <button type="submit" class="btn">
            Update Bus
        </button>

    </form>

    <p style="color:red;">
        <?php echo htmlspecialchars($message); ?>
    </p>

    <br>

    <a href="view_bus.php">Back to Bus List</a>

</section>

<footer>

    <p>EWU Bus Management System | CSE302 Project</p>

</footer>

</body>

</html>

<?php
$conn->close();
?>
