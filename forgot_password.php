<?php
include 'db.php';

$success = '';
$error   = '';

if (isset($_POST['reset'])) {
    $email       = trim($_POST['email']);
    $newPassword = trim($_POST['new_password']);
    $confirm     = trim($_POST['confirm_password']);

    if ($newPassword !== $confirm) {
        $error = "Passwords do not match.";
    } elseif (strlen($newPassword) < 4) {
        $error = "Password must be at least 4 characters.";
    } else {
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $stmt2 = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
            $stmt2->bind_param("ss", $newPassword, $email);
            $stmt2->execute();
            $success = "Password updated successfully! <a href='index.php'>Login here</a>";
        } else {
            $error = "No account found with that email.";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Forgot Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <h1 class="text-center text-primary fw-bold mb-4">Team Rico IT Support Management</h1>

    <div class="row justify-content-center">
        <div class="col-md-4">

            <h3 class="mb-3">Reset Password</h3>

            <?php if ($error)   echo "<div class='alert alert-danger'>$error</div>"; ?>
            <?php if ($success) echo "<div class='alert alert-success'>$success</div>"; ?>

            <form method="POST">
                <input type="email" name="email" class="form-control mb-2" placeholder="Your Email" required>
                <input type="password" name="new_password" class="form-control mb-2" placeholder="New Password" required>
                <input type="password" name="confirm_password" class="form-control mb-3" placeholder="Confirm New Password" required>
                <button name="reset" class="btn btn-warning w-100">Reset Password</button>
            </form>

            <div class="mt-3 text-center">
                <a href="index.php">← Back to Login</a>
            </div>

        </div>
    </div>
</div>
</body>
</html>
