
<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit();
}

require_once '../db_connect.php';

// Fetch all bookings with student and schedule information
$sql = "SELECT
            b.booking_id,
            b.user_id,
            u.name AS student_name,
            u.email AS student_email,
            b.schedule_id,
            b.seat_id,
            se.seat_number,
            b.booking_date,
            b.booking_status,
            s.travel_date,
            s.departure_time,
            s.arrival_time,
            r.route_name,
            r.starting_point,
            r.destination,
            bus.bus_number
        FROM booking b

        INNER JOIN user u
            ON b.user_id = u.user_id

        INNER JOIN schedule s
            ON b.schedule_id = s.schedule_id

        INNER JOIN seat se
            ON b.seat_id = se.seat_id

        INNER JOIN route r
            ON s.route_id = r.route_id

        INNER JOIN bus
            ON s.bus_id = bus.bus_id

        ORDER BY b.booking_id DESC";

$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>View All Bookings</title>

    <link rel="stylesheet" href="../css/style.css">

    <style>

        body {
            font-family: Arial, sans-serif;
        }

        .booking-container {
            width: 95%;
            margin: 30px auto;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: center;
            white-space: nowrap;
        }

        th {
            background: #163b65;
            color: white;
        }

        tr:nth-child(even) {
            background: #f2f2f2;
        }

        .status {
            font-weight: bold;
        }

        .booked {
            color: green;
        }

        .confirmed {
            color: green;
        }

        .cancelled {
            color: red;
        }

        .action a {
            text-decoration: none;
            margin: 3px;
        }

        .top-links {
            margin: 20px;
            text-align: center;
        }

        .top-links a {
            margin: 10px;
        }

    </style>

</head>

<body>

<header>

    <h1>EWU Bus Management System</h1>

    <h2>Admin Booking Management</h2>

</header>

<div class="booking-container">

    <h2>All Ticket Bookings</h2>

    <table>

        <tr>
            <th>Booking ID</th>
            <th>Student Name</th>
            <th>Student Email</th>
            <th>Schedule ID</th>
            <th>Route</th>
            <th>Bus Number</th>
            <th>Seat Number</th>
            <th>Travel Date</th>
            <th>Departure</th>
            <th>Arrival</th>
            <th>Booking Date</th>
            <th>Status</th>
            <th>Action</th>
        </tr>

        <?php if ($result->num_rows > 0): ?>

            <?php while ($row = $result->fetch_assoc()): ?>

                <tr>

                    <td>
                        <?php echo (int)$row['booking_id']; ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row['student_name']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row['student_email']); ?>
                    </td>

                    <td>
                        <?php echo (int)$row['schedule_id']; ?>
                    </td>

                    <td>
                        <?php
                        echo htmlspecialchars(
                            $row['starting_point'] .
                            ' - ' .
                            $row['destination']
                        );
                        ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row['bus_number']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row['seat_number']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row['travel_date']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row['departure_time']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row['arrival_time']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row['booking_date']); ?>
                    </td>

                    <td class="status">

                        <?php

                        $status = $row['booking_status'];

                        $status_class = strtolower($status ?? '');

                        ?>

                        <span class="<?php echo htmlspecialchars($status_class); ?>">

                            <?php echo htmlspecialchars($status ?? 'Unknown'); ?>

                        </span>

                    </td>

                    <td class="action">

                        <a href="edit_booking.php?id=<?php echo (int)$row['booking_id']; ?>">
                            Edit
                        </a>

                        |

                        <a
                            href="delete_booking.php?id=<?php echo (int)$row['booking_id']; ?>"
                            onclick="return confirm('Are you sure you want to delete this booking?');"
                        >
                            Delete
                        </a>

                    </td>

                </tr>

            <?php endwhile; ?>

        <?php else: ?>

            <tr>

                <td colspan="13">
                    No Bookings Found
                </td>

            </tr>

        <?php endif; ?>

    </table>

</div>

<div class="top-links">

    <a href="add_booking.php">
        Add New Booking
    </a>

    |

    <a href="../admin/dashboard.php">
        Back to Dashboard
    </a>

</div>

<footer>

    <p>EWU Bus Management System | CSE302 Project</p>

</footer>

</body>

</html>

<?php

$conn->close();

?>
