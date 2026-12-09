
<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit();
}

include '../db_connect.php';

$sql = "SELECT * FROM Bus ORDER BY bus_id DESC";

$result = $conn->query($sql);

$message = "";

if (isset($_GET['message']) && $_GET['message'] == 'deleted') {
    $message = "Bus Deleted Successfully!";
}

?>

<!DOCTYPE html>
<html>

<head>

    <title>View All Buses</title>

    <link rel="stylesheet" href="../css/style.css">

</head>

<body>

<header>

    <h1>EWU Bus Management System</h1>
    <p>All Bus Information</p>

</header>

<section class="welcome">

    <h2>Bus List</h2>

    <p style="color:green;">
        <?php echo htmlspecialchars($message); ?>
    </p>

    <a href="add_bus.php" class="btn">Add New Bus</a>

    <br><br>

    <table border="1" cellpadding="10" cellspacing="0">

        <tr>
            <th>Bus ID</th>
            <th>Bus Number</th>
            <th>Bus Name</th>
            <th>Bus Type</th>
            <th>Seat Capacity</th>
            <th>Action</th>
        </tr>

        <?php

        if ($result && $result->num_rows > 0) {

            while ($row = $result->fetch_assoc()) {

                $id = (int) $row['bus_id'];

                echo "<tr>";

                echo "<td>" . $id . "</td>";
                echo "<td>" . htmlspecialchars($row['bus_number']) . "</td>";
                echo "<td>" . htmlspecialchars($row['bus_name']) . "</td>";
                echo "<td>" . htmlspecialchars($row['bus_type']) . "</td>";
                echo "<td>" . htmlspecialchars($row['capacity']) . "</td>";

                echo "<td>
                    <a href='edit_bus.php?id=$id'>Edit</a>
                    |
                    <a href='delete_bus.php?id=$id'
                    onclick=\"return confirm('Are you sure you want to delete this bus?')\">
                    Delete
                    </a>
                    </td>";

                echo "</tr>";

            }

        } else {

            echo "<tr>
                <td colspan='6'>No Buses Found</td>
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
