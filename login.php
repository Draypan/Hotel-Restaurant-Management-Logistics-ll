<?php 
include 'config_login.php';
session_start();
$error = '';
$success = '';

include 'audit_log.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, email, password, role FROM users_ WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($id, $db_email, $db_password, $role);
        $stmt->fetch();

        if (password_verify($password, $db_password)) {
            // ✅ Set session values
            $_SESSION['user_id'] = $id;
            $_SESSION['user_email'] = $db_email; 
            $_SESSION['role'] = $role;

            if (isset($_SESSION['user_email'])) {
              logAction($_SESSION['user_email'], 'Login', 'User logged in');
            }

            if ($role === 'admin') {
                header("Location: home.php");
            } elseif ($role === 'driver') {
                header("Location: performance_monitoring.php");
            } else {
                $error = "Invalid role detected.";
            }
            exit;
        } else {
            $error = "Invalid password.";
        }
    } else {
        $error = "User not found.";
    }
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signup'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    $check = $conn->prepare("SELECT id FROM users_ WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $error = "Email already exists!";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO users_ (email, password, role) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $email, $hashed_password, $role);

        if ($stmt->execute()) {
            $success = "Account created successfully. Please log in.";
        } else {
            $error = "Something went wrong. Try again.";
        }
        $stmt->close();
    }
    $check->close();
}
?>

<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Logistics 2</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  </head>
  <body class="bg-light">
    <div class="container py-5">
      <div class="row justify-content-center">
        <div class="col-md-6 mt-5">
          <div class="card shadow-sm">
            <div class="card-body ">
              <h3 class="card-title text-primary mb-3 text-center">Logistics 2</h3>

              <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
              <?php endif; ?>
              <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
              <?php endif; ?>

              <ul class="nav nav-tabs" id="authTabs" role="tablist">
                <li class="nav-item" role="presentation">
                  <button class="nav-link active" id="login-tab" data-bs-toggle="tab" data-bs-target="#login" type="button">Login</button>
                </li>
                <li class="nav-item" role="presentation">
                  <button class="nav-link" id="signup-tab" data-bs-toggle="tab" data-bs-target="#signup" type="button">Sign Up</button>
                </li>
              </ul>
              <div class="tab-content mt-3">
                <div class="tab-pane fade show active" id="login">
                  <form method="POST">
                    <div class="mb-3">
                      <label class="form-label">Email</label>
                      <input type="email" class="form-control" name="email" required>
                    </div>
                    <div class="mb-3">
                      <label class="form-label">Password</label>
                      <input type="password" class="form-control" name="password" required>
                    </div>
                    <button class="btn btn-primary w-100" name="login">Login</button>
                  </form>
                </div>
                <div class="tab-pane fade" id="signup">
                  <form method="POST">
                    <div class="mb-3">
                      <label class="form-label">Email</label>
                      <input type="email" class="form-control" name="email" required>
                    </div>
                    <div class="mb-3">
                      <label class="form-label">Password</label>
                      <input type="password" class="form-control" name="password" required>
                    </div>
                    <div class="mb-3">
                      <label class="form-label">Role</label>
                      <select class="form-select" name="role" required>
                        <option value="driver">Driver</option>
                        <option value="admin">Admin</option>
                      </select>
                    </div>
                    <button class="btn btn-success w-100" name="signup">Create Account</button>
                  </form>
                </div>
              </div>

            </div>
          </div>
          <p class="text-center text-muted mt-2 small">&copy; 2025 Fleet & Transportation Operations. All rights reserved.</p>
        </div>
      </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  </body>
</html>
