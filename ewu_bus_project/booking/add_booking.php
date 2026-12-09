
<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit();
}

include '../db_connect.php';

$message = "";

// Fetch students from user table
$students = $conn->query(
    "SELECT user_id, name, email
     FROM user
     WHERE role = 'Student'
     ORDER BY user_id"
);

// Fetch schedules
$schedules = $conn->query(
    "SELECT
        s.schedule_id,
        s.travel_date,
        s.departure_time,
        r.route_name,
        r.starting_point,
        r.destination,
        r.distance
     FROM schedule s
     INNER JOIN route r
     ON s.route_id = r.route_id
     WHERE s.travel_date >= CURDATE()
     ORDER BY s.travel_date"
);

// Handle booking submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $student_id = (int)($_POST['student_id'] ?? 0);
    $schedule_id = (int)($_POST['schedule_id'] ?? 0);
    $seat_id = (int)($_POST['seat_id'] ?? 0);

    $booking_date = date('Y-m-d');

    // Verify student
    $check = $conn->prepare(
        "SELECT user_id
         FROM user
         WHERE user_id = ? AND role = 'Student'"
    );

    $check->bind_param("i", $student_id);
    $check->execute();

    $student_valid = $check->get_result()->num_rows > 0;

    $check->close();

    // Verify seat and schedule
    $check = $conn->prepare(
        "SELECT seat.seat_id
         FROM seat
         INNER JOIN schedule
         ON seat.bus_id = schedule.bus_id
         WHERE seat.seat_id = ?
         AND schedule.schedule_id = ?
         AND seat.seat_status = 'Available'
         AND schedule.travel_date >= CURDATE()
         AND NOT EXISTS (
             SELECT 1
             FROM booking
             WHERE booking.schedule_id = schedule.schedule_id
             AND booking.seat_id = seat.seat_id
             AND COALESCE(booking.booking_status, 'Booked')
                 NOT IN ('Cancelled', 'Rejected')
         )"
    );

    $check->bind_param("ii", $seat_id, $schedule_id);
    $check->execute();

    $valid_seat = $check->get_result()->num_rows > 0;

    $check->close();

    if (!$student_valid) {

        $message = "Invalid Student!";

    } elseif (!$valid_seat) {

        $message = "Invalid seat, expired schedule or seat already booked!";

    } else {

        // Insert booking using user_id
        $sql = "INSERT INTO booking
                (user_id, schedule_id, seat_id,
                 booking_date, booking_status)
                VALUES (?, ?, ?, ?, 'Booked')";

        $stmt = $conn->prepare($sql);

        $stmt->bind_param(
            "iiis",
            $student_id,
            $schedule_id,
            $seat_id,
            $booking_date
        );

        try {

            if ($stmt->execute()) {

                $message = "Ticket Booked Successfully!";

            } else {

                $message = "Booking Failed!";

            }

        } catch (mysqli_sql_exception $e) {

            $message = "Booking Failed: Seat may already be booked.";

        }

        $stmt->close();

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Admin Ticket Booking</title>

    <link rel="stylesheet" href="../css/style.css">

    <style>

        .message {
            padding: 12px;
            margin: 15px 0;
            background: #e8f5e9;
            color: #1b5e20;
            border-radius: 5px;
        }

        select {
            padding: 10px;
            width: 100%;
            max-width: 450px;
        }

    </style>

</head>

<body>

<header>

    <h1>EWU Bus Management System</h1>

    <p>Admin Ticket Booking</p>

</header>

<section class="welcome">

    <h2>Ticket Booking Form</h2>

    <?php if (!empty($message)): ?>

        <p class="message">
            <?php echo htmlspecialchars($message); ?>
        </p>

    <?php endif; ?>

    <form method="POST" action="">

        <!-- Student Selection -->

        <label>Student:</label>

        <br><br>

        <select name="student_id" required>

            <option value="">Select Student</option>

            <?php while ($student = $students->fetch_assoc()) { ?>

                <option value="<?php echo (int)$student['user_id']; ?>">

                    <?php
                    echo htmlspecialchars(
                        $student['name'] .
                        ' - ' .
                        $student['email']
                    );
                    ?>

                </option>

            <?php } ?>

        </select>

        <br><br>

        <!-- Schedule Selection -->

        <label>Schedule:</label>

        <br><br>

        <select
            name="schedule_id"
            id="schedule_id"
            required
            onchange="showFare()"
        >

            <option value="">Select Schedule</option>

            <?php while ($schedule = $schedules->fetch_assoc()) { ?>

                <option
                    value="<?php echo (int)$schedule['schedule_id']; ?>"
                    data-distance="<?php echo htmlspecialchars($schedule['distance']); ?>"
                >

                    <?php
                    echo htmlspecialchars(
                        $schedule['route_name'] .
                        ' | ' .
                        $schedule['starting_point'] .
                        ' to ' .
                        $schedule['destination'] .
                        ' | ' .
                        $schedule['travel_date'] .
                        ' | ' .
                        $schedule['departure_time']
                    );
                    ?>

                </option>

            <?php } ?>

        </select>

        <br><br>

        <!-- Seat Selection -->

        <label>Seat:</label>

        <br><br>

        <select name="seat_id" required>

            <option value="">Select Seat</option>

            <?php

            $seats = $conn->query(
                "SELECT seat_id, seat_number, bus_id
                 FROM seat
                 WHERE seat_status = 'Available'
                 ORDER BY bus_id, seat_number"
            );

            while ($seat = $seats->fetch_assoc()) {

            ?>

                <option value="<?php echo (int)$seat['seat_id']; ?>">

                    <?php
                    echo htmlspecialchars(
                        $seat['seat_number'] .
                        ' (Bus ID: ' .
                        $seat['bus_id'] .
                        ')'
                    );
                    ?>

                </option>

            <?php } ?>

        </select>

        <br><br>

        <!-- Fare -->

        <label>Estimated One-Way Fare:</label>

        <h3 id="fare_preview">৳0.00</h3>

        <small>Fare Rate: ৳2 per KM</small>

        <br><br>

        <button type="submit" class="btn">
            Book Ticket
        </button>

    </form>

    <br>

    <a href="view_booking.php">
        View Bookings
    </a>

    <br><br>

    <a href="../admin/dashboard.php">
        Back to Dashboard
    </a>

</section>

<footer>

    <p>EWU Bus Management System | CSE302 Project</p>

</footer>

<script>

function showFare() {

    const schedule =
        document.getElementById('schedule_id');

    const option =
        schedule.options[schedule.selectedIndex];

    const distance =
        parseFloat(option.dataset.distance || 0);

    const fare = distance * 2;

    document.getElementById('fare_preview').textContent =
        '৳' + fare.toFixed(2);

}

</script>

</body>
</html>

<?php

$conn->close();

?>
