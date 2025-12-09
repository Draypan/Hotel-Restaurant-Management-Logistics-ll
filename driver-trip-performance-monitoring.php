<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

include 'config-fleet.php';
include 'audit_log.php';

if ($_POST['assign_driver'] ?? '' === '1') {
    $tripId = $_POST['trip_id'] ?? '';
    $driverId = $_POST['driver_id'] ?? '';

    if ($tripId && $driverId) {
        $stmt = $pdo->prepare("UPDATE reservations SET driver_id = ?, status = 'Approved' WHERE id = ?");
        $stmt->execute([$driverId, $tripId]);

        $pdo->prepare("UPDATE drivers SET status = 'Unavailable' WHERE id = ?")->execute([$driverId]);

        logAction($_SESSION['user_id'], 'Assign Driver', "Assigned Driver ID $driverId to Trip ID $tripId");
        $success = "Driver successfully assigned to Trip #$tripId!";
        header('Location: driver-trip-performance-monitoring.php?msg=' . urlencode($success));
        exit;
    } else {
        $error = "Please select both a driver and a trip.";
    }
}

if ($_POST['unassign_driver'] ?? '' === '1') {
    $tripId = $_POST['trip_id'] ?? '';
    $pdo->prepare("UPDATE reservations SET driver_id = NULL, status = 'Pending' WHERE id = ?")->execute([$tripId]);

    logAction($_SESSION['user_id'], 'Unassign Driver', "Unassigned driver from Trip ID $tripId");
    $success = "Driver unassigned from Trip #$tripId.";
    header('Location: driver-trip-performance-monitoring.php?msg=' . urlencode($success));
    exit;
}

if ($_POST['update_performance'] ?? '' === '1') {
    $id = $_POST['reservation_id'];
    $incidents = trim($_POST['incidents'] ?? '');
    $feedback = trim($_POST['feedback'] ?? '');
    
    $updates = [];
    $params = [];
    if ($incidents !== '') {
        $updates[] = 'incidents = ?';
        $params[] = $incidents;
    }
    if ($feedback !== '') {
        $updates[] = 'feedback = ?';
        $params[] = $feedback;
    }
    if (!empty($updates)) {
        $sql = "UPDATE reservations SET " . implode(', ', $updates) . " WHERE id = ?";
        $params[] = $id;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        logAction($_SESSION['user_id'], 'Update Trip Performance', "Updated performance for Trip ID $id");
        $success = "Performance data (incidents/feedback) updated for trip ID $id!";
    } else {
        $success = "No changes made.";
    }
    header('Location: driver-trip-performance-monitoring.php?msg=' . urlencode($success));
    exit;
}

