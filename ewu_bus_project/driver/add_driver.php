
<?php

session_start();

// Admin Authentication
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit();
}

include '../db_connect.php';

$message = "";

// Generate CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // CSRF Validation
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {

        $message = "Invalid request. Please try again.";

    } else {

        $driver_name = trim($_POST['driver_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $license_number = trim($_POST['license_number'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if ($driver_name == "" || $phone == "" || $license_number == "") {

            $message = "Please fill all required fields!";

        } elseif (!preg_match("/^[0-9+\-\s]{7,20}$/", $phone)) {

            $message = "Please enter a valid phone number!";

        } else {

            // Check Duplicate License Number
            $check = $conn->prepare(
                "SELECT driver_id FROM Driver WHERE license_number = ?"
            );

            $check->bind_param("s", $license_number);
            $check->execute();

            $result = $check->get_result();

            if ($result->num_rows > 0) {

                $message = "License Number Already Exists!";

            } else {

                // Insert Driver
                $sql = "INSERT INTO Driver
                        (driver_name, phone, license_number, address)
                        VALUES (?, ?, ?, ?)";

                $stmt = $conn->prepare($sql);

                $stmt->bind_param(
                    "ssss",
                    $driver_name,
                    $phone,
                    $license_number,
                    $address
                );

                if ($stmt->execute()) {

                    $message = "Driver Added Successfully!";

                    // Generate New Token
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                } else {

                    $message = "Error Adding Driver!";

                }

                $stmt->close();

            }

            $check->close();

        }
    }
}

$conn->close();

?>

<!DOCTYPE html>
<html>

<head>

    <title>Add Driver - EWU Bus Management</title>

    <link rel="stylesheet" href="../css/style.css">

</head>

<body>

<header>

    <h1>EWU Bus Management System</h1>
    <p>Add New Driver</p>

</header>

<section class="welcome">

    <h2>Driver Information Form</h2>

    <form method="POST" action="">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
        >

        <label>Driver Name:</label><br>

        <input
            type="text"
            name="driver_name"
            placeholder="Enter Driver Name"
            required
        >

        <br><br>

        <label>Phone Number:</label><br>

        <input
            type="text"
            name="phone"
            placeholder="01712345678"
            required
        >

        <br><br>

        <label>License Number:</label><br>

        <input
            type="text"
            name="license_number"
            placeholder="DL-1001"
            required
        >

        <br><br>

        <label>Address:</label><br>

        <textarea
            name="address"
            placeholder="Enter Driver Address"
        ></textarea>

        <br><br>

        <button type="submit" class="btn">
            Add Driver
        </button>

    </form>

    <p>
        <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
    </p>

    <br>

    <a href="view_driver.php">View All Drivers</a>

    <br><br>

    <a href="../admin/dashboard.php">Back to Dashboard</a>

</section>

<footer>

    <p>EWU Bus Management System | CSE302 Project</p>

</footer>

</body>

</html>
