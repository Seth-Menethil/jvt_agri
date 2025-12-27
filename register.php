<?php
require_once "functions/auth.php";
require_once "connection/dbconn.php";
require_once "config/auth_config.php";

$msg = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $admin_pass = $_POST["admin_password"] ?? "";
  $username   = trim($_POST["username"] ?? "");
  $password   = $_POST["password"] ?? "";
  $role       = $_POST["role"] ?? "employee";

  if ($admin_pass !== ADMIN_REG_PASSWORD) {
    $error = "Invalid admin registration password.";
  } elseif ($username === "" || $password === "") {
    $error = "Username and password are required.";
  } elseif (strlen($password) < 4) {
    $error = "Password must be at least 4 characters.";
  } elseif (!in_array($role, ["admin","employee"], true)) {
    $error = "Invalid role.";
  } else {
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $username, $hash, $role);

    if ($stmt->execute()) {
      $msg = "User created successfully. You can now login.";
    } else {
      $error = "Error creating user. Username might already exist.";
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>JVT AGRI-System | Register</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="stylesheet" href="assets/css/adminlte.css" />
</head>
<body class="login-page bg-body-tertiary">

<div class="login-box">
  <div class="card card-outline card-success">
    <div class="card-header text-center">
      <b>Register</b> Employee/Admin
    </div>
    <div class="card-body">

      <?php if ($msg): ?>
        <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST">
        <div class="mb-3">
          <label class="form-label">Admin Registration Password</label>
          <input type="password" name="admin_password" class="form-control" required>
        </div>

        <div class="mb-3">
          <label class="form-label">Username</label>
          <input type="text" name="username" class="form-control" required>
        </div>

        <div class="mb-3">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" required minlength="4">
        </div>

        <div class="mb-3">
          <label class="form-label">Role</label>
          <select name="role" class="form-select">
            <option value="employee" selected>employee</option>
            <option value="admin">admin</option>
          </select>
        </div>

        <button class="btn btn-success w-100" type="submit">Create Account</button>
      </form>

      <hr>
      <a href="index.php" class="text-decoration-none">Back to Login</a>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>
<script src="assets/js/adminlte.js"></script>
</body>
</html>
