
<?php

session_start();

// Admin Authentication
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit();
}

include '../db_connect.php';

// Generate CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$sql = "SELECT * FROM Driver ORDER BY driver_id DESC";

$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html>

<head>

    <title>View All Drivers</title>

    <link rel="stylesheet" href="../css/style.css">

</head>

<body>

<header>

    <h1>EWU Bus Management System</h1>
    <p>All Driver Information</p>

</header>

<section class="welcome">

    <h2>Driver List</h2>

    <a href="add_driver.php" class="btn">
        Add New Driver
    </a>

    <br><br>

    <table border="1" cellpadding="10" cellspacing="0">

        <tr>
            <th>Driver ID</th>
            <th>Driver Name</th>
            <th>Phone</th>
            <th>License Number</th>
            <th>Address</th>
            <th>Status</th>
            <th>Action</th>
        </tr>

        <?php

        if ($result && $result->num_rows > 0) {

            while ($row = $result->fetch_assoc()) {

                $id = (int)$row['driver_id'];

        ?>

                <tr>

                    <td><?php echo $id; ?></td>

                    <td>
                        <?php echo htmlspecialchars($row['driver_name'], ENT_QUOTES, 'UTF-8'); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row['phone'], ENT_QUOTES, 'UTF-8'); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row['license_number'], ENT_QUOTES, 'UTF-8'); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row['address'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8'); ?>
                    </td>

                    <td>

                        <a href="edit_driver.php?id=<?php echo $id; ?>">
                            Edit
                        </a>

                        |

                        <form method="POST"
                              action="delete_driver.php"
                              style="display:inline;"
                              onsubmit="return confirm('Are you sure you want to delete this driver?');">

                            <input
                                type="hidden"
                                name="id"
                                value="<?php echo $id; ?>"
                            >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
                            >

                            <button type="submit">
                                Delete
                            </button>

                        </form>

                    </td>

                </tr>

        <?php

            }

        } else {

            echo "<tr>
                <td colspan='7'>No Drivers Found</td>
                </tr>";

        }

        ?>

    </table>

    <br>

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
