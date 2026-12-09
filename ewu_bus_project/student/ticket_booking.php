
<?php

require_once __DIR__ . '/student_auth.php';

$user_id = (int)$_SESSION['user_id'];

$message = "";
$error = "";

$selected_schedule = (int)(
    $_GET['schedule_id'] ??
    $_POST['schedule_id'] ??
    0
);

// Confirm booking using Stored Procedure
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['confirm_booking'])
) {

    $schedule_id = (int)($_POST['schedule_id'] ?? 0);
    $seat_id = (int)($_POST['seat_id'] ?? 0);

    $payment_method = $_POST['payment_method'] ?? '';

    $allowed_methods = ['Cash', 'bKash', 'Nagad'];

    if ($schedule_id <= 0 || $seat_id <= 0) {

        $error = "Please select a valid schedule and seat.";

    } elseif (!in_array($payment_method, $allowed_methods, true)) {

        $error = "Please select a valid payment method.";

    } else {

        try {

            // Calculate fare: Distance * 2
            $stmt = $conn->prepare(
                "SELECT r.distance
                 FROM schedule s
                 JOIN route r ON s.route_id = r.route_id
                 WHERE s.schedule_id = ?
                 AND s.travel_date >= CURDATE()"
            );

            $stmt->bind_param("i", $schedule_id);
            $stmt->execute();

            $route = $stmt->get_result()->fetch_assoc();

            $stmt->close();

            if (!$route || $route['distance'] === null) {
                throw new Exception(
                    "Invalid schedule or route distance."
                );
            }

            $distance = (float)$route['distance'];

            if ($distance <= 0) {
                throw new Exception("Invalid route distance.");
            }

            $amount = round($distance * 2, 2);

            // Create booking and payment together
            $stmt = $conn->prepare(
                "CALL create_booking_payment(?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "iiids",
                $user_id,
                $schedule_id,
                $seat_id,
                $amount,
                $payment_method
            );

            $stmt->execute();

            $result = $stmt->get_result();

            $booking = $result
                ? $result->fetch_assoc()
                : null;

            if ($result) {
                $result->free();
            }

            $stmt->close();

            // Clear remaining stored procedure results
            while ($conn->more_results()) {

                if (!$conn->next_result()) {
                    break;
                }

                $extra = $conn->store_result();

                if ($extra instanceof mysqli_result) {
                    $extra->free();
                }
            }

            if (!$booking) {
                throw new Exception(
                    "Booking response not received."
                );
            }

            $booking_id = (int)$booking['booking_id'];

            $message =
                "Ticket booked successfully! Booking ID: "
                . $booking_id
                . " | Fare: Tk. "
                . number_format($amount, 2)
                . " | Payment: "
                . $payment_method
                . " (Pending)";

        } catch (Throwable $e) {

            $error = $e->getMessage();

        }
    }

    $selected_schedule = $schedule_id;
}

// Load available schedules
$sql = "SELECT
            s.schedule_id,
            s.travel_date,
            s.departure_time,
            s.arrival_time,
            b.bus_number,
            r.route_name
        FROM schedule s
        JOIN bus b ON s.bus_id = b.bus_id
        JOIN route r ON s.route_id = r.route_id
        WHERE s.travel_date >= CURDATE()
        ORDER BY s.travel_date, s.departure_time";

$schedules = $conn->query($sql);

// Load selected schedule fare
$selected_fare = null;

if ($selected_schedule > 0) {

    $stmt = $conn->prepare(
        "SELECT r.distance
         FROM schedule s
         JOIN route r ON s.route_id = r.route_id
         WHERE s.schedule_id = ?
         AND s.travel_date >= CURDATE()"
    );

    $stmt->bind_param("i", $selected_schedule);
    $stmt->execute();

    $fare_data = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if ($fare_data && $fare_data['distance'] !== null) {

        $selected_fare = round(
            (float)$fare_data['distance'] * 2,
            2
        );
    }
}

