<?php
require_once "functions/auth.php";
require_once "connection/dbconn.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $username = trim($_POST["username"] ?? "");
  $password = $_POST["password"] ?? "";

  if ($username === "" || $password === "") {
    $error = "Please enter username and password.";
  } else {
    $stmt = $conn->prepare("SELECT id, username, password_hash, role, is_active FROM users WHERE username = ? LIMIT 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {
      if ((int)$row["is_active"] !== 1) {
        $error = "Account is disabled.";
      } elseif (password_verify($password, $row["password_hash"])) {
        session_regenerate_id(true);
        $_SESSION["user_id"] = (int)$row["id"];
        $_SESSION["username"] = $row["username"];
        $_SESSION["role"] = $row["role"];

        header("Location: views/pos.php");
        exit;
      } else {
        $error = "Invalid username or password.";
      }
    } else {
      $error = "Invalid username or password.";
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>JVT AGRI-System | Login</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="stylesheet" href="assets/css/adminlte.css" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" crossorigin="anonymous" />
</head>
<body class="login-page bg-body-tertiary">

<div class="login-box">
  <div class="card card-outline card-primary">
    <div class="card-header text-center">
      <b>JVT AGRI-System</b> Login
    </div>
    <div class="card-body">
      <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST">
        <div class="input-group mb-3">
          <input type="text" name="username" class="form-control" placeholder="Username" autocomplete="username" required>
          <div class="input-group-text"><span class="bi bi-person"></span></div>
        </div>

        <div class="input-group mb-3">
          <input type="password" name="password" class="form-control" placeholder="Password" autocomplete="current-password" required>
          <div class="input-group-text"><span class="bi bi-lock"></span></div>
        </div>

        <button type="submit" class="btn btn-primary w-100">Sign In</button>
      </form>

      <hr>
      <a href="register.php" class="text-decoration-none">Register Employee Account</a>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>
<script src="assets/js/adminlte.js"></script>
</body>
</html>
