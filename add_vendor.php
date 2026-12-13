<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    echo "Access Denied.";
    exit();
}

$success = '';
$error   = '';

if (isset($_POST['submit'])) {
    $name     = trim($_POST['vendor_name']);
    $email    = trim($_POST['vendor_email']);
    $phone    = trim($_POST['phone_num']);

    if ($name === '' || $email === '') {
        $error = "Vendor name and email are required.";
    } else {
        $stmt = $conn->prepare("INSERT INTO vendors (vendor_name, vendor_email, phone_num) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $email, $phone);
        if ($stmt->execute()) {
            $success = "Vendor added successfully!";
        } else {
            $error = "Failed to add vendor: " . $conn->error;
        }
    }
}

// List existing vendors
$vendors = $conn->query("SELECT * FROM vendors ORDER BY vendor_id DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Add Vendor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
<div class="container">

    <h3>Add Vendor</h3>
    <a href="dashboard.php" class="btn btn-secondary mb-3">← Back</a>

    <?php if ($error)   echo "<div class='alert alert-danger'>$error</div>"; ?>
    <?php if ($success) echo "<div class='alert alert-success'>$success</div>"; ?>

    <form method="POST" class="mb-4">
        <div class="mb-2">
            <input type="text" name="vendor_name" class="form-control" placeholder="Vendor Name" required>
        </div>
        <div class="mb-2">
            <input type="email" name="vendor_email" class="form-control" placeholder="Vendor Email" required>
        </div>
        <div class="mb-2">
            <input type="text" name="phone_num" class="form-control" placeholder="Phone Number">
        </div>
        <button name="submit" class="btn btn-primary">Add Vendor</button>
    </form>

    <h5>Existing Vendors</h5>
    <table class="table table-bordered table-striped">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Created At</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($vendors && $vendors->num_rows > 0): ?>
            <?php while ($v = $vendors->fetch_assoc()): ?>
            <tr>
                <td><?= $v['vendor_id'] ?></td>
                <td><?= htmlspecialchars($v['vendor_name']) ?></td>
                <td><?= htmlspecialchars($v['vendor_email']) ?></td>
                <td><?= htmlspecialchars($v['phone_num'] ?? '-') ?></td>
                <td><?= $v['created_at'] ?></td>
            </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="5" class="text-center">No vendors yet.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>

</div>
</body>
</html>
