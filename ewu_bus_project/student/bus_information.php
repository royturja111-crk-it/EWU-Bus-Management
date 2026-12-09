
<?php
require_once __DIR__ . '/student_auth.php';

$sql = "SELECT b.*, d.driver_name, d.phone
        FROM bus b
        LEFT JOIN driver d ON b.driver_id = d.driver_id
        ORDER BY b.bus_id";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Bus Information</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<header>
    <h1>EWU Bus Information</h1>
</header>

<section class="about">

    <h2>Available Buses</h2>

    <?php if ($result && $result->num_rows > 0): ?>

        <?php while ($bus = $result->fetch_assoc()): ?>

            <div>
                <h3>
                    <?php echo htmlspecialchars($bus['bus_number']); ?>
                </h3>

                <p>Bus Name:
                    <?php echo htmlspecialchars($bus['bus_name'] ?? 'N/A'); ?>
                </p>

                <p>Bus Type:
                    <?php echo htmlspecialchars($bus['bus_type'] ?? 'N/A'); ?>
                </p>

                <p>Capacity:
                    <?php echo (int)$bus['capacity']; ?>
                </p>

                <p>Driver:
                    <?php echo htmlspecialchars($bus['driver_name'] ?? 'Not Assigned'); ?>
                </p>

                <p>Driver Phone:
                    <?php echo htmlspecialchars($bus['phone'] ?? 'N/A'); ?>
                </p>
            </div>

            <hr>

        <?php endwhile; ?>

    <?php else: ?>
        <p>No buses available.</p>
    <?php endif; ?>

    <a class="btn" href="dashboard.php">Back to Dashboard</a>

</section>

</body>
</html>
