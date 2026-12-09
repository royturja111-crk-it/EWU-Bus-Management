
<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit();
}

include '../db_connect.php';

$message = "";

if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    die("Invalid Driver ID!");
}

$driver_id = (int) $_GET['id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $driver_name = trim($_POST['driver_name']);
    $phone = trim($_POST['phone']);
    $license_number = trim($_POST['license_number']);
    $address = trim($_POST['address']);
    $status = $_POST['status'];

    if (!in_array($status, ['Active', 'Inactive'], true)) {
        die("Invalid Driver Status!");
    }

    $check = $conn->prepare(
        "SELECT driver_id FROM Driver
         WHERE license_number = ? AND driver_id != ?"
    );

    $check->bind_param("si", $license_number, $driver_id);
    $check->execute();

    $result = $check->get_result();

    if ($result->num_rows > 0) {

        $message = "License Number Already Exists!";

    } else {

        $sql = "UPDATE Driver
                SET driver_name = ?,
                    phone = ?,
                    license_number = ?,
                    address = ?,
                    status = ?
                WHERE driver_id = ?";

        $stmt = $conn->prepare($sql);

        $stmt->bind_param(
            "sssssi",
            $driver_name,
            $phone,
            $license_number,
            $address,
            $status,
            $driver_id
        );

        if ($stmt->execute()) {

            header("Location: view_driver.php");
            exit();

        } else {

            $message = "Driver Update Failed!";

        }

        $stmt->close();

    }

    $check->close();

}

$sql = "SELECT * FROM Driver WHERE driver_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $driver_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Driver Not Found!");
}

$driver = $result->fetch_assoc();

?>

<!DOCTYPE html>
<html>

<head>

    <title>Edit Driver Information</title>

    <link rel="stylesheet" href="../css/style.css">

</head>

<body>

<header>

    <h1>EWU Bus Management System</h1>
    <p>Edit Driver Information</p>

</header>

<section class="welcome">

    <h2>Update Driver Details</h2>

    <form method="POST">

        <label>Driver Name:</label><br>

        <input type="text"
               name="driver_name"
               value="<?php echo htmlspecialchars($driver['driver_name']); ?>"
               required>

        <br><br>

        <label>Phone Number:</label><br>

        <input type="text"
               name="phone"
               value="<?php echo htmlspecialchars($driver['phone']); ?>"
               required>

        <br><br>

        <label>License Number:</label><br>

        <input type="text"
               name="license_number"
               value="<?php echo htmlspecialchars($driver['license_number']); ?>"
               required>

        <br><br>

        <label>Address:</label><br>

        <textarea name="address"><?php echo htmlspecialchars($driver['address'] ?? ''); ?></textarea>

        <br><br>

        <label>Status:</label><br>

        <select name="status" required>

            <option value="Active"
                <?php if ($driver['status'] == 'Active') echo 'selected'; ?>>
                Active
            </option>

            <option value="Inactive"
                <?php if ($driver['status'] == 'Inactive') echo 'selected'; ?>>
                Inactive
            </option>

        </select>

        <br><br>

        <button type="submit" class="btn">
            Update Driver
        </button>

    </form>

    <p><?php echo htmlspecialchars($message); ?></p>

    <br>

    <a href="view_driver.php">Back to Driver List</a>

</section>

<footer>

    <p>EWU Bus Management System | CSE302 Project</p>

</footer>

</body>

</html>

<?php

$conn->close();

?>