$driverStats = $pdo->query("
    SELECT 
        d.id, d.name, d.license_number, d.status,
        COUNT(r.id) as total_trips,
        SUM(CASE WHEN r.status = 'Completed' THEN 1 ELSE 0 END) as completed_trips,
        COALESCE(SUM(CASE WHEN r.status = 'Completed' AND r.on_time = 1 THEN 1 ELSE 0 END), 0) as on_time_trips,
        COALESCE(SUM(CASE WHEN r.incidents IS NOT NULL AND r.incidents != '' THEN 1 ELSE 0 END), 0) as incidents_count,
        CASE 
            WHEN SUM(CASE WHEN r.status = 'Completed' THEN 1 ELSE 0 END) > 0 
            THEN ROUND((SUM(CASE WHEN r.status = 'Completed' AND r.on_time = 1 THEN 1 ELSE 0 END) / SUM(CASE WHEN r.status = 'Completed' THEN 1 ELSE 0 END)) * 100, 2) 
            ELSE 0 
        END as on_time_percentage
    FROM drivers d 
    LEFT JOIN reservations r ON d.id = r.driver_id 
    GROUP BY d.id, d.name, d.license_number, d.status
    ORDER BY total_trips DESC, name ASC
")->fetchAll(PDO::FETCH_ASSOC);

$recentTrips = $pdo->query("
    SELECT r.*, v.plate_number, d.name as driver_name, d.status as driver_status
    FROM reservations r 
    JOIN vehicles v ON r.vehicle_id = v.id 
    LEFT JOIN drivers d ON r.driver_id = d.id 
    WHERE r.trip_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) 
      OR r.status IN ('Approved', 'Pending')  
    ORDER BY r.trip_date DESC, r.created_at DESC
    LIMIT 50
")->fetchAll(PDO::FETCH_ASSOC);

$totalTrips = $pdo->query("SELECT COUNT(*) FROM reservations")->fetchColumn();
$completedTrips = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status='Completed'")->fetchColumn();
$avgOnTime = $pdo->query("
    SELECT CASE 
        WHEN COUNT(*) > 0 THEN ROUND(AVG(on_time) * 100, 2) 
        ELSE 0 
    END 
    FROM reservations WHERE status='Completed'
")->fetchColumn();
$totalIncidents = $pdo->query("SELECT COUNT(*) FROM reservations WHERE incidents IS NOT NULL AND incidents != ''")->fetchColumn();
$activeTrips = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status IN ('Pending', 'Approved')")->fetchColumn();

$message = $_GET['msg'] ?? '';
?>
 
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fleet & Transport Operations</title>
    <link rel="stylesheet" href="vehicle-reservation-dispatc.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
    background-color: #f5f5f5;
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
    width: 2.5rem;
    height: 2.5rem;
    display: flex;
    align-items: center;
    justify-content: center;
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

.fleet-head {
    text-align: center;
    margin: 3rem auto 2rem auto;
    max-width: 800px;
    color: #111827;
}

.fleet-head h2 {
    font-size: 2.3rem;
    font-weight: 800;
    text-shadow: 1px 1px #60a5fa;
}

.fleet-head p {
    color: #374151;
    margin-top: 1rem;
}

.summary-card { 
    background: white; 
    padding: 15px; 
    margin: 10px 0; 
    border-radius: 5px; 
    box-shadow: 0 2px 4px rgba(0,0,0,0.1); 
}

.summary-card h3 { 
    margin-top: 0; 
}

.metric { 
    font-size: 24px; 
    font-weight: bold; 
    color: #333; 
}

.good { 
    color: #4CAF50; 
} 

.bad { 
    color: #f44336; 
}

.progress-bar { 
    width: 100%; 
    height: 20px; 
    background: #ddd; 
    border-radius: 10px; 
    overflow: hidden; 
    margin: 5px 0; 
}

.progress-fill { 
    height: 100%; 
    background: #4CAF50; 
    transition: width 0.3s; 
}

.overdue { 
    background: #ffebee !important; 
} 

.late { 
    color: #f44336; 
    font-weight: bold; 
}

form.inline-form { 
    display: inline-block; 
    margin: 0 5px; 
}

input.small { 
    width: 120px; 
    padding: 3px; 
}

button.small { 
    padding: 5px 10px; 
    font-size: 12px; 
}

.refresh-btn { 
    background: #2196F3; 
    color: white; padding: 8px 16px; 
    border: none; border-radius: 4px; 
    cursor: pointer; margin-left: 10px; 
}

.refresh-btn:hover { 
    background: #1976D2; 
}

h2 { 
    color: #0a0a0aff; 
}

form { 
    background: white; 
    padding: 20px; 
    border-radius: 5px; 
    margin-bottom: 20px; 
}

label { 
    display: block; 
    margin: 10px 0; 
}

input, select, textarea, button { 
    padding: 8px; 
    margin: 5px 0; 
    width: 200px; 
}

button { 
    background: #4CAF50; 
    color: white; 
    border: none; 
    cursor: pointer; 
    width: auto; 
}

button:hover { 
    background: #45a049; 
}

table { 
    width: 100%; 
    border-collapse: collapse; 
    background: white; 
}

th, td { 
    border: 1px solid #ddd; 
    padding: 8px; 
    text-align: left; 
}

th { 
    background: linear-gradient(90deg, #007bff, #00bcd4);
    color: white;
}

tr:nth-child(even) { 
    background: #f9f9f9; 
}

.fleet-h2 {
    text-align: center;
    margin-top: 1.2rem;
    margin-bottom: 2rem;
    font-weight: bold;
}

.driver-h2 {
    margin-top: 1.2rem;
    margin-bottom: 2rem;
    font-weight: bold;
    text-transform: uppercase;
}

.trip-h2 {
    margin-top: 1.2rem;
    margin-bottom: 2rem;
    font-weight: bold;
    text-transform: uppercase;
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
            </li >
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
        <a href="logout.php" class="logout-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" 
                stroke-width="2" stroke="currentColor" class="logout-icon">
                <path stroke-linecap="round" stroke-linejoin="round"
                d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6A2.25 2.25 0 005.25 5.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
            </svg>
        </a>
        <div class="hamburger"><span></span><span></span><span></span></div>
    </nav>
</div>

  <div class="fleet-head">
    <h2>Driver & Trip Performance Monitoring</h2>
    <p>Track driver assignments, trip progress, and overall performance.</p>
  </div>

<?php if ($message): ?>
    <p style="color:green; background:#d4edda; padding:10px; border-radius:5px;"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<section class="summary-card">
        <h2 class="fleet-h2">Fleet-Wide Performance Insights</h2>
        <div style="display: flex; justify-content: space-around; flex-wrap: wrap;">
            <div><h3>Total Trips</h3><div class="metric"><?= $totalTrips ?></div></div>
            <div><h3>Completed Trips</h3><div class="metric"><?= $completedTrips ?></div></div>
            <div><h3>Avg. On-Time Rate</h3><div class="metric <?= ($avgOnTime >= 80) ? 'good' : 'bad' ?>"><?= $avgOnTime ?>%</div></div>
            <div><h3>Total Incidents</h3><div class="metric bad"><?= $totalIncidents ?></div></div>
            <div><h3>Active Trips</h3><div class="metric"><?= $activeTrips ?></div></div>
        </div>
    </section>

<section class="summary-card">
    <h2 class="driver-h2">Driver Performance</h2>
    <table>
        <tr>
            <th>Driver</th><th>License</th><th>Total</th><th>Completed</th>
            <th>On-Time</th><th>On-Time %</th><th>Incidents</th><th>Status</th>
        </tr>
        <?php foreach ($driverStats as $d): ?>
        <tr>
            <td><?= htmlspecialchars($d['name']) ?></td>
            <td><?= htmlspecialchars($d['license_number']) ?></td>
            <td><?= $d['total_trips'] ?></td>
            <td><?= $d['completed_trips'] ?></td>
            <td><?= $d['on_time_trips'] ?></td>
            <td><?= $d['on_time_percentage'] ?>%</td>
            <td><?= $d['incidents_count'] ?></td>
            <td><?= $d['status'] ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
</section>

<section class="summary-card">
    <h2 class="trip-h2">Recent Trip Progress</h2>
    <table>
        <tr>
            <th>ID</th><th>Driver</th><th>Vehicle</th><th>Date</th><th>Destination</th>
            <th>Status</th><th>Exp. Return</th><th>Act. Return</th><th>On Time?</th><th>Incidents</th><th>Feedback</th><th>Actions</th>
        </tr>
        <?php foreach ($recentTrips as $t): ?>
        <tr>
            <td><?= $t['id'] ?></td>
            <td><?= htmlspecialchars($t['driver_name'] ?? 'Unassigned') ?></td>
            <td><?= htmlspecialchars($t['plate_number']) ?></td>
            <td><?= $t['trip_date'] ?></td>
            <td><?= htmlspecialchars($t['destination']) ?></td>
            <td><?= $t['status'] ?></td>
            <td><?= $t['expected_return_time'] ?? 'N/A' ?></td>
            <td><?= $t['actual_return_time'] ?? 'N/A' ?></td>
            <td><?= ($t['on_time'] ?? 1) ? 'Yes' : 'No' ?></td>
            <td><?= htmlspecialchars($t['incidents']) ?></td>
            <td><?= htmlspecialchars($t['feedback']) ?></td>
            <td>
                <form method="POST" class="inline-form">
                    <input type="hidden" name="update_performance" value="1">
                    <input type="hidden" name="reservation_id" value="<?= $t['id'] ?>">
                    <input type="text" name="incidents" placeholder="Incidents..." class="small">
                    <input type="text" name="feedback" placeholder="Feedback..." class="small">
                    <button type="submit" class="small">Update</button>
                </form>

                <?php if ($t['status'] === 'Approved'): ?>
                <form method="POST" class="inline-form" onsubmit="return confirm('Unassign driver from this trip?');">
                    <input type="hidden" name="unassign_driver" value="1">
                    <input type="hidden" name="trip_id" value="<?= $t['id'] ?>">
                    <button type="submit" class="small" style="background:#f44336;">Unassign</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</section>

<footer class="footer">
  <div class="footer-container">
    <div class="footer-section">
      <h3>Fleet & Transportation Operations</h3>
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
const hamburger=document.querySelector('.hamburger');
const navMenu=document.querySelector('.nav-menu');
hamburger.addEventListener('click',()=>{navMenu.classList.toggle('active');});
</script>
</body>
</html>
