
<?php

session_start();

// Admin Authentication
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit();
}

include '../db_connect.php';

$sql = "SELECT Bus_Stop.*, Route.route_name
        FROM Bus_Stop
        INNER JOIN Route
        ON Bus_Stop.route_id = Route.route_id
        ORDER BY Bus_Stop.route_id, Bus_Stop.stop_order";

$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html>
<head>
    <title>View Bus Stops</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<h2>All Bus Stops</h2>

<table border="1" cellpadding="10">

<tr>
    <th>Stop ID</th>
    <th>Route Name</th>
    <th>Stop Name</th>
    <th>Stop Order</th>
    <th>Action</th>
</tr>

<?php

if ($result && $result->num_rows > 0) {

    while ($row = $result->fetch_assoc()) {

        echo "<tr>";

        echo "<td>".$row['stop_id']."</td>";

        echo "<td>".htmlspecialchars($row['route_name'])."</td>";

        echo "<td>".htmlspecialchars($row['stop_name'])."</td>";

        echo "<td>".$row['stop_order']."</td>";

        echo "<td>
            <a href='edit_bus_stop.php?id=".$row['stop_id']."'>
            Edit</a> |
            <a href='delete_bus_stop.php?id=".$row['stop_id']."'>
            Delete</a>
            </td>";

        echo "</tr>";
    }

} else {

    echo "<tr>
        <td colspan='5'>No Bus Stops Found</td>
        </tr>";

}

?>

</table>

<br>

<a href="add_bus_stop.php">Add New Bus Stop</a>

<br><br>

<a href="../admin/dashboard.php">Back to Dashboard</a>

</body>
</html>
