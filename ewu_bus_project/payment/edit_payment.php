
<?php
session_start();

if (!isset($_SESSION['admin_id']) || $_SESSION['admin_role'] !== 'Admin') {
    header("Location: ../admin/login.php");
    exit();
}

require_once '../db_connect.php';

$error = "";

$payment_id = (int)($_GET['id'] ?? $_POST['payment_id'] ?? 0);

if ($payment_id <= 0) {
    die("Invalid Payment ID! Please select a payment from Pending Payments.");
}

// Handle Approve / Reject
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    if (!in_array($action, ['Paid', 'Rejected'], true)) {
        $error = "Invalid action!";
    } else {

        try {
            $conn->begin_transaction();

            $stmt = $conn->prepare("
                SELECT
                    p.booking_id,
                    p.payment_status,
                    b.booking_status
                FROM payment p
                INNER JOIN booking b
                    ON p.booking_id = b.booking_id
                WHERE p.payment_id = ?
                FOR UPDATE
            ");

            $stmt->bind_param("i", $payment_id);
            $stmt->execute();

            $payment = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$payment) {
                throw new Exception("Payment not found!");
            }

            $booking_id = (int)$payment['booking_id'];

            if ($payment['payment_status'] !== 'Pending') {
                throw new Exception("This payment has already been reviewed!");
            }

            if (
                $action === 'Paid' &&
                $payment['booking_status'] === 'Cancelled'
            ) {
                throw new Exception(
                    "Cannot approve payment for cancelled booking!"
                );
            }

            // Update payment status
            $update = $conn->prepare("
                UPDATE payment
                SET payment_status = ?
                WHERE payment_id = ?
            ");

            $update->bind_param("si", $action, $payment_id);
            $update->execute();
            $update->close();

            // Synchronize booking status
            if ($action === 'Paid') {

                $booking_status = 'Confirmed';

            } else {

                $booking_status = 'Rejected';
            }

            $booking_update = $conn->prepare("
                UPDATE booking
                SET booking_status = ?
                WHERE booking_id = ?
            ");

            $booking_update->bind_param(
                "si",
                $booking_status,
                $booking_id
            );

            $booking_update->execute();
            $booking_update->close();

            $conn->commit();

            header("Location: pending_payment.php?success=" . $action);
            exit();

        } catch (Throwable $e) {

            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}

// Fetch payment details
$stmt = $conn->prepare("
    SELECT
        p.payment_id,
        p.booking_id,
        p.amount,
        p.payment_date,
        p.payment_method,
        p.payment_status,
        b.booking_status,
        u.name AS student_name,
        u.email,
        u.phone,
        u.department,
        s.travel_date,
        s.departure_time,
        r.starting_point,
        r.destination,
        seat.seat_number
    FROM payment p
    INNER JOIN booking b ON p.booking_id = b.booking_id
    INNER JOIN user u ON b.user_id = u.user_id
    INNER JOIN schedule s ON b.schedule_id = s.schedule_id
    INNER JOIN route r ON s.route_id = r.route_id
    INNER JOIN seat ON b.seat_id = seat.seat_id
    WHERE p.payment_id = ?
");

$stmt->bind_param("i", $payment_id);
$stmt->execute();

$payment = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$payment) {
    die("Payment not found!");
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<title>Review Payment</title>

<link rel="stylesheet" href="../css/style.css">

<style>

body {
    background: #f4f6f9;
    font-family: Arial, sans-serif;
    padding: 25px;
}

.container {
    max-width: 750px;
    margin: auto;
    background: white;
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.1);
}

h2 {
    color: #123b65;
    text-align: center;
}

.details {
    margin-top: 25px;
}

.details p {
    padding: 10px;
    border-bottom: 1px solid #ddd;
}

.details strong {
    display: inline-block;
    width: 155px;
}

.pending {
    color: #d18b00;
    font-weight: bold;
}

.approve, .reject {
    padding: 12px 25px;
    border: none;
    color: white;
    cursor: pointer;
    border-radius: 5px;
    font-size: 15px;
}

.approve {
    background: #198754;
}

.reject {
    background: #dc3545;
}

.approve:hover {
    background: #146c43;
}

.reject:hover {
    background: #bb2d3b;
}

.back {
    display: inline-block;
    margin-top: 25px;
    text-decoration: none;
    background: #123b65;
    color: white;
    padding: 10px 18px;
    border-radius: 5px;
}

.error {
    background: #f8d7da;
    color: #842029;
    padding: 12px;
    border-radius: 5px;
}

.actions {
    display: flex;
    gap: 15px;
    margin-top: 25px;
}

</style>

</head>

<body>

<div class="container">

<h2>Review Student Payment</h2>

<?php if ($error): ?>

    <p class="error"><?php echo e($error); ?></p>

<?php endif; ?>

<div class="details">

    <p>
        <strong>Payment ID:</strong>
        <?php echo e($payment['payment_id']); ?>
    </p>

    <p>
        <strong>Booking ID:</strong>
        <?php echo e($payment['booking_id']); ?>
    </p>

    <p>
        <strong>Student Name:</strong>
        <?php echo e($payment['student_name']); ?>
    </p>

    <p>
        <strong>Email:</strong>
        <?php echo e($payment['email']); ?>
    </p>

    <p>
        <strong>Phone:</strong>
        <?php echo e($payment['phone']); ?>
    </p>

    <p>
        <strong>Department:</strong>
        <?php echo e($payment['department']); ?>
    </p>

    <p>
        <strong>Route:</strong>
        <?php
        echo e($payment['starting_point']) .
        " - " .
        e($payment['destination']);
        ?>
    </p>

    <p>
        <strong>Travel Date:</strong>
        <?php echo e($payment['travel_date']); ?>
    </p>

    <p>
        <strong>Departure:</strong>
        <?php echo e($payment['departure_time']); ?>
    </p>

    <p>
        <strong>Seat Number:</strong>
        <?php echo e($payment['seat_number']); ?>
    </p>

    <p>
        <strong>Amount:</strong>
        ৳<?php echo number_format((float)$payment['amount'], 2); ?>
    </p>

    <p>
        <strong>Payment Method:</strong>
        <?php echo e($payment['payment_method']); ?>
    </p>

    <p>
        <strong>Payment Date:</strong>
        <?php echo e($payment['payment_date']); ?>
    </p>

    <p>
        <strong>Payment Status:</strong>

        <span class="pending">
            <?php echo e($payment['payment_status']); ?>
        </span>
    </p>

    <p>
        <strong>Booking Status:</strong>
        <?php echo e($payment['booking_status']); ?>
    </p>

</div>

<?php if ($payment['payment_status'] === 'Pending'): ?>

    <form method="POST"
          onsubmit="return confirm('Are you sure you want to update this payment?');">

        <input type="hidden"
               name="payment_id"
               value="<?php echo (int)$payment_id; ?>">

        <div class="actions">

            <button
                type="submit"
                name="action"
                value="Paid"
                class="approve">

                Approve Payment

            </button>

            <button
                type="submit"
                name="action"
                value="Rejected"
                class="reject">

                Reject Payment

            </button>

        </div>

    </form>

<?php else: ?>

    <p><strong>This payment has already been reviewed.</strong></p>

<?php endif; ?>

<a href="pending_payment.php" class="back">
    Back to Pending Payments
</a>

<br>

<a href="view_payment.php" class="back">
    View All Payments
</a>

</div>

</body>
</html>

<?php
$conn->close();
?>
