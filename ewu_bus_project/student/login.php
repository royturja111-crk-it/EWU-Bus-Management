
<?php
session_start();
require_once '../db_connect.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $student_id_input = preg_replace('/\D/', '', $_POST['student_id'] ?? '');
    $password_input = $_POST['password'] ?? '';

    if (empty($student_id_input)) {

        $error = "Please enter your Student ID!";

    } elseif (empty($password_input)) {

        $error = "Please enter your password!";

    } else {

        // Convert 10-digit Student ID into registration email format.
        // Example: 2024360364 -> 2024-3-60-364

        if (strlen($student_id_input) === 10) {

            $formatted_id =
                substr($student_id_input, 0, 4) . '-' .
                substr($student_id_input, 4, 1) . '-' .
                substr($student_id_input, 5, 2) . '-' .
                substr($student_id_input, 7, 3);

        } else {

            $formatted_id = $student_id_input;

        }

        $email = $formatted_id . "@std.ewubd.edu";

        $sql = "SELECT user_id, name, email, password, role
                FROM user
                WHERE email = ? AND role = 'Student'
                LIMIT 1";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result && $result->num_rows === 1) {

            $student = $result->fetch_assoc();

            if (password_verify($password_input, $student['password'])) {

                session_regenerate_id(true);

                // Store actual database user_id.
                $_SESSION['user_id'] = (int)$student['user_id'];
                $_SESSION['student_name'] = $student['name'];
                $_SESSION['student_email'] = $student['email'];
                $_SESSION['user_role'] = $student['role'];

                header("Location: dashboard.php");
                exit();

            } else {

                $error = "Incorrect Student ID or Password!";

            }

        } else {

            $error = "Student account not found!";

        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Login</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f2f4f8;
        }

        .login-box {
            width: 350px;
            margin: 100px auto;
            padding: 25px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 10px #ccc;
        }

        input {
            width: 100%;
            padding: 11px;
            margin: 10px 0;
            box-sizing: border-box;
        }

        button {
            width: 100%;
            padding: 11px;
            background: #064e3b;
            color: white;
            border: none;
            cursor: pointer;
        }

        .error {
            color: red;
            margin-bottom: 10px;
        }
    </style>
</head>

<body>

<div class="login-box">

    <h2>Student Login</h2>

    <?php if (!empty($error)): ?>

        <p class="error">
            <?= htmlspecialchars($error) ?>
        </p>

    <?php endif; ?>

    <form method="POST">

        <input
            type="text"
            name="student_id"
            placeholder="Student ID"
            required
        >

        <input
            type="password"
            name="password"
            placeholder="Password"
            required
        >

        <button type="submit">
            Login
        </button>

    </form>

</div>

</body>
</html>
