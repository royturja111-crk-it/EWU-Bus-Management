
<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit();
}

include '../db_connect.php';

$message = "";

// Get active drivers
$drivers = $conn->query(
    "SELECT driver_id, driver_name, phone
     FROM driver
     WHERE status = 'Active'
     ORDER BY driver_name"
);

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $bus_number = trim($_POST['bus_number']);
    $bus_name = trim($_POST['bus_name']);
    $bus_type = trim($_POST['bus_type']);
    $capacity = (int) $_POST['capacity'];

    $driver_id = !empty($_POST['driver_id'])
        ? (int) $_POST['driver_id']
        : null;

    if ($capacity <= 0) {

        $message = "Seat Capacity must be greater than zero!";

    } elseif (!in_array($bus_type, ['AC', 'Non-AC', 'Mini Bus'], true)) {

        $message = "Please select a valid Bus Type!";

    } else {

        // Check duplicate bus number
        $check = $conn->prepare(
            "SELECT bus_id FROM Bus WHERE bus_number = ?"
        );

        $check->bind_param("s", $bus_number);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $message = "Bus Number Already Exists!";

        } else {

            // Verify selected driver
            if ($driver_id !== null) {

                $driver_check = $conn->prepare(
                    "SELECT driver_id
                     FROM driver
                     WHERE driver_id = ?
                     AND status = 'Active'"
                );

                $driver_check->bind_param("i", $driver_id);
                $driver_check->execute();

                if ($driver_check->get_result()->num_rows == 0) {

                    $message = "Selected Driver is not active!";

                }

                $driver_check->close();
            }

            if ($message == "") {

                // Insert bus with assigned driver
                $sql = "INSERT INTO Bus
                        (bus_number, bus_name, bus_type, capacity, driver_id)
                        VALUES (?, ?, ?, ?, ?)";

                $stmt = $conn->prepare($sql);

                $stmt->bind_param(
                    "sssii",
                    $bus_number,
                    $bus_name,
                    $bus_type,
                    $capacity,
                    $driver_id
                );

                if ($stmt->execute()) {

                    $message = "Bus Added Successfully!";

                } else {

                    $message = "Error Adding Bus!";

                }

                $stmt->close();

            }

        }

        $check->close();

    }

}

// Refresh driver list after form submission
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

    <title>Add New Bus</title>

    <link rel="stylesheet" href="../css/style.css">

</head>

<body>

<header>

    <h1>EWU Bus Management System</h1>
    <p>Add New Bus</p>

</header>

<section class="welcome">

    <h2>Bus Information Form</h2>

    <form method="POST" action="">

        <label>Bus Number:</label><br>

        <input type="text"
               name="bus_number"
               placeholder="EWU-101"
               required>

        <br><br>

        <label>Bus Name:</label><br>

        <input type="text"
               name="bus_name"
               placeholder="University Bus 1"
               required>

        <br><br>

        <label>Bus Type:</label><br>

        <select name="bus_type" required>

            <option value="">Select Bus Type</option>
            <option value="AC">AC</option>
            <option value="Non-AC">Non-AC</option>
            <option value="Mini Bus">Mini Bus</option>

        </select>

        <br><br>

        <label>Seat Capacity:</label><br>

        <input type="number"
               name="capacity"
               min="1"
               placeholder="40"
               required>

        <br><br>

        <label>Assign Driver:</label><br>

        <select name="driver_id">

            <option value="">No Driver Assigned</option>

            <?php if ($drivers): ?>

                <?php while ($driver = $drivers->fetch_assoc()): ?>

                    <option value="<?php echo (int)$driver['driver_id']; ?>">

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
            Add Bus
        </button>

    </form>

    <p>
        <?php echo htmlspecialchars($message); ?>
    </p>

    <br>

    <a href="view_bus.php">View All Buses</a>

    <br><br>

    <a href="../admin/dashboard.php">Back to Dashboard</a>

</section>

<footer>

    <p>EWU Bus Management System | CSE302 Project</p>

</footer>

</body>

</html>

<?php
$conn->close();
?>
