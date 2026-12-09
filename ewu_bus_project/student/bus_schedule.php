
<?php
require_once __DIR__ . '/student_auth.php';

$sql = "SELECT s.*, b.bus_number, b.bus_name,
               r.route_name, r.starting_point, r.destination
        FROM schedule s
        INNER JOIN bus b ON s.bus_id = b.bus_id
        INNER JOIN route r ON s.route_id = r.route_id
        WHERE s.travel_date >= CURDATE()
        ORDER BY s.travel_date, s.departure_time";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Bus Schedule</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<header>
    <h1>EWU Bus Schedule</h1>
</header>

<section class="about">

    <h2>Upcoming Bus Schedules</h2>

    <?php if ($result && $result->num_rows > 0): ?>

        <?php while ($row = $result->fetch_assoc()): ?>

            <div>
                <h3><?php echo htmlspecialchars($row['bus_number']); ?></h3>

                <p>Bus Name:
                    <?php echo htmlspecialchars($row['bus_name'] ?? 'N/A'); ?>
                </p>

                <p>Route:
                    <?php echo htmlspecialchars($row['route_name'] ?? ''); ?>
                </p>

                <p>From:
                    <?php echo htmlspecialchars($row['starting_point'] ?? ''); ?>
                </p>

                <p>To:
                    <?php echo htmlspecialchars($row['destination'] ?? ''); ?>
                </p>

                <p>Travel Date:
                    <?php echo htmlspecialchars($row['travel_date']); ?>
                </p>

                <p>Departure:
                    <?php echo htmlspecialchars($row['departure_time']); ?>
                </p>

                <p>Arrival:
                    <?php echo htmlspecialchars($row['arrival_time']); ?>
                </p>

            </div>

            <hr>

        <?php endwhile; ?>

    <?php else: ?>
        <p>No upcoming schedules available.</p>
    <?php endif; ?>

    <a class="btn" href="dashboard.php">Back to Dashboard</a>

</section>

</body>
</html>
