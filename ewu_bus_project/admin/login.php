
<?php

session_start();

require_once '../db_connect.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Find admin from user table
    $sql = "SELECT user_id, name, email, password, role
            FROM user
            WHERE email = ? AND role = 'Admin'";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param("s", $email);

    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 1) {

        $admin = $result->fetch_assoc();

        // Verify password
        if (password_verify($password, $admin['password'])) {

            session_regenerate_id(true);

            // Admin session
            $_SESSION['admin_id'] = $admin['user_id'];

            $_SESSION['admin_name'] = $admin['name'];

            $_SESSION['admin_email'] = $admin['email'];

            $_SESSION['admin_role'] = $admin['role'];

            // Redirect to admin dashboard
            header("Location: dashboard.php");

            exit();

        } else {

            $error = "Invalid Username or Password!";

        }

    } else {

        $error = "Invalid Username or Password!";

    }

    $stmt->close();

}

$conn->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Login - EWU Bus Management</title>

    <link rel="stylesheet" href="../css/style.css">

</head>

<body>

    <header>

        <h1>EWU Bus Management System</h1>

        <p>Admin Panel</p>

    </header>

    <section class="welcome">

        <h2>EWU Admin Login</h2>

        <form method="POST" action="">

            <label>Username:</label>

            <br>

            <input
                type="text"
                name="email"
                placeholder="Enter admin username"
                required
            >

            <br><br>

            <label>Password:</label>

            <br>

            <input
                type="password"
                name="password"
                placeholder="Enter password"
                required
            >

            <br><br>

            <button type="submit" class="btn">
                Login
            </button>

        </form>

        <?php if (!empty($error)): ?>

            <p style="color:red;">
                <?php echo htmlspecialchars($error); ?>
            </p>

        <?php endif; ?>

        <br>

        <a href="../index.php">Back to Home</a>

    </section>

    <footer>

        <p>EWU Bus Management System | Admin Panel</p>

    </footer>

</body>

</html>
