<?php
session_start();
include 'config-fleet.php';
include 'audit_log.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

$possibleCols = ['username', 'name', 'full_name', 'email'];
$userDisplayCol = null;

try {
    $colStmt = $pdo->query("SHOW COLUMNS FROM users");
    $columns = $colStmt->fetchAll(PDO::FETCH_COLUMN, 0);
    foreach ($possibleCols as $c) {
        if (in_array($c, $columns)) {
            $userDisplayCol = $c;
            break;
        }
    }
} catch (Exception $e) {
    $userDisplayCol = null;
}

$stmt = $pdo->query("SELECT * FROM audit_logs ORDER BY created_at DESC");
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$userFetchStmt = null;
if ($userDisplayCol) {
    $sql = "SELECT id, " . $userDisplayCol . " AS display_name FROM users WHERE id = ?";
    $userFetchStmt = $pdo->prepare($sql);
}

function getUserDisplayName($pdo, $userFetchStmt, $userDisplayCol, $user_id) {
    if ($userDisplayCol && $userFetchStmt) {
        $userFetchStmt->execute([$user_id]);
        $r = $userFetchStmt->fetch(PDO::FETCH_ASSOC);
        if ($r && !empty($r['display_name'])) {
            return $r['display_name'];
        }
    }
    return "User #{$user_id}";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Fleet & Transport Operations</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}
    
body {
    background: linear-gradient(135deg, #eef2ff 0%, #fef3c7 100%);
    padding: 20px;
    min-height: 100vh;
}
  
.nav-container {
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}
        
.navbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 20px;
    height: 70px;
}

.logo {
    font-size: 1.5rem;
    font-weight: bold;
    color: #2c3e50;
    text-decoration: none;
}
        
.nav-menu {
    display: flex;
    list-style: none;
    gap: 30px;
}
        
.nav-link {
    text-decoration: none;
    color: #34495e;
    font-weight: 500;
    padding: 10px 0;
    position: relative;
    transition: color 0.3s;
}
        
.nav-link:hover {
    color: #3498db;
}
                
.nav-link::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 0;
    height: 3px;
    background-color: #3498db;
    transition: width 0.3s;
}
        
.nav-link:hover::after {
    width: 100%;
}
        
.hamburger {
    display: none;
    cursor: pointer;
    flex-direction: column;
    justify-content: space-between;
    width: 30px;
    height: 21px;
}
        
.hamburger span {
    height: 3px;
    width: 100%;
    background-color: #2c3e50;
    border-radius: 3px;
    transition: all 0.3s;
}
        
@media (max-width: 768px) {
    .hamburger {
    display: flex;
}

.nav-menu {
    position: fixed;
    left: -100%;
    top: 70px;
    flex-direction: column;
    background-color: #fff;
    width: 100%;
    text-align: center;
    transition: 0.3s;
    box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
    padding: 20px 0;
    gap: 0;
}
            
.nav-menu.active {
    left: 0;
    }
            
.nav-item {
    margin: 15px 0;
    }
}

.logout-btn {
  all: unset;
  display: flex;
  align-items: center;
  justify-content: center;
  width: 2.5rem;
  height: 2.5rem;
  background-color: #f9fafb;
  border-radius: 1rem;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
  cursor: pointer;
  transition: all 0.3s ease;
}


.logout-btn:hover {
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15); 
}

.logout-icon {
    width: 1.75rem;
    height: 1.75rem;
    color: #1f2937;
    transition: all 0.3s ease-in-out;
}

.logout-btn:hover .logout-icon {
    color: #ef4444; 
    transform: translateX(4px); 
}

::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}

::-webkit-scrollbar-thumb {
    background-color: rgba(100, 116, 139, 0.5);
    border-radius: 4px;
}

.container {
    width: 95%;
    max-width: 1200px;
    max-height: 500px;
    margin: 4rem auto;
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(10px);
    border-radius: 16px;
    box-shadow: 0 6px 18px rgba(0,0,0,0.1);
    padding: 2rem 2.5rem;
    overflow-x: auto;  
}

.container h2 {
    font-size: 1.9rem;
    font-weight: 700;
    color: #1f2937;
    text-align: center;
    margin-bottom: 2rem;
    position: relative;
    letter-spacing: 0.5px;
}
        
table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 10px 12px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

