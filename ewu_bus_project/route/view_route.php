
<?php

session_start();

// Admin Authentication
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit();
}

include '../db_connect.php';

$sql = "SELECT * FROM Route ORDER BY route_id DESC";
$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html>
<head>
    <title>View Routes</title>
</head>
<body>

<h2>All Bus Routes</h2>

<table border="1" cellpadding="10">

<tr>
    <th>Route ID</th>
    <th>Route Name</th>
    <th>Starting Point</th>
    <th>Destination</th>
    <th>Distance (KM)</th>
    <th>Action</th>
</tr>

<?php

if ($result->num_rows > 0) {

    while ($row = $result->fetch_assoc()) {

        echo "<tr>";

        echo "<td>" . $row['route_id'] . "</td>";

        echo "<td>" . htmlspecialchars($row['route_name']) . "</td>";

        echo "<td>" . htmlspecialchars($row['starting_point']) . "</td>";

        echo "<td>" . htmlspecialchars($row['destination']) . "</td>";

        echo "<td>" . $row['distance'] . "</td>";

        echo "<td>
        <a href='edit_route.php?id=".$row['route_id']."'>Edit</a> |

        <a href='delete_route.php?id=".$row['route_id']."'
        onclick=\"return confirm('Are you sure you want to delete?')\">
        Delete
        </a>
        </td>";

        echo "</tr>";
    }

} else {

    echo "<tr>
    <td colspan='6'>No Routes Found</td>
    </tr>";

}

?>

</table>

<br>

<a href="add_route.php">Add New Route</a>

<br><br>

<a href="../admin/dashboard.php">Back to Dashboard</a>

</body>
</html>
