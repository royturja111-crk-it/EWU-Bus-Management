
<?php

require_once '../db_connect.php';

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $student_name = trim($_POST['student_name'] ?? '');
    $student_id_input = preg_replace('/\D/', '', $_POST['student_id'] ?? '');
    $password = $_POST['password'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $department = trim($_POST['department'] ?? '');

    // Validate input
    if (empty($student_name) || empty($phone) || empty($department)) {

        $message = "All fields are required!";
        $message_type = "error";

    } elseif (strlen($student_id_input) != 10) {

        $message = "Student ID must contain exactly 10 digits!";
        $message_type = "error";

    } elseif (strlen($password) < 8) {

        $message = "Password must be at least 8 characters!";
        $message_type = "error";

    } else {

        // Format Student ID
        $formatted_id =
            substr($student_id_input, 0, 4) . "-" .
            substr($student_id_input, 4, 1) . "-" .
            substr($student_id_input, 5, 2) . "-" .
            substr($student_id_input, 7, 3);

        // Generate EWU email
        $email = $formatted_id . "@std.ewubd.edu";

        try {

            // Check whether account already exists
            $check = $conn->prepare(
                "SELECT user_id FROM user WHERE email = ?"
            );

            $check->bind_param("s", $email);
            $check->execute();

            $result = $check->get_result();

            if ($result->num_rows > 0) {

                $message = "Student Account Already Exists!";
                $message_type = "error";

            } else {

                // Hash password
                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Insert student into user table
                $sql = "INSERT INTO user
                        (name, email, password, phone, department, role)
                        VALUES (?, ?, ?, ?, ?, 'Student')";

                $stmt = $conn->prepare($sql);

                $stmt->bind_param(
                    "sssss",
                    $student_name,
                    $email,
                    $hashed_password,
                    $phone,
                    $department
                );

                if ($stmt->execute()) {

                    $message = "Registration Successful! Your Email: " . $email;
                    $message_type = "success";

                } else {

                    $message = "Registration Failed!";
                    $message_type = "error";

                }

                $stmt->close();

            }

            $check->close();

        } catch (mysqli_sql_exception $e) {

            $message = "Database Error: " . $e->getMessage();
            $message_type = "error";

        }

    }

}

$conn->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>EWU Student Registration</title>

    <link rel="stylesheet" href="../css/style.css">

    <style>
        .message {
            margin: 15px 0;
            padding: 12px;
            border-radius: 5px;
            text-align: center;
        }

        .success {
            background-color: #d4edda;
            color: #155724;
        }

        .error {
            background-color: #f8d7da;
            color: #721c24;
        }

        input {
            width: 100%;
            max-width: 350px;
            padding: 10px;
            margin-top: 5px;
        }
    </style>

</head>

<body>

<header>

    <h1>EWU Bus Management System</h1>

    <p>Student Registration</p>

</header>

<section class="welcome">

    <h2>Create Student Account</h2>

    <form method="POST" action="">

        <label>Student Name:</label><br>

        <input
            type="text"
            name="student_name"
            placeholder="Enter your name"
            required
        >

        <br><br>

        <label>EWU Student ID:</label><br>

        <input
            type="text"
            id="student_id"
            name="student_id"
            placeholder="2024-3-60-364"
            maxlength="13"
            oninput="formatStudentID(this)"
            required
        >

        <br>

        <small>
            Email:
            <span id="email_preview">
                Your EWU Email will appear here
            </span>
        </small>

        <br><br>

        <label>Password:</label><br>

        <input
            type="password"
            name="password"
            minlength="8"
            placeholder="Minimum 8 characters"
            required
        >

        <br><br>

        <label>Phone:</label><br>

        <input
            type="text"
            name="phone"
            placeholder="Enter phone number"
            required
        >

        <br><br>

        <label>Department:</label><br>

        <input
            type="text"
            name="department"
            placeholder="CSE / EEE / BBA"
            required
        >

        <br><br>

        <button type="submit" class="btn">
            Register
        </button>

    </form>

    <?php if (!empty($message)): ?>

        <p class="message <?php echo htmlspecialchars($message_type); ?>">
            <?php echo htmlspecialchars($message); ?>
        </p>

    <?php endif; ?>

    <p>
        Already have an account?
        <a href="login.php">Login Here</a>
    </p>

    <a href="../index.php">Back to Home</a>

</section>

<footer>

    <p>EWU Bus Management System | CSE302 Project</p>

</footer>

<script>

function formatStudentID(input) {

    let digits = input.value.replace(/\D/g, '');

    digits = digits.substring(0, 10);

    let formatted = '';

    if (digits.length > 0) {
        formatted = digits.substring(0, 4);
    }

    if (digits.length > 4) {
        formatted += '-' + digits.substring(4, 5);
    }

    if (digits.length > 5) {
        formatted += '-' + digits.substring(5, 7);
    }

    if (digits.length > 7) {
        formatted += '-' + digits.substring(7, 10);
    }

    input.value = formatted;

    let email = '';

    if (digits.length > 0) {
        email = formatted + '@std.ewubd.edu';
    }

    document.getElementById('email_preview').textContent =
        email || 'Your EWU Email will appear here';

}

</script>

</body>
</html>
