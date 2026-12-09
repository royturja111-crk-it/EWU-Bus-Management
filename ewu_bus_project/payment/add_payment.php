
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit();
}

require_once '../db_connect.php';

$message = "";

// Function to get bookings without payment
function getBookingsWithoutPayment($conn) {

    $sql = "SELECT
                b.booking_id,
                u.name AS student_name,
                r.route_name,
                r.starting_point,
                r.destination,
                r.distance,
                s.travel_date,
                seat.seat_number
            FROM booking b
            INNER JOIN user u
                ON b.user_id = u.user_id
            INNER JOIN schedule s
                ON b.schedule_id = s.schedule_id
            INNER JOIN route r
                ON s.route_id = r.route_id
            INNER JOIN seat
                ON b.seat_id = seat.seat_id
            WHERE u.role = 'Student'
              AND s.travel_date >= CURDATE()
              AND COALESCE(b.booking_status, 'Booked')
                  NOT IN ('Cancelled', 'Rejected')
              AND NOT EXISTS (
                  SELECT 1
                  FROM payment p
                  WHERE p.booking_id = b.booking_id
              )
            ORDER BY b.booking_id DESC";

    return $conn->query($sql);
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $booking_id = (int)($_POST['booking_id'] ?? 0);
    $payment_method = $_POST['payment_method'] ?? '';

    $payment_date = date('Y-m-d');
    $payment_status = 'Pending';

    $methods = ['Cash', 'bKash', 'Nagad'];

    if (
        $booking_id <= 0 ||
        !in_array($payment_method, $methods, true)
    ) {

        $message = "Invalid payment information!";

    } else {

        // Get booking and route distance
        $sql = "SELECT
                    b.booking_id,
                    r.distance
                FROM booking b
                INNER JOIN user u
                    ON b.user_id = u.user_id
                INNER JOIN schedule s
                    ON b.schedule_id = s.schedule_id
                INNER JOIN route r
                    ON s.route_id = r.route_id
                WHERE b.booking_id = ?
                  AND u.role = 'Student'
                  AND s.travel_date >= CURDATE()
                  AND COALESCE(b.booking_status, 'Booked')
                      NOT IN ('Cancelled', 'Rejected')
                  AND NOT EXISTS (
                      SELECT 1
                      FROM payment p
                      WHERE p.booking_id = b.booking_id
                  )";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $booking_id);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows != 1) {

            $message = "Booking not found or payment already exists!";

        } else {

            $booking = $result->fetch_assoc();

            $distance = (float)$booking['distance'];

            // One-way fare calculation
            $rate_per_km = 2;
            $amount = round($distance * $rate_per_km, 2);

            if ($distance <= 0) {

                $message = "Invalid route distance!";

            } else {

                // Insert payment
                $insert = $conn->prepare(
                    "INSERT INTO payment
                    (booking_id, amount, payment_date,
                     payment_method, payment_status)
                    VALUES (?, ?, ?, ?, ?)"
                );

                $insert->bind_param(
                    "idsss",
                    $booking_id,
                    $amount,
                    $payment_date,
                    $payment_method,
                    $payment_status
                );

                if ($insert->execute()) {

                    $message =
                        "Payment Request Submitted Successfully! " .
                        "Amount: ৳" . number_format($amount, 2) .
                        " | Status: Pending";

                } else {

                    $message = "Payment Failed: " . $insert->error;

                }

                $insert->close();
            }
        }

        $stmt->close();
    }
}

// Refresh booking list
$bookings = getBookingsWithoutPayment($conn);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Add Payment</title>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<header>
    <h1>EWU Bus Management System</h1>
    <p>Payment Management</p>
</header>

<section class="welcome">

    <h2>Add New Payment</h2>

    <p>
        <?php echo htmlspecialchars($message); ?>
    </p>

    <?php if ($bookings && $bookings->num_rows > 0) { ?>

    <form method="POST">

        <label>Select Booking:</label><br>

        <select name="booking_id"
                id="booking_id"
                required
                onchange="calculateFare()">

            <option value="">Select Booking</option>

            <?php while ($booking = $bookings->fetch_assoc()) { ?>

                <option
                    value="<?php echo (int)$booking['booking_id']; ?>"
                    data-distance="<?php echo htmlspecialchars($booking['distance']); ?>"
                >
                    <?php
                    echo htmlspecialchars(
                        'Booking #' . $booking['booking_id'] .
                        ' | ' . $booking['student_name'] .
                        ' | ' . $booking['route_name'] .
                        ' | ' . $booking['travel_date'] .
                        ' | Seat: ' . $booking['seat_number']
                    );
                    ?>
                </option>

            <?php } ?>

        </select>

        <br><br>

        <label>Route Distance:</label>
        <h3 id="distance_preview">0 KM</h3>

        <label>Fare Rate:</label>
        <h3>৳2 per KM</h3>

        <label>Total One-Way Amount:</label>
        <h2 id="amount_preview">৳0.00</h2>

        <br>

        <label>Payment Method:</label><br>

        <select name="payment_method" required>
            <option value="">Select Method</option>
            <option value="Cash">Cash</option>
            <option value="bKash">bKash</option>
            <option value="Nagad">Nagad</option>
        </select>

        <br><br>

        <p>
            Payment Date:
            <?php echo date('d-m-Y'); ?>
        </p>

        <p>
            Payment Status:
            <strong>Pending</strong>
        </p>

        <button type="submit" class="btn">
            Submit Payment
        </button>

    </form>

    <?php } else { ?>

        <p>No unpaid bookings available.</p>

    <?php } ?>

    <br>

    <a href="view_payment.php">View Payments</a>

    <br><br>

    <a href="../admin/dashboard.php">Back to Dashboard</a>

</section>

<footer>
    <p>EWU Bus Management System | CSE302 Project</p>
</footer>

<script>
function calculateFare() {

    const select = document.getElementById('booking_id');
    const option = select.options[select.selectedIndex];

    const distance = parseFloat(option.dataset.distance || 0);
    const amount = distance * 2;

    document.getElementById('distance_preview').textContent =
        distance.toFixed(2) + ' KM';

    document.getElementById('amount_preview').textContent =
        '৳' + amount.toFixed(2);
}
</script>

</body>
</html>

<?php
$conn->close();
?>
