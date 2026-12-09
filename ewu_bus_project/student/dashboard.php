
<?php

require_once __DIR__ . '/student_auth.php';

?>

<!DOCTYPE html>
<html>

<head>

    <title>Student Dashboard - EWU Bus Management</title>

    <link rel="stylesheet" href="../css/style.css">

</head>

<body>

<header>

    <h1>EWU Bus Management System</h1>

    <p>Student Dashboard</p>

</header>


<!-- Welcome Section -->

<section class="welcome">

    <h2>
        Welcome,
        <?php echo htmlspecialchars($_SESSION['student_name']); ?>!
    </h2>

    <p>
        Welcome to EWU Student Bus Management Portal.
    </p>

</section>


<!-- Student Information -->

<section class="about">

    <h2>Student Information</h2>

    <p>
        <strong>Student Email:</strong>

        <?php
        echo htmlspecialchars($_SESSION['student_email']);
        ?>

    </p>


    <!-- Bus Services -->

    <h2>Bus Services</h2>


    <div>

        <h3>1. View Bus Information</h3>

        <p>
            Check available university buses,
            bus numbers and driver information.
        </p>

        <a class="btn" href="bus_information.php">
            View Buses
        </a>

    </div>

    <hr>


    <div>

        <h3>2. View Bus Routes</h3>

        <p>
            Check bus routes, starting points,
            destinations and bus stops.
        </p>

        <a class="btn" href="bus_routes.php">
            View Routes
        </a>

    </div>

    <hr>


    <div>

        <h3>3. View Bus Schedule</h3>

        <p>
            Check bus departure dates,
            departure times and arrival times.
        </p>

        <a class="btn" href="bus_schedule.php">
            View Schedule
        </a>

    </div>

    <hr>


    <div>

        <h3>4. Seat Availability</h3>

        <p>
            Check available seats on university buses.
        </p>

        <a class="btn" href="seat_availability.php">
            Check Seats
        </a>

    </div>

    <hr>


    <!-- Booking Section -->

    <h2>Ticket Management</h2>


    <div>

        <h3>5. Ticket Booking</h3>

        <p>
            Select your bus schedule
            and book your university bus seat.
        </p>

        <a class="btn" href="ticket_booking.php">
            Book Ticket
        </a>

    </div>

    <hr>


    <div>

        <h3>6. My Tickets</h3>

        <p>
            View your booked tickets,
            booking history and cancel tickets.
        </p>

        <a class="btn" href="my_tickets.php">
            My Tickets
        </a>

    </div>

    <hr>


    <!-- Payment Section -->

    <h2>Payment Management</h2>


    <div>

        <h3>7. Payment</h3>

        <p>
            Submit payment requests
            and check your payment status.
        </p>

        <a class="btn" href="payment.php">
            Make Payment
        </a>

    </div>

    <hr>


    <!-- Logout Section -->

    <br><br>

    <a class="btn" href="logout.php">
        Logout
    </a>


</section>


<footer>

    <p>
        EWU Bus Management System | CSE302 Project
    </p>

</footer>

</body>

</html>
