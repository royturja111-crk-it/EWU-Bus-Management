
<?php

session_start();

// Admin Login Security
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

require_once '../db_connect.php';

// Count Pending Payments
$pending_count = 0;

$count_sql = "
    SELECT COUNT(*) AS total
    FROM payment
    WHERE payment_status = 'Pending'
";

$count_result = $conn->query($count_sql);

if ($count_result) {
    $count_row = $count_result->fetch_assoc();
    $pending_count = (int)$count_row['total'];
}

$admin_name = htmlspecialchars(
    $_SESSION['admin_name'] ?? 'Admin',
    ENT_QUOTES,
    'UTF-8'
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard - EWU Bus Management</title>

    <link rel="stylesheet" href="../css/style.css">

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f2f5f9;
            margin: 0;
        }

        .header {
            background: #123b65;
            color: white;
            padding: 25px;
            text-align: center;
        }

        .header h1 {
            margin: 5px;
        }

        .navbar {
            background: #1c527e;
            padding: 15px;
            text-align: right;
        }

        .navbar a {
            color: white;
            text-decoration: none;
            margin: 15px;
            font-weight: bold;
        }

        .navbar a:hover {
            text-decoration: underline;
        }

        .container {
            width: 90%;
            max-width: 1400px;
            margin: 30px auto;
        }

        .welcome {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .welcome h2 {
            color: #123b65;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: 0.3s;
        }

        .card:hover {
            transform: translateY(-4px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.15);
        }

        .card h3 {
            color: #123b65;
        }

        .card p {
            color: #555;
            min-height: 35px;
        }

        .card a {
            display: inline-block;
            background: #1769aa;
            color: white;
            text-decoration: none;
            padding: 10px 15px;
            margin: 5px;
            border-radius: 5px;
        }

        .card a:hover {
            background: #0d426e;
        }

        /* Payment Approval Card */

        .approval-card {
            border: 2px solid #e09b22;
            position: relative;
        }

        .approval-card h3 {
            color: #c17b08;
        }

        .approval-card a {
            background: #d88913;
        }

        .approval-card a:hover {
            background: #a96708;
        }

        .pending-badge {
            display: inline-block;
            background: #dc3545;
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
            margin-left: 5px;
        }

        .pending-info {
            font-size: 14px;
            color: #dc3545;
            font-weight: bold;
        }

        .footer {
            background: #123b65;
            color: white;
            text-align: center;
            padding: 15px;
            margin-top: 40px;
        }

        @media(max-width: 900px) {

            .dashboard-grid {
                grid-template-columns: repeat(2, 1fr);
            }

        }

        @media(max-width: 550px) {

            .dashboard-grid {
                grid-template-columns: 1fr;
            }

            .navbar {
                text-align: center;
            }

            .navbar a {
                display: inline-block;
                margin: 8px;
            }

            .container {
                width: 94%;
            }

        }

    </style>

</head>

<body>

<!-- HEADER -->

<div class="header">

    <h1>EWU Bus Management System</h1>

    <h2>Admin Dashboard</h2>

</div>


<!-- NAVIGATION -->

<div class="navbar">

    <a href="../index.php">Home</a>

    <a href="logout.php">Logout</a>

</div>


<!-- MAIN CONTAINER -->

<div class="container">


    <!-- WELCOME SECTION -->

    <div class="welcome">

        <h2>
            Welcome, <?php echo $admin_name; ?>!
        </h2>

        <p>
            Manage all EWU University Bus information
            from this dashboard.
        </p>

    </div>


    <!-- DASHBOARD GRID -->

    <div class="dashboard-grid">


        <!-- 1 DRIVER MANAGEMENT -->

        <div class="card">

            <h3>Driver Management</h3>

            <p>Manage driver information.</p>

            <a href="../driver/add_driver.php">
                Add Driver
            </a>

            <a href="../driver/view_driver.php">
                View Drivers
            </a>

        </div>


        <!-- 2 BUS MANAGEMENT -->

        <div class="card">

            <h3>Bus Management</h3>

            <p>Manage university buses.</p>

            <a href="../bus/add_bus.php">
                Add Bus
            </a>

            <a href="../bus/view_bus.php">
                View Buses
            </a>

        </div>


        <!-- 3 ROUTE MANAGEMENT -->

        <div class="card">

            <h3>Route Management</h3>

            <p>Manage bus routes.</p>

            <a href="../route/add_route.php">
                Add Route
            </a>

            <a href="../route/view_route.php">
                View Routes
            </a>

        </div>


        <!-- 4 BUS STOP MANAGEMENT -->

        <div class="card">

            <h3>Bus Stop Management</h3>

            <p>Manage university bus stops.</p>

            <a href="../bus_stop/add_bus_stop.php">
                Add Bus Stop
            </a>

            <a href="../bus_stop/view_bus_stop.php">
                View Bus Stops
            </a>

        </div>


        <!-- 5 SCHEDULE MANAGEMENT -->

        <div class="card">

            <h3>Schedule Management</h3>

            <p>Manage bus schedules.</p>

            <a href="../schedule/add_schedule.php">
                Add Schedule
            </a>

            <a href="../schedule/view_schedule.php">
                View Schedules
            </a>

        </div>


        <!-- 6 SEAT MANAGEMENT -->

        <div class="card">

            <h3>Seat Management</h3>

            <p>Manage bus seat information.</p>

            <a href="../seat/add_seat.php">
                Add Seat
            </a>

            <a href="../seat/view_seat.php">
                View Seats
            </a>

        </div>


        <!-- 7 STUDENT MANAGEMENT -->

        <div class="card">

            <h3>Student Management</h3>

            <p>Manage student information.</p>

            <a href="../student/register.php">
                Register Student
            </a>

            <a href="../student/dashboard.php">
                Student Dashboard
            </a>

        </div>


        <!-- 8 TICKET BOOKING -->

        <div class="card">

            <h3>Ticket Booking</h3>

            <p>Manage student ticket bookings.</p>

            <a href="../booking/add_booking.php">
                Add Booking
            </a>

            <a href="../booking/view_booking.php">
                View Bookings
            </a>

        </div>


        <!-- 9 PAYMENT MANAGEMENT -->

        <div class="card">

            <h3>Payment Management</h3>

            <p>Manage ticket payment information.</p>

            <a href="../payment/add_payment.php">
                Add Payment
            </a>

            <a href="../payment/view_payment.php">
                View Payments
            </a>

        </div>


        <!-- 10 PAYMENT APPROVAL -->

        <div class="card approval-card">

            <h3>
                Payment Approval

                <?php if ($pending_count > 0): ?>

                    <span class="pending-badge">
                        <?php echo $pending_count; ?>
                    </span>

                <?php endif; ?>

            </h3>

            <p>
                Review Pending Payments and
                Approve or Reject Student Payments.
            </p>

            <p class="pending-info">

                <?php if ($pending_count > 0): ?>

                    <?php echo $pending_count; ?>
                    Pending Payment(s) Need Review!

                <?php else: ?>

                    No Pending Payments.

                <?php endif; ?>

            </p>

            <!-- IMPORTANT: Open Pending Payment List -->

            <a href="../payment/pending_payment.php">

                Approve Pending Payments

            </a>

        </div>


    </div>

</div>


<!-- FOOTER -->

<div class="footer">

    <p>EWU Bus Management System</p>

    <p>CSE302 - Database Systems Project</p>

</div>


</body>

</html>

<?php

$conn->close();

?>
