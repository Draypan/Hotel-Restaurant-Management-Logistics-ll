<?php
session_start();
include 'config_login.php';
include 'audit_log.php';

if (!isset($_POST['action'])) {
    header('Location: user_management.php');
    exit;
}

$action = $_POST['action'];
$currentUserEmail = $_SESSION['user_email'] ?? 'Unknown User';

if ($action === 'create') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $role = trim($_POST['role']);

    if ($email && $password && $role) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO users_ (email, password, role) VALUES (?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("sss", $email, $hashedPassword, $role);
            if ($stmt->execute()) {
                $_SESSION['message'] = "✅ User created successfully!";
                logAction($currentUserEmail, 'Create User', "Created user: $email with role: $role");
            } else {
                $_SESSION['error'] = "❌ Error inserting user: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $_SESSION['error'] = "❌ Prepare failed: " . $conn->error;
        }
    } else {
        $_SESSION['error'] = "⚠️ All fields are required!";
    }

    header('Location: user_management.php');
    exit;
}

elseif ($action === 'edit') {
    $id = $_POST['id'];
    $email = trim($_POST['email']);
    $role = trim($_POST['role']);
    $password = trim($_POST['password']);

    if ($password) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users_ SET email=?, role=?, password=? WHERE id=?");
        $stmt->bind_param("sssi", $email, $role, $hashed, $id);
    } else {
        $stmt = $conn->prepare("UPDATE users_ SET email=?, role=? WHERE id=?");
        $stmt->bind_param("ssi", $email, $role, $id);
    }

    if ($stmt->execute()) {
        $_SESSION['message'] = "✅ User updated successfully!";
        logAction($currentUserEmail, 'Edit User', "Edited user ID: $id (new email: $email, role: $role)");
    } else {
        $_SESSION['error'] = "❌ Update failed: " . $stmt->error;
    }

    $stmt->close();
    header('Location: user_management.php');
    exit;
}

elseif ($action === 'delete') {
    $id = $_POST['id'];

    $stmt = $conn->prepare("DELETE FROM users_ WHERE id=?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $_SESSION['message'] = "🗑️ User deleted successfully!";
        logAction($currentUserEmail, 'Delete User', "Deleted user ID: $id");
    } else {
        $_SESSION['error'] = "❌ Delete failed: " . $stmt->error;
    }

    $stmt->close();
    header('Location: user_management.php');
    exit;
}
?>
