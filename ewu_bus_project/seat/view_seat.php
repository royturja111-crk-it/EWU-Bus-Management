
<?php

session_start();

// Admin Authentication
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit();
}

include '../db_connect.php';

$sql = "SELECT Seat.*, Bus.bus_name
        FROM Seat
        INNER JOIN Bus
        ON Seat.bus_id = Bus.bus_id
        ORDER BY Seat.seat_id DESC";

$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html>
<head>
    <title>View Seats</title>
</head>
<body>

<h2>All Bus Seats</h2>

<table border="1" cellpadding="10">

<tr>
    <th>Seat ID</th>
    <th>Bus Name</th>
    <th>Seat Number</th>
    <th>Seat Type</th>
    <th>Status</th>
    <th>Action</th>
</tr>

<?php

if ($result->num_rows > 0) {

    while ($row = $result->fetch_assoc()) {

        echo "<tr>";

        echo "<td>".$row['seat_id']."</td>";

        echo "<td>".htmlspecialchars($row['bus_name'])."</td>";

        echo "<td>".htmlspecialchars($row['seat_number'])."</td>";

        echo "<td>".htmlspecialchars($row['seat_type'])."</td>";

        echo "<td>".htmlspecialchars($row['seat_status'])."</td>";

        echo "<td>
            <a href='edit_seat.php?id=".$row['seat_id']."'>Edit</a> |

            <a href='delete_seat.php?id=".$row['seat_id']."'>Delete</a>
        </td>";

        echo "</tr>";
    }

} else {

    echo "<tr>
        <td colspan='6'>No Seats Found</td>
        </tr>";

}

?>

</table>

<br>

<a href="add_seat.php">Add New Seat</a>

<br><br>

<a href="../admin/dashboard.php">Back to Dashboard</a>

</body>
</html>
