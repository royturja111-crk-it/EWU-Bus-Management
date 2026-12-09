
<?php
require_once __DIR__ . '/student_auth.php';

$sql = "SELECT r.route_id, r.route_name,
               r.starting_point, r.destination, r.distance,
               GROUP_CONCAT(
                   bs.stop_name
                   ORDER BY bs.stop_order
                   SEPARATOR ' → '
               ) AS stops
        FROM route r
        LEFT JOIN bus_stop bs ON r.route_id = bs.route_id
        GROUP BY r.route_id, r.route_name,
                 r.starting_point, r.destination, r.distance
        ORDER BY r.route_id";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Bus Routes</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<header>
    <h1>EWU Bus Routes</h1>
</header>

<section class="about">

    <h2>Available Routes</h2>

    <?php if ($result && $result->num_rows > 0): ?>

        <?php while ($route = $result->fetch_assoc()): ?>

            <div>
                <h3>
                    <?php echo htmlspecialchars($route['route_name'] ?? ''); ?>
                </h3>

                <p>Starting Point:
                    <?php echo htmlspecialchars($route['starting_point'] ?? 'N/A'); ?>
                </p>

                <p>Destination:
                    <?php echo htmlspecialchars($route['destination'] ?? 'N/A'); ?>
                </p>

                <p>Distance:
                    <?php echo htmlspecialchars($route['distance'] ?? 'N/A'); ?> KM
                </p>

                <p>Bus Stops:
                    <?php echo htmlspecialchars($route['stops'] ?? 'No stops added'); ?>
                </p>
            </div>

            <hr>

        <?php endwhile; ?>

    <?php else: ?>
        <p>No routes available.</p>
    <?php endif; ?>

    <a class="btn" href="dashboard.php">Back to Dashboard</a>

</section>

</body>
</html>
