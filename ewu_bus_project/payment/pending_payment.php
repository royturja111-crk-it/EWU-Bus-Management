
<?php
session_start();

if (!isset($_SESSION['admin_id']) || $_SESSION['admin_role'] !== 'Admin') {
    header("Location: ../admin/login.php");
    exit();
}

require_once '../db_connect.php';

$sql = "
    SELECT
        p.payment_id,
        p.booking_id,
        p.amount,
        p.payment_date,
        p.payment_method,
        p.payment_status,
        u.name AS student_name,
        u.email,
        u.phone,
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
    WHERE p.payment_status = 'Pending'
    ORDER BY p.payment_id DESC
";

$result = $conn->query($sql);

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Payment Approval</title>

<link rel="stylesheet" href="../css/style.css">

<style>
body {
    background: #f4f6f9;
    font-family: Arial, sans-serif;
    margin: 0;
    padding: 25px;
}

.container {
    max-width: 1300px;
    margin: auto;
    background: white;
    padding: 25px;
    border-radius: 10px;
}

h2 {
    color: #123b65;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
    min-width: 1000px;
}

th, td {
    border: 1px solid #ddd;
    padding: 12px;
    text-align: center;
}

th {
    background: #123b65;
    color: white;
}

.pending {
    color: #d18b00;
    font-weight: bold;
}

.review-btn {
    background: #198754;
    color: white;
    text-decoration: none;
    padding: 9px 13px;
    border-radius: 5px;
}

.review-btn:hover {
    background: #146c43;
}

.back-btn {
    display: inline-block;
    margin-top: 20px;
    background: #123b65;
    color: white;
    padding: 10px 15px;
    text-decoration: none;
    border-radius: 5px;
}

.empty {
    padding: 25px;
    color: #777;
}
</style>
</head>

<body>

<div class="container">

    <h2>Payment Approval</h2>

    <p>Review Pending Payments and Approve or Reject Student Payments.</p>

    <div class="table-wrapper">

    <table>

        <thead>
        <tr>
            <th>Payment ID</th>
            <th>Booking ID</th>
            <th>Student Name</th>
            <th>Email</th>
            <th>Route</th>
            <th>Travel Date</th>
            <th>Seat</th>
            <th>Amount</th>
            <th>Method</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
        </thead>

        <tbody>

        <?php if ($result && $result->num_rows > 0): ?>

            <?php while ($row = $result->fetch_assoc()): ?>

            <tr>

                <td><?php echo e($row['payment_id']); ?></td>

                <td><?php echo e($row['booking_id']); ?></td>

                <td><?php echo e($row['student_name']); ?></td>

                <td><?php echo e($row['email']); ?></td>

                <td>
                    <?php
                    echo e($row['starting_point']) .
                    " - " .
                    e($row['destination']);
                    ?>
                </td>

                <td><?php echo e($row['travel_date']); ?></td>

                <td><?php echo e($row['seat_number']); ?></td>

                <td>
                    ৳<?php echo number_format((float)$row['amount'], 2); ?>
                </td>

                <td><?php echo e($row['payment_method']); ?></td>

                <td class="pending">Pending</td>

                <td>
                    <a class="review-btn"
                       href="edit_payment.php?id=<?php echo (int)$row['payment_id']; ?>">
                        Review
                    </a>
                </td>

            </tr>

            <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="11" class="empty">
                    No Pending Payments Found!
                </td>
            </tr>

        <?php endif; ?>

        </tbody>

    </table>

    </div>

    <a href="../admin/dashboard.php" class="back-btn">
        Back to Dashboard
    </a>

</div>

</body>
</html>

<?php
$conn->close();
?>
