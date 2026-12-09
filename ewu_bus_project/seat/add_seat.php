
<?php

session_start();

// Admin Authentication
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit();
}

include '../db_connect.php';

$message = "";

// Fetch Buses
$buses = $conn->query("SELECT bus_id, bus_name FROM Bus ORDER BY bus_id");

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Check Required Fields
    if (
        !isset($_POST['bus_id']) ||
        !isset($_POST['seat_number']) ||
        !isset($_POST['seat_type']) ||
        !isset($_POST['seat_status'])
    ) {
        $message = "Please fill in all fields.";
    } else {

        $bus_id = filter_var($_POST['bus_id'], FILTER_VALIDATE_INT);
        $seat_number = trim($_POST['seat_number']);
        $seat_type = $_POST['seat_type'];
        $seat_status = $_POST['seat_status'];

        // Allowed Values
        $allowed_types = ["Regular", "Window", "Aisle"];
        $allowed_status = ["Available", "Unavailable"];

        // Input Validation
        if ($bus_id === false || $bus_id <= 0) {

            $message = "Please select a valid bus.";

        } elseif ($seat_number === "") {

            $message = "Seat number cannot be empty.";

        } elseif (!in_array($seat_type, $allowed_types, true)) {

            $message = "Invalid seat type.";

        } elseif (!in_array($seat_status, $allowed_status, true)) {

            $message = "Invalid seat status.";

        } else {

            // Verify Bus Exists
            $check_bus = $conn->prepare(
                "SELECT bus_id FROM Bus WHERE bus_id = ?"
            );

            $check_bus->bind_param("i", $bus_id);
            $check_bus->execute();
            $check_bus->store_result();

            if ($check_bus->num_rows == 0) {

                $message = "Selected bus does not exist.";

            } else {

                // Insert Seat
                $sql = "INSERT INTO Seat
                        (bus_id, seat_number, seat_type, seat_status)
                        VALUES (?, ?, ?, ?)";

                $stmt = $conn->prepare($sql);

                $stmt->bind_param(
                    "isss",
                    $bus_id,
                    $seat_number,
                    $seat_type,
                    $seat_status
                );

                if ($stmt->execute()) {

                    $message = "Seat Added Successfully!";

                } else {

                    $message = "Error: Seat number may already exist for this bus.";

                }

                $stmt->close();
            }

            $check_bus->close();
        }
    }
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Seat</title>
</head>
<body>

<h2>Add New Seat</h2>

<p><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>

<form method="POST">

    Select Bus:

    <select name="bus_id" required>
        <option value="">Select Bus</option>

        <?php if ($buses) { ?>
            <?php while ($bus = $buses->fetch_assoc()) { ?>

                <option value="<?php echo (int)$bus['bus_id']; ?>">
                    <?php echo htmlspecialchars($bus['bus_name'], ENT_QUOTES, 'UTF-8'); ?>
                </option>

            <?php } ?>
        <?php } ?>

    </select>

    <br><br>

    Seat Number:
    <input type="text" name="seat_number"
           placeholder="Example: A1" required>

    <br><br>

    Seat Type:

    <select name="seat_type" required>
        <option value="">Select Type</option>
        <option value="Regular">Regular</option>
        <option value="Window">Window</option>
        <option value="Aisle">Aisle</option>
    </select>

    <br><br>

    Seat Status:

    <select name="seat_status" required>
        <option value="Available">Available</option>
        <option value="Unavailable">Unavailable</option>
    </select>

    <br><br>

    <input type="submit" value="Add Seat">

</form>

<br>

<a href="view_seat.php">View Seats</a>

<br><br>

<a href="../admin/dashboard.php">Back to Dashboard</a>

</body>
</html>
