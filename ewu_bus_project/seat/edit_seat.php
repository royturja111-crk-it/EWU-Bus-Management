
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
    "SELECT * FROM Seat WHERE seat_id = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$seat = $result->fetch_assoc();

$stmt->close();

if (!$seat) {
    die("Seat Not Found!");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $bus_id = (int)$_POST['bus_id'];
    $seat_number = trim($_POST['seat_number']);
    $seat_type = $_POST['seat_type'];
    $seat_status = $_POST['seat_status'];

    $sql = "UPDATE Seat
            SET bus_id=?,
                seat_number=?,
                seat_type=?,
                seat_status=?
            WHERE seat_id=?";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "isssi",
        $bus_id,
        $seat_number,
        $seat_type,
        $seat_status,
        $id
    );

    if ($stmt->execute()) {
        header("Location: view_seat.php");
        exit;
    } else {
        $message = "Update failed. Seat number may already exist.";
    }

    $stmt->close();
}

$buses = $conn->query("SELECT * FROM Bus");

?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Seat</title>
</head>
<body>

<h2>Update Seat Information</h2>

<?php
if (!empty($message)) {
    echo "<p>" . htmlspecialchars($message) . "</p>";
}
?>

<form method="POST">

    Select Bus:

    <select name="bus_id" required>

        <?php while ($bus = $buses->fetch_assoc()) { ?>

            <option
                value="<?php echo $bus['bus_id']; ?>"
                <?php echo ($bus['bus_id'] == $seat['bus_id'])
                ? 'selected' : ''; ?>
            >
                <?php echo htmlspecialchars($bus['bus_name']); ?>
            </option>

        <?php } ?>

    </select>

    <br><br>

    Seat Number:

    <input type="text" name="seat_number"
    value="<?php echo htmlspecialchars($seat['seat_number']); ?>"
    required>

    <br><br>

    Seat Type:

    <select name="seat_type" required>

        <?php
        $types = ["Regular", "Window", "Aisle"];

        foreach ($types as $type) {
            $selected = ($seat['seat_type'] == $type)
                ? 'selected' : '';

            echo "<option value='$type' $selected>$type</option>";
        }
        ?>

    </select>

    <br><br>

    Seat Status:

    <select name="seat_status" required>

        <option value="Available"
            <?php echo $seat['seat_status'] == 'Available'
            ? 'selected' : ''; ?>>
            Available
        </option>

        <option value="Unavailable"
            <?php echo $seat['seat_status'] == 'Unavailable'
            ? 'selected' : ''; ?>>
            Unavailable
        </option>

    </select>

    <br><br>

    <input type="submit" value="Update Seat">

</form>

<br>

<a href="view_seat.php">Back to Seat List</a>

</body>
</html>