// Load available seats
$available_seats = null;

if ($selected_schedule > 0) {

    $stmt = $conn->prepare(
        "SELECT
            st.seat_id,
            st.seat_number,
            st.seat_type
         FROM seat st
         JOIN schedule s ON s.bus_id = st.bus_id
         WHERE s.schedule_id = ?
         AND s.travel_date >= CURDATE()
         AND st.seat_status = 'Available'
         AND NOT EXISTS (
             SELECT 1
             FROM booking bk
             WHERE bk.schedule_id = s.schedule_id
             AND bk.seat_id = st.seat_id
             AND (
                 bk.booking_status IS NULL
                 OR bk.booking_status NOT IN
                    ('Cancelled', 'Rejected')
             )
         )
         ORDER BY st.seat_number"
    );

    $stmt->bind_param("i", $selected_schedule);
    $stmt->execute();

    $available_seats = $stmt->get_result();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Ticket Booking</title>

    <link rel="stylesheet" href="../css/style.css">

</head>

<body>

<header>

    <h1>EWU Bus Ticket Booking</h1>

</header>

<section class="about">

    <h2>Book Your Ticket</h2>

    <?php if ($message): ?>

        <p style="color:green;">
            <?php echo htmlspecialchars($message); ?>
        </p>

    <?php endif; ?>

    <?php if ($error): ?>

        <p style="color:red;">
            <?php echo htmlspecialchars($error); ?>
        </p>

    <?php endif; ?>

    <form method="POST" action="ticket_booking.php">

        <label>Select Bus Schedule:</label><br>

        <select
            name="schedule_id"
            required
            onchange="this.form.submit()">

            <option value="">Select Schedule</option>

            <?php if ($schedules): ?>

                <?php while ($s = $schedules->fetch_assoc()): ?>

                    <option
                        value="<?php echo (int)$s['schedule_id']; ?>"
                        <?php echo (
                            $selected_schedule == $s['schedule_id']
                        ) ? 'selected' : ''; ?>>

                        <?php echo htmlspecialchars(
                            $s['bus_number'] . ' - ' .
                            $s['route_name'] . ' - ' .
                            $s['travel_date'] . ' - ' .
                            $s['departure_time']
                        ); ?>

                    </option>

                <?php endwhile; ?>

            <?php endif; ?>

        </select>

        <br><br>

        <?php if ($available_seats !== null): ?>

            <?php if ($selected_fare !== null): ?>

                <p>
                    <strong>Ticket Fare:</strong>

                    Tk. <?php echo number_format($selected_fare, 2); ?>

                    <br>

                    <small>
                        Fare = Route Distance × Tk. 2
                    </small>

                </p>

            <?php endif; ?>

            <label>Select Available Seat:</label><br>

            <select name="seat_id" required>

                <option value="">Select Seat</option>

                <?php while ($seat = $available_seats->fetch_assoc()): ?>

                    <option value="<?php echo (int)$seat['seat_id']; ?>">

                        <?php echo htmlspecialchars(
                            $seat['seat_number'] . ' - ' .
                            $seat['seat_type']
                        ); ?>

                    </option>

                <?php endwhile; ?>

            </select>

            <br><br>

            <label>Select Payment Method:</label><br>

            <select name="payment_method" required>

                <option value="">Select Payment Method</option>

                <option value="Cash">Cash</option>
                <option value="bKash">bKash</option>
                <option value="Nagad">Nagad</option>

            </select>

            <br><br>

            <button
                type="submit"
                name="confirm_booking"
                value="1"
                class="btn">

                Confirm Booking

            </button>

        <?php endif; ?>

    </form>

    <br>

    <a class="btn" href="my_tickets.php">
        My Tickets
    </a>

    <br><br>

    <a class="btn" href="payment.php">
        Make Payment
    </a>

    <br><br>

    <a href="dashboard.php">
        Back to Dashboard
    </a>

</section>

</body>
</html>
