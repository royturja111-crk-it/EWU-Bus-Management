
<?php

session_start();

// Admin Authentication
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit();
}

include '../db_connect.php';

$sql = "SELECT
    Schedule.*,
    Bus.bus_name,
    Bus.bus_number,
    Route.route_name
    FROM Schedule
    INNER JOIN Bus
    ON Schedule.bus_id = Bus.bus_id
    INNER JOIN Route
    ON Schedule.route_id = Route.route_id
    ORDER BY Schedule.travel_date";

$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html>
<head>
    <title>View Schedule</title>
</head>
<body>

<h2>Bus Schedule List</h2>

<table border="1" cellpadding="10">

<tr>
    <th>Schedule ID</th>
    <th>Bus Name</th>
    <th>Bus Number</th>
    <th>Route</th>
    <th>Departure</th>
    <th>Arrival</th>
    <th>Travel Date</th>
    <th>Action</th>
</tr>

<?php

if ($result->num_rows > 0) {

    while ($row = $result->fetch_assoc()) {

        echo "<tr>";

        echo "<td>".$row['schedule_id']."</td>";
        echo "<td>".htmlspecialchars($row['bus_name'])."</td>";
        echo "<td>".htmlspecialchars($row['bus_number'])."</td>";
        echo "<td>".htmlspecialchars($row['route_name'])."</td>";
        echo "<td>".$row['departure_time']."</td>";
        echo "<td>".$row['arrival_time']."</td>";
        echo "<td>".$row['travel_date']."</td>";

        echo "<td>
        <a href='edit_schedule.php?id=".$row['schedule_id']."'>Edit</a> |
        <a href='delete_schedule.php?id=".$row['schedule_id']."'>Delete</a>
        </td>";

        echo "</tr>";
    }

} else {

    echo "<tr><td colspan='8'>No Schedule Found</td></tr>";

}

?>

</table>

<br>

<a href="add_schedule.php">Add New Schedule</a>

<br><br>

<a href="../admin/dashboard.php">Back to Dashboard</a>

</body>
</html>
