
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit();
}

require_once '../db_connect.php';

// Fetch payment information using the correct database relationships
$sql = "
    SELECT
        p.payment_id,
        p.booking_id,
        p.amount,
        p.payment_date,
        p.payment_method,
        p.payment_status,
        u.name AS student_name,
        u.email AS student_email,
        s.travel_date,
        s.departure_time,
        r.route_name,
        r.starting_point,
        r.destination,
        se.seat_number
    FROM payment p
    INNER JOIN booking b ON p.booking_id = b.booking_id
    INNER JOIN user u ON b.user_id = u.user_id
    INNER JOIN schedule s ON b.schedule_id = s.schedule_id
    INNER JOIN route r ON s.route_id = r.route_id
    LEFT JOIN seat se ON b.seat_id = se.seat_id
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Payments</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 25px;
        }

        .container {
            max-width: 1200px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        h2 {
            text-align: center;
            color: #263238;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            white-space: nowrap;
        }

        th, td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: center;
        }

        th {
            background: #007bff;
            color: white;
        }

        tr:nth-child(even) {
            background: #f2f2f2;
        }

        .status {
            font-weight: bold;
        }

        .paid {
            color: green;
        }

        .pending {
            color: #d18b00;
        }

        .rejected {
            color: red;
        }

        .back-btn {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 18px;
            background: #333;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }

        .back-btn:hover {
            background: #555;
        }
    </style>
</head>

<body>

<div class="container">

    <h2>Payment Records</h2>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Payment ID</th>
                    <th>Booking ID</th>
                    <th>Student Name</th>
                    <th>Student Email</th>
                    <th>Route</th>
                    <th>Travel Date</th>
                    <th>Departure</th>
                    <th>Seat</th>
                    <th>Amount (৳)</th>
                    <th>Payment Date</th>
                    <th>Method</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($result && $result->num_rows > 0): ?>

                    <?php while ($row = $result->fetch_assoc()): ?>

                        <?php
                        $statusClass = strtolower($row['payment_status']);
                        ?>

                        <tr>
                            <td><?php echo e($row['payment_id']); ?></td>
                            <td><?php echo e($row['booking_id']); ?></td>
                            <td><?php echo e($row['student_name']); ?></td>
                            <td><?php echo e($row['student_email']); ?></td>

                            <td>
                                <?php
                                echo e($row['starting_point']) . " → " .
                                     e($row['destination']);
                                ?>
                            </td>

                            <td><?php echo e($row['travel_date']); ?></td>
                            <td><?php echo e($row['departure_time']); ?></td>
                            <td><?php echo e($row['seat_number'] ?? 'N/A'); ?></td>
                            <td><?php echo number_format((float)$row['amount'], 2); ?></td>
                            <td><?php echo e($row['payment_date']); ?></td>
                            <td><?php echo e($row['payment_method']); ?></td>

                            <td class="status <?php echo e($statusClass); ?>">
                                <?php echo e($row['payment_status']); ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="12">No payment records found.</td>
                    </tr>

                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <a href="../admin/dashboard.php" class="back-btn">Back to Dashboard</a>

</div>

</body>
</html>

<?php
$conn->close();
?>