th {
    color: white;
    background: linear-gradient(90deg, #007bff, #00bcd4);
    text-transform: uppercase;
    font-size: 0.85rem;
    letter-spacing: 0.04em;
}

tr:hover {
    background-color: #f7fbff;
}

.timestamp {
    color: #777;
    font-size: 0.9em;
}
.small {
    font-size: 0.85rem;
    color: #555;
}

.footer {
    margin-top: 7rem;
    border-top: 1px solid #34495e;
    color: #2c3e50;
    padding: 40px 20px;
    bottom: 0;
}

.footer-container {
    max-width: 1200px;
    margin: 0 auto;
    display: flex;
    flex-wrap: wrap;
    gap: 40px;
    justify-content: space-between;
    align-content: center;
    justify-content: center;
}

.footer-section {
    flex: 1 1 200px;
    min-width: 200px;
}

.footer-section h3 {
    color: #3498db;
    margin-bottom: 15px;
    margin-left: 5rem;
}

.footer-section p,
.footer-section a {
    font-size: 14px;
    line-height: 1.6;
    color: #2c3e50;
    text-decoration: none;
    margin-left: 5rem;
    margin-bottom: 0.6rem;
}

.footer-section a:hover {
    color: #3498db;
}

.footer-links ul {
    list-style: none;
    padding: 0;
}

.footer-links li {
    margin-bottom: 10px;
}

.footer-bottom {
    text-align: center;
    margin-top: 30px;
    font-size: 13px;
    border-top: 1px solid #34495e;
    padding-top: 20px;
    color: #2c3e50;
}

@media (max-width: 600px) {
.footer-container {
    flex-direction: column;
    gap: 30px;
}

.footer-section {
    min-width: auto;
}
}
</style>
</head>
<body class="bg-gray-50 min-h-screen">
    <div class="nav-container">
        <nav class="navbar">
            <a href="home.php" class="logo">Logistics II</a>
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="home.php" class="nav-link">Dashboard</a>
                </li>
                <li class="nav-item">
                    <a href="fleet-management.php" class="nav-link">Fleet Management</a>
                </li>
                </li>
                <li class="nav-item">
                    <a href="vehicle-reservation-dispatch.php" class="nav-link">Reservations</a>
                </li>
                <li class="nav-item">
                    <a href="driver-trip-performance-monitoring.php" class="nav-link">Drivers & Trips</a>
                </li>
                <li class="nav-item">
                    <a href="transport-cost-analysis-optimization.php" class="nav-link">Cost Analysis</a>
                </li>
                <li class="nav-item">
                    <a href="user_management.php" class="nav-link">User Management</a>
                </li>
                <li class="nav-item">
                    <a href="audit-log.php" class="nav-link">Audit Logs</a>
                </li>
            </ul>
            
<button class="logout-btn" onclick="window.location.href='logout.php'">
  <svg xmlns="http://www.w3.org/2000/svg" 
       fill="none" viewBox="0 0 24 24" 
       stroke-width="2" stroke="currentColor" 
       class="logout-icon">
    <path stroke-linecap="round" stroke-linejoin="round" 
          d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6A2.25 2.25 0 005.25 5.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
  </svg>
</button>
        
<div class="hamburger">
    <span></span>
    <span></span>
    <span></span>
</div>
</nav>
</div>

<div class="container">
    <h2>Audit Logs</h2>
    <table>
    <thead>
        <tr>
            <th>User Email</th>
            <th>Action</th>
            <th>Details</th>
            <th>Date</th>
        </tr>
    </thead>
<tbody>
  <?php foreach ($logs as $log): ?>
  <tr>
      <td class="small"><?= htmlspecialchars($log['user_email'] ?? 'Unknown') ?></td>
      <td><?= htmlspecialchars($log['action']) ?></td>
      <td><?= htmlspecialchars($log['details']) ?></td>
      <td class="timestamp"><?= htmlspecialchars($log['created_at']) ?></td>
  </tr>
  <?php endforeach; ?>
  <?php if (empty($logs)): ?>
  <tr><td colspan="5" class="small">No audit logs available.</td></tr>
  <?php endif; ?>
</tbody>

    </table>
</div>

<footer class="footer">
  <div class="footer-container">
    <div class="footer-section">
      <h3 class="">Fleet & Transportation Operations</h3>
      <p>Manage vehicles, drivers, and trips in one place. Our system helps track reservations, monitor performance, and analyze transport costs for smarter decisions.</p>
    </div>

    <div class="footer-section footer-links ml-20">
      <h3>Quick Access</h3>
      <ul>
        <li><a href="home.php">Dashboard</a></li>
        <li><a href="fleet-management.php">Fleet Management</a></li>
        <li><a href="vehicle-reservation-dispatch.php">Reservations</a></li>
        <li><a href="driver-trip-performance-monitoring.php">Drivers & Trips</a></li>
        <li><a href="transport-cost-analysis-optimization.php">Cost Analysis</a></li>
      </ul>
    </div>

    <div class="footer-section">
        <h3>Contact Us</h3>
        <p>Email: info@logistics2.ph</p>
        <p>Phone: +63 917 456 7821</p>
        <p>Address: Bestlink College of the Philippines
        #1071 Brgy. Kaligayahan, Quirino Highway
        Novaliches Quezon City, Philippines 1123
        </p>
    </div>
  </div>
  
  <div class="footer-bottom">
    &copy; 2025 Fleet & Transportation Operations. All rights reserved.
  </div>
</footer>

<script>
    const hamburger = document.querySelector('.hamburger');
    const navMenu = document.querySelector('.nav-menu');
        
    hamburger.addEventListener('click', () => {
    navMenu.classList.toggle('active');
});
</script>
</body>
</html>
