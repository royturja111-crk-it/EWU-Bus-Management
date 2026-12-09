
<?php

require_once __DIR__ . '/student_auth.php';

$user_id = (int)$_SESSION['user_id'];

$stmt = $conn->prepare(
    "SELECT
        bk.booking_id,
        bk.booking_date,
        bk.booking_status,
        st.seat_number,
        b.bus_number,
        r.route_name,
        s.travel_date,
        s.departure_time,
        s.arrival_time
     FROM booking bk
     JOIN schedule s ON bk.schedule_id = s.schedule_id
     JOIN bus b ON s.bus_id = b.bus_id
     JOIN route r ON s.route_id = r.route_id
     JOIN seat st ON bk.seat_id = st.seat_id
     WHERE bk.user_id = ?
     ORDER BY bk.booking_id DESC"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Tickets</title>

    <link rel="stylesheet" href="../css/style.css">

</head>

<body>

<header>

    <h1>EWU Bus Management System</h1>
    <p>My Tickets</p>

</header>

<section class="about">

    <h2>My Booking History</h2>

    <?php if (isset($_SESSION['ticket_message'])): ?>

        <p style="color:green;">
            <?php
            echo htmlspecialchars($_SESSION['ticket_message']);
            unset($_SESSION['ticket_message']);
            ?>
        </p>

    <?php endif; ?>

    <?php if ($result->num_rows > 0): ?>

        <?php while ($ticket = $result->fetch_assoc()): ?>

            <div class="payment-card">

                <h3>
                    Booking ID:
                    <?php echo (int)$ticket['booking_id']; ?>
                </h3>

                <p>
                    Bus:
                    <?php echo htmlspecialchars($ticket['bus_number']); ?>
                </p>

                <p>
                    Route:
                    <?php echo htmlspecialchars($ticket['route_name']); ?>
                </p>

                <p>
                    Seat:
                    <?php echo htmlspecialchars($ticket['seat_number']); ?>
                </p>

                <p>
                    Travel Date:
                    <?php echo htmlspecialchars($ticket['travel_date']); ?>
                </p>

                <p>
                    Departure:
                    <?php echo htmlspecialchars($ticket['departure_time']); ?>
                </p>

                <p>
                    Arrival:
                    <?php echo htmlspecialchars($ticket['arrival_time']); ?>
                </p>

                <p>
                    Booking Date:
                    <?php echo htmlspecialchars(
                        $ticket['booking_date'] ?? 'N/A'
                    ); ?>
                </p>

                <p>
                    Booking Status:
                    <strong>
                        <?php echo htmlspecialchars(
                            $ticket['booking_status'] ?? 'Unknown'
                        ); ?>
                    </strong>
                </p>

                <?php if (
                    strtolower($ticket['booking_status'] ?? '') !== 'cancelled'
                ): ?>

                    <form
                        method="POST"
                        action="cancel_ticket.php"
                        onsubmit="return confirm('Are you sure you want to cancel this ticket?');">

                        <input
                            type="hidden"
                            name="booking_id"
                            value="<?php echo (int)$ticket['booking_id']; ?>"
                        >

                        <button type="submit" class="btn">
                            Cancel Ticket
                        </button>

                    </form>

                <?php endif; ?>

            </div>

            <hr>

        <?php endwhile; ?>

    <?php else: ?>

        <p>You have not booked any tickets yet.</p>

    <?php endif; ?>

    <a class="btn" href="ticket_booking.php">
        Book New Ticket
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

<footer>

    <p>EWU Bus Management System | CSE302 Project</p>

</footer>

</body>
</html>

<?php
$stmt->close();
?>

