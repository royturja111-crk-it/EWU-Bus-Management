
<?php

require_once __DIR__ . '/student_auth.php';

$user_id = (int)$_SESSION['user_id'];

$message = "";
$error = "";

$rate_per_km = 2;

// Process payment only if a booking has no payment record
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['confirm_payment'])
) {

    $booking_id = (int)($_POST['booking_id'] ?? 0);
    $method = $_POST['payment_method'] ?? '';

    $allowed_methods = ['Cash', 'bKash', 'Nagad'];

    if (
        $booking_id <= 0 ||
        !in_array($method, $allowed_methods, true)
    ) {

        $error = "Invalid payment information!";

    } else {

        try {

            $conn->begin_transaction();

            // Verify that this booking belongs to logged-in user
            $stmt = $conn->prepare(
                "SELECT
                    bk.booking_id,
                    bk.booking_status,
                    r.distance
                 FROM booking bk
                 INNER JOIN schedule s
                    ON bk.schedule_id = s.schedule_id
                 INNER JOIN route r
                    ON s.route_id = r.route_id
                 WHERE bk.booking_id = ?
                   AND bk.user_id = ?
                   AND bk.booking_status IN
                       ('Pending', 'Booked', 'Confirmed')
                 FOR UPDATE"
            );

            $stmt->bind_param("ii", $booking_id, $user_id);
            $stmt->execute();

            $booking = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$booking) {
                throw new Exception(
                    "Booking not found or unavailable!"
                );
            }

            $distance = (float)$booking['distance'];

            if ($distance <= 0) {
                throw new Exception("Invalid route distance!");
            }

            $amount = round($distance * $rate_per_km, 2);

            // Check whether payment already exists
            $stmt = $conn->prepare(
                "SELECT payment_id
                 FROM payment
                 WHERE booking_id = ?
                 FOR UPDATE"
            );

            $stmt->bind_param("i", $booking_id);
            $stmt->execute();

            $existing = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($existing) {
                throw new Exception(
                    "Payment request already exists for this booking!"
                );
            }

            // Create payment only for old bookings without payment
            $payment_date = date('Y-m-d');
            $status = 'Pending';

            $stmt = $conn->prepare(
                "INSERT INTO payment
                (
                    booking_id,
                    amount,
                    payment_date,
                    payment_method,
                    payment_status
                )
                VALUES (?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "idsss",
                $booking_id,
                $amount,
                $payment_date,
                $method,
                $status
            );

            $stmt->execute();
            $stmt->close();

            $conn->commit();

            $message =
                "Payment Request Submitted Successfully! Amount: Tk. "
                . number_format($amount, 2)
                . " | Status: Pending";

        } catch (Throwable $e) {

            $conn->rollback();
            $error = $e->getMessage();

        }
    }
}

// Load logged-in student's bookings and payments
$stmt = $conn->prepare(
    "SELECT
        bk.booking_id,
        bk.booking_status,
        b.bus_number,
        s.travel_date,
        r.distance,
        p.payment_id,
        p.amount,
        p.payment_date,
        p.payment_method,
        p.payment_status
     FROM booking bk
     INNER JOIN schedule s
        ON bk.schedule_id = s.schedule_id
     INNER JOIN bus b
        ON s.bus_id = b.bus_id
     INNER JOIN route r
        ON s.route_id = r.route_id
     LEFT JOIN payment p
        ON bk.booking_id = p.booking_id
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

    <title>Student Payment</title>

    <link rel="stylesheet" href="../css/style.css">

    <style>

        .payment-card {
            background: white;
            padding: 20px;
            margin: 20px 0;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .amount {
            color: #1769aa;
            font-size: 24px;
            font-weight: bold;
        }

        .pending {
            color: orange;
            font-weight: bold;
        }

        .paid {
            color: green;
            font-weight: bold;
        }

        .rejected {
            color: red;
            font-weight: bold;
        }

    </style>

</head>

<body>

<header>

    <h1>EWU Bus Management System</h1>
    <p>Student Payment</p>

</header>

<section class="about">

    <h2>Payment Management</h2>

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

    <p>Fare Rate: ৳2 per KM (One Way)</p>

    <?php if ($result->num_rows > 0): ?>

        <?php while ($row = $result->fetch_assoc()): ?>

            <?php

            $distance = (float)$row['distance'];

            $calculated_amount = round(
                $distance * $rate_per_km,
                2
            );

            $booking_status = $row['booking_status'] ?? '';

            ?>

            <div class="payment-card">

                <h3>
                    Booking ID:
                    <?php echo (int)$row['booking_id']; ?>
                </h3>

                <p>
                    <strong>Bus:</strong>
                    <?php echo htmlspecialchars($row['bus_number']); ?>
                </p>

                <p>
                    <strong>Travel Date:</strong>
                    <?php echo htmlspecialchars($row['travel_date']); ?>
                </p>

                <p>
                    <strong>Distance:</strong>
                    <?php echo number_format($distance, 2); ?> KM
                </p>

                <h2 class="amount">

                    Amount: ৳<?php

                    echo number_format(
                        $row['payment_id']
                            ? (float)$row['amount']
                            : $calculated_amount,
                        2
                    );

                    ?>

                </h2>

                <p>
                    <strong>Booking Status:</strong>
                    <?php echo htmlspecialchars($booking_status); ?>
                </p>

                <?php if (strtolower($booking_status) === 'cancelled'): ?>

                    <p style="color:red;">
                        This booking is cancelled.
                    </p>

                <?php elseif ($row['payment_id']): ?>

                    <p>
                        <strong>Payment Date:</strong>
                        <?php echo htmlspecialchars(
                            $row['payment_date'] ?? 'N/A'
                        ); ?>
                    </p>

                    <p>
                        <strong>Payment Method:</strong>
                        <?php echo htmlspecialchars(
                            $row['payment_method'] ?? 'N/A'
                        ); ?>
                    </p>

                    <p>
                        <strong>Payment Status:</strong>

                        <?php if ($row['payment_status'] === 'Pending'): ?>

                            <span class="pending">Pending</span>

                        <?php elseif ($row['payment_status'] === 'Paid'): ?>

                            <span class="paid">Paid</span>

                        <?php else: ?>

                            <span class="rejected">
                                <?php echo htmlspecialchars(
                                    $row['payment_status'] ?? 'Unknown'
                                ); ?>
                            </span>

                        <?php endif; ?>

                    </p>

                    <?php if ($row['payment_status'] === 'Pending'): ?>

                        <p>
                            Your payment request has already been submitted.
                            Waiting for admin approval.
                        </p>

                    <?php endif; ?>

                <?php elseif (
                    in_array(
                        $booking_status,
                        ['Pending', 'Booked', 'Confirmed'],
                        true
                    )
                ): ?>

                    <form method="POST">

                        <input
                            type="hidden"
                            name="booking_id"
                            value="<?php echo (int)$row['booking_id']; ?>"
                        >

                        <label>Select Payment Method:</label>

                        <br><br>

                        <select name="payment_method" required>

                            <option value="">Select Method</option>
                            <option value="Cash">Cash</option>
                            <option value="bKash">bKash</option>
                            <option value="Nagad">Nagad</option>

                        </select>

                        <br><br>

                        <button
                            type="submit"
                            name="confirm_payment"
                            value="1"
                            class="btn">

                            Submit Payment Request

                        </button>

                    </form>

                <?php else: ?>

                    <p>Payment is not available for this booking.</p>

                <?php endif; ?>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <p>You have no bookings yet.</p>

    <?php endif; ?>

    <br>

    <a class="btn" href="dashboard.php">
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
$conn->close();

?>
