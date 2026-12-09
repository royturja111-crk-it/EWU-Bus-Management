
<?php
require_once __DIR__ . '/student_auth.php';

$sql = "SELECT
            s.schedule_id,
            s.travel_date,
            s.departure_time,
            b.bus_number,
            r.route_name,
            COUNT(st.seat_id) AS total_seats,
            SUM(
                CASE
                    WHEN st.seat_status = 'Available'
                    AND NOT EXISTS (
                        SELECT 1
                        FROM booking bk
                        WHERE bk.schedule_id = s.schedule_id
                        AND bk.seat_id = st.seat_id
                        AND (
                            bk.booking_status IS NULL
                            OR bk.booking_status <> 'Cancelled'
                        )
                    )
                    THEN 1 ELSE 0
                END
            ) AS available_seats
        FROM schedule s
        JOIN bus b ON s.bus_id = b.bus_id
        JOIN route r ON s.route_id = r.route_id
        LEFT JOIN seat st ON st.bus_id = b.bus_id
        WHERE s.travel_date >= CURDATE()
        GROUP BY s.schedule_id, s.travel_date,
                 s.departure_time, b.bus_number, r.route_name
        ORDER BY s.travel_date";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Seat Availability</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<header>
    <h1>EWU Bus Seat Availability</h1>
</header>

<section class="about">

    <h2>Available Seats</h2>

    <?php if ($result && $result->num_rows > 0): ?>

        <?php while ($row = $result->fetch_assoc()): ?>

            <div>
                <h3><?php echo htmlspecialchars($row['bus_number']); ?></h3>

                <p>Route:
                    <?php echo htmlspecialchars($row['route_name']); ?>
                </p>

                <p>Travel Date:
                    <?php echo htmlspecialchars($row['travel_date']); ?>
                </p>

                <p>Departure:
                    <?php echo htmlspecialchars($row['departure_time']); ?>
                </p>

                <p>Total Seats:
                    <?php echo (int)$row['total_seats']; ?>
                </p>

                <p>Available Seats:
                    <?php echo (int)$row['available_seats']; ?>
                </p>

                <?php if ((int)$row['available_seats'] > 0): ?>

                    <a class="btn"
                       href="ticket_booking.php?schedule_id=<?php echo (int)$row['schedule_id']; ?>">
                        Book This Bus
                    </a>

                <?php else: ?>

                    <p>All seats are booked.</p>

                <?php endif; ?>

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
