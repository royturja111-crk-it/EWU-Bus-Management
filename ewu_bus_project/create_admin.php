
<?php

include 'db_connect.php';

$admin_name = "EWU Admin";
$email = "admin@ewu.edu";
$password = "Admin@123";
$phone = "01700000000";

$check = $conn->prepare("SELECT admin_id FROM Admin WHERE email = ?");
$check->bind_param("s", $email);
$check->execute();

$result = $check->get_result();

if ($result->num_rows > 0) {

    echo "Admin Account Already Exists!";

} else {

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    $sql = "INSERT INTO Admin
            (admin_name, email, password, phone)
            VALUES (?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "ssss",
        $admin_name,
        $email,
        $hashed_password,
        $phone
    );

    if ($stmt->execute()) {

        echo "Admin Account Created Successfully!";

    } else {

        echo "Error: " . $stmt->error;

    }

    $stmt->close();
}

$check->close();
$conn->close();

?>
