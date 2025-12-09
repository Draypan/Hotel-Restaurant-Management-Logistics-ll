<?php
session_start();

if (!isset($_SESSION['user_email'])) {
    header('Location: login.php');
    exit;
}

include 'config-fleet.php';
include 'audit_log.php';

if ($_POST['action'] ?? '' === 'add') {
    $vehicle_id = $_POST['vehicle_id'];
    $driver_id = $_POST['driver_id'];

    $stmt = $pdo->prepare("SELECT status FROM vehicles WHERE id=?");
    $stmt->execute([$vehicle_id]);
    $vehicleStatus = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT status FROM drivers WHERE id=?");
    $stmt->execute([$driver_id]);
    $driverStatus = $stmt->fetchColumn();
    
    if ($vehicleStatus !== 'Available' || $driverStatus !== 'Available') {
        $error = "Vehicle or driver is not available! Please select another.";
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO reservations (vehicle_id, driver_id, trip_date, purpose, destination, departure_time, expected_arrival_time, expected_return_time) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $vehicle_id, 
            $driver_id, 
            $_POST['trip_date'], 
            $_POST['purpose'], 
            $_POST['destination'], 
            $_POST['departure_time'], 
            $_POST['expected_arrival_time'], 
            $_POST['expected_return_time']
        ]);
        
        $stmt = $pdo->prepare("UPDATE vehicles SET status='Reserved' WHERE id=?");
        $stmt->execute([$vehicle_id]);
        
        $stmt = $pdo->prepare("UPDATE drivers SET status='Busy' WHERE id=?");
        $stmt->execute([$driver_id]);

        logAction($_SESSION['user_email'], 'Create Reservation', "Added reservation for vehicle ID: $vehicle_id and driver ID: $driver_id");

        $success = "Reservation created with arrival/return details. Ready for dispatch!";
        header('Location: vehicle-reservation-dispatch.php?msg=' . urlencode($success));
        exit;
    }
}

if (isset($_GET['approve'])) {
    $stmt = $pdo->prepare("UPDATE reservations SET status='Approved' WHERE id=?");
    $stmt->execute([$_GET['approve']]);

    logAction($_SESSION['user_email'], 'Approve Reservation', "Approved reservation ID: {$_GET['approve']}");

    $success = "Reservation approved and dispatched! Monitor arrival/return times.";
    header('Location: vehicle-reservation-dispatch.php?msg=' . urlencode($success));
    exit;
}

if (isset($_GET['complete'])) {
    $currentTime = date('H:i:s');
    $stmt = $pdo->prepare("
        UPDATE reservations 
        SET status='Completed', actual_arrival_time=?, actual_return_time=? 
        WHERE id=?
    ");
    $stmt->execute([$currentTime, $currentTime, $_GET['complete']]);
    
    $stmt = $pdo->prepare("SELECT vehicle_id, driver_id FROM reservations WHERE id=?");
    $stmt->execute([$_GET['complete']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $pdo->prepare("UPDATE vehicles SET status='Available' WHERE id=?")->execute([$row['vehicle_id']]);
    $pdo->prepare("UPDATE drivers SET status='Available' WHERE id=?")->execute([$row['driver_id']]);

    logAction($_SESSION['user_email'], 'Complete Reservation', "Completed reservation ID: {$_GET['complete']}");

    $success = "Trip completed! Actual arrival/return times recorded. Vehicle/driver available.";
    header('Location: vehicle-reservation-dispatch.php?msg=' . urlencode($success));
    exit;
}

if (isset($_GET['cancel'])) {
    $stmt = $pdo->prepare("UPDATE reservations SET status='Cancelled' WHERE id=?");
    $stmt->execute([$_GET['cancel']]);
    
    $stmt = $pdo->prepare("SELECT vehicle_id, driver_id FROM reservations WHERE id=?");
    $stmt->execute([$_GET['cancel']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $pdo->prepare("UPDATE vehicles SET status='Available' WHERE id=?")->execute([$row['vehicle_id']]);
    $pdo->prepare("UPDATE drivers SET status='Available' WHERE id=?")->execute([$row['driver_id']]);

    logAction($_SESSION['user_email'], 'Cancel Reservation', "Cancelled reservation ID: {$_GET['cancel']}");

    $success = "Reservation cancelled. Resources freed.";
    header('Location: vehicle-reservation-dispatch.php?msg=' . urlencode($success));
    exit;
}

$vehicles = $pdo->query("SELECT * FROM vehicles ORDER BY plate_number")->fetchAll(PDO::FETCH_ASSOC);
$drivers = $pdo->query("SELECT * FROM drivers ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->query("
    SELECT r.*, v.plate_number, d.name as driver_name 
    FROM reservations r 
    JOIN vehicles v ON r.vehicle_id = v.id 
    JOIN drivers d ON r.driver_id = d.id 
    ORDER BY r.trip_date ASC, r.created_at DESC
");
$allReservations = $stmt->fetchAll(PDO::FETCH_ASSOC);

$dispatchQueue = $pdo->query("
    SELECT r.*, v.plate_number, d.name as driver_name 
    FROM reservations r 
    JOIN vehicles v ON r.vehicle_id = v.id 
    JOIN drivers d ON r.driver_id = d.id 
    WHERE r.status IN ('Pending', 'Approved')
    ORDER BY r.trip_date ASC
")->fetchAll(PDO::FETCH_ASSOC);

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
  font-family: 'Poppins', sans-serif;
  min-height: 100vh;
  padding: 20px;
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

:root{
  --teal-1: #2A9D8F; 
  --teal-2: #264653; 
  --gold: #E9C46A;
}

body { 
  font-family: Inter, ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial; 
  background: linear-gradient(135deg, #eef2ff 0%, #fef3c7 100%); 
}

.glass {
  background: linear-gradient(180deg, rgba(255,255,255,0.88), rgba(255,255,255,0.78));
  backdrop-filter: blur(8px);
  -webkit-backdrop-filter: blur(8px);
  border-radius: 14px;
  box-shadow: 0 10px 30px rgba(38,70,83,0.06);
  border: 1px solid rgba(255,255,255,0.6);
}

.card-hover { 
  transition: transform .22s cubic-bezier(.2,.9,.2,1), box-shadow .22s; 
}

.card-hover:hover { 
  transform: translateY(-6px); 
  box-shadow: 0 20px 40px rgba(38,70,83,0.08); 
}

.table-container { 
  overflow-x:auto; 
  border-radius: 12px; 
}

table.responsive { 
  width:100%; 
  border-collapse: collapse; 
  min-width: 900px; 
}

table.responsive th, table.responsive td { 
  padding: 14px 12px; 
  text-align: left; 
  vertical-align: middle; 
}

table.responsive thead th { 
  background: linear-gradient(90deg, #007bff, #00bcd4); 
  color: white; 
  font-weight: 600; 
  font-size: 13px; 
  text-transform: uppercase; 
  letter-spacing: .6px; 
  border: none; 
}

table.responsive tbody tr { 
  background: white; 
  border-bottom: 1px solid rgba(15,23,42,0.04); 
}

table.responsive tbody tr:hover { 
  background: linear-gradient(90deg, rgba(42,157,143,0.03), rgba(38,70,83,0.02)); 
}

.badge { 
  display:inline-flex; 
  align-items:center; 
  gap:.5rem;
  padding:.35rem .65rem; 
  border-radius: 999px; 
  font-weight:600; font-size:.85rem; 
}

.badge-available { 
  background: rgba(34,197,94,0.12); 
  color: #166534; 
}

.badge-reserved { 
  background: rgba(250,204,21,0.12); 
  color: #92400e; 
}

.badge-busy { 
  background: rgba(249,115,22,0.10); 
  color: #7c2d12; 
}

.badge-maint { 
  background: rgba(239,68,68,0.08); 
  color: #7f1d1d; 
}

.badge-pending { 
  background: rgba(59,130,246,0.08); 
  color: #1e3a8a; 
}

.badge-approved { 
  background: rgba(16,185,129,0.10); 
  color: #065f46; 
}

.badge-completed { 
  background: rgba(99,102,241,0.08); 
  color: #3730a3;
}

.badge-cancelled { 
  background: rgba(120,113,108,0.08); 
  color: #4b5563; 
}

.muted { 
  color: #64748b; 
  font-size: .95rem; 
}

.label { 
  font-weight:600; 
  color:#0f172a; 
  font-size:.95rem; 
  margin-bottom:6px; 
  display:block; 
}

@media (max-width: 900px) {
  table.responsive { 
    min-width: 720px; 
  }
}
@media (max-width: 640px) {
  .form-grid { 
    grid-template-columns: 1fr !important; 
  }
  .hero-gradient { 
    padding: 18px; 
  }
}

@media (max-width: 600px) {
table, thead, tbody, th, td, tr { 
  display: block; 
}

th { 
  position: absolute; 
  top: -9999px; 
  left: -9999px; 
}

tr { 
  margin-bottom: 1rem; 
  border: 1px solid #ccc; 
  padding: 0.5rem; 
}

td { 
  border: none; 
  position: relative; 
  padding-left: 50%; 
}  

td:before {
  position: absolute; 
  top: 0; left: 0; 
  width: 45%; 
  padding-left: 0.5rem; 
  font-weight: bold; 
  white-space: nowrap;
}

td:nth-of-type(1):before { 
  content: "Plate No."; 
}

td:nth-of-type(2):before { 
  content: "Date"; 
}

td:nth-of-type(3):before { 
  content: "Time"; 
}

td:nth-of-type(4):before { 
  content: "Purpose / User / Destination"; 
}

td:nth-of-type(5):before { 
  content: "Status / Actions"; 
}
}

.request-h2 {
  font-weight: bold;
  font-size: 1.2rem;
}

.dispatch-h2, .reservation-h2 {
  text-align: left;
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
<body>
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

<a href="logout.php" class="logout-btn">
  <svg xmlns="http://www.w3.org/2000/svg" 
       fill="none" viewBox="0 0 24 24" 
       stroke-width="2" stroke="currentColor" 
       class="logout-icon">
    <path stroke-linecap="round" stroke-linejoin="round" 
          d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6A2.25 2.25 0 005.25 5.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
  </svg>
</a>
            <div class="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </nav>
    </div>

    <div class="fleet-head">
        <h2>Vehicle Reservation & Dispatch</h2>
        <p>Request, assign, dispatch, and monitor trips — streamlined for fleet teams.</p>
      </div>

  <main class="max-w-7xl mx-6 md:mx-10 lg:mx-20 mt-8 mb-16 space-y-8">
    <section>
      <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="flex items-center gap-3">
          <div class="text-sm text-slate-700">
            <div class="inline-block px-3 py-2 rounded-md glass" style="background: rgba(255,255,255,0.7); border:1px solid rgba(38,70,83,0.03);">
              <i class="fa-solid fa-truck"></i> Vehicles: <strong><?= count($vehicles) ?></strong>
            </div>
          </div>
          <div class="text-sm text-slate-700">
            <div class="inline-block px-3 py-2 rounded-md glass" style="background: rgba(255,255,255,0.7); border:1px solid rgba(38,70,83,0.03);">
              <i class="fa-solid fa-user-tie"></i> Drivers: <strong><?= count($drivers) ?></strong>
            </div>
          </div>
        </div>
      </div>
    </section>

    <?php if (!empty($error)): ?>
      <div class="glass p-4 rounded-lg border-l-4 border-red-400 bg-red-50 text-red-800 card-hover">
        <i class="fa-solid fa-triangle-exclamation mr-2"></i> <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
      <div class="glass p-4 rounded-lg border-l-4 border-emerald-400 bg-emerald-50 text-emerald-800 card-hover">
        <i class="fa-solid fa-circle-check mr-2"></i> <?= htmlspecialchars($success) ?>
      </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <section class="glass p-6 rounded-xl card-hover">
        <h2 class="text-lg font-semibold mb-3" style="color:var(--teal-2)">Request a Vehicle Reservation</h2>
        <form id="reservationForm" method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4 form-grid">
          <input type="hidden" name="action" value="add">

          <div class="col-span-1 md:col-span-2">
            <label class="label">Available Vehicle</label>
            <select name="vehicle_id" id="vehicleSelect" required class="w-full border rounded-md p-2 focus:ring-2 focus:ring-teal-200">
              <option value="">Select vehicle</option>
              <?php foreach ($vehicles as $v): ?>
                <option value="<?= $v['id'] ?>"><?= htmlspecialchars($v['plate_number']) ?> — <?= htmlspecialchars($v['type']) ?> (Cap: <?= htmlspecialchars($v['capacity']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-span-1 md:col-span-2">
            <label class="label">Available Driver</label>
            <select name="driver_id" id="driverSelect" required class="w-full border rounded-md p-2 focus:ring-2 focus:ring-teal-200">
              <option value="">Select driver</option>
              <?php foreach ($drivers as $d): ?>
                <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['name']) ?> — Lic: <?= htmlspecialchars($d['license_number'] ?? '-') ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label class="label">Trip Date</label>
            <input type="date" name="trip_date" id="tripDate" required min="<?= date('Y-m-d') ?>" class="w-full border rounded-md p-2">
          </div>

          <div>
            <label class="label">Destination</label>
            <input type="text" name="destination" placeholder="e.g., Client Office, Downtown" required class="w-full border rounded-md p-2">
          </div>

          <div>
            <label class="label">Expected Departure Time</label>
            <input type="time" name="departure_time" required class="w-full border rounded-md p-2">
          </div>

          <div>
            <label class="label">Expected Arrival Time</label>
            <input type="time" name="expected_arrival_time" required class="w-full border rounded-md p-2">
          </div>

          <div>
            <label class="label">Expected Return Time</label>
            <input type="time" name="expected_return_time" required class="w-full border rounded-md p-2">
          </div>

          <div class="md:col-span-2">
            <label class="label">Purpose</label>
            <textarea name="purpose" placeholder="e.g., Client meeting, Delivery" required class="w-full border rounded-md p-2" rows="3"></textarea>
          </div>

          <div class="md:col-span-2 text-right">
            <button type="submit" class="inline-flex items-center gap-2 bg-gradient-to-r from-[#007bff] to-[#00bcd4] text-white px-4 py-2 rounded-md shadow hover:scale-[1.02] transition">
              <i class="fa-solid fa-paper-plane"></i> Submit Request
            </button>
          </div>
        </form>
      </section>

      <section class="glass p-6 rounded-xl card-hover">
        <div class="flex items-start justify-between">
          <div>
            <h2 class="text-lg font-semibold" style="color:var(--teal-2)">Dispatch Queue</h2>
            <p class="muted text-sm">Pending & Approved reservations (Next trips first)</p>
          </div>
          <div class="text-sm muted">Total: <strong><?= count($dispatchQueue) ?></strong></div>
        </div>

        <div class="mt-4 table-container">
          <?php if (empty($dispatchQueue)): ?>
            <div class="p-6 text-center muted">No pending dispatches. All clear!</div>
          <?php else: ?>
            <table class="responsive">
              <thead>
                <tr>
                  <th>Status</th>
                  <th>Actions</th>
                  <th>ID</th>
                  <th>Vehicle</th>
                  <th>Driver</th>
                  <th>Date</th>
                  <th>Dest</th>
                  <th>Dep</th>
                  <th>Exp Arr</th>
                  <th>Exp Ret</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($dispatchQueue as $r): ?>
                  <tr>
                    <td>
                      <?php 
                        $s = $r['status'];
                        if ($s === 'Pending') echo '<span class="badge badge-pending">Pending</span>';
                        elseif ($s === 'Approved') echo '<span class="badge badge-approved">Approved</span>';
                        elseif ($s === 'Completed') echo '<span class="badge badge-completed">Completed</span>';
                        elseif ($s === 'Cancelled') echo '<span class="badge badge-cancelled">Cancelled</span>';
                        else echo '<span class="badge badge-reserved">'.htmlspecialchars($s).'</span>';
                      ?>
                    </td>
                    <td>
                      <div class="flex gap-2">
                        <?php if ($r['status'] === 'Pending'): ?>
                          <a href="?approve=<?= $r['id'] ?>" class="px-3 py-1 rounded-md text-white text-sm" style="background: linear-gradient(90deg,var(--teal-1),var(--teal-2));">Dispatch</a>
                        <?php endif; ?>

                        <?php if ($r['status'] === 'Approved'): ?>
                          <a href="?complete=<?= $r['id'] ?>" class="px-3 py-1 rounded-md text-sm text-white" style="background: linear-gradient(90deg,#34d399,#10b981);">Mark Returned</a>
                        <?php endif; ?>

                        <a href="?cancel=<?= $r['id'] ?>" onclick="return confirm('Cancel this dispatch?')" class="px-3 py-1 rounded-md text-white text-sm" style="background: linear-gradient(90deg,#fb7185,#ef4444);">Cancel</a>
                      </div>
                    </td>
                    <td><?= $r['id'] ?></td>
                    <td><?= htmlspecialchars($r['plate_number']) ?></td>
                    <td><?= htmlspecialchars($r['driver_name']) ?></td>
                    <td><?= htmlspecialchars($r['trip_date']) ?></td>
                    <td><?= htmlspecialchars(strlen($r['destination'])>18?substr($r['destination'],0,17).'...':$r['destination']) ?></td>
                    <td><?= htmlspecialchars($r['departure_time'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($r['expected_arrival_time'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($r['expected_return_time'] ?? 'N/A') ?></td>
                    
      
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </div>
      </section>
    </div>

    <section class="glass p-6 rounded-xl card-hover">
      <div class="flex items-center justify-between mb-4">
        <div>
          <h2 class="text-lg font-semibold" style="color:var(--teal-2)">All Reservations History</h2>
          <p class="muted text-sm">Includes actual arrival/return times when completed</p>
        </div>
        <div class="muted text-sm">Total: <strong><?= count($allReservations) ?></strong></div>
      </div>

      <div class="table-container">
        <table class="responsive">
          <thead>
            <tr>
              <th>ID</th>
              <th>Vehicle</th>
              <th>Driver</th>
              <th>Date</th>
              <th>Destination</th>
              <th>Dep</th>
              <th>Exp Arr</th>
              <th>Act Arr</th>
              <th>Exp Ret</th>
              <th>Act Ret</th>
              <th>Status</th>
              <th>Purpose</th>
              <th>Created</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($allReservations as $r): ?>
              <tr>
                <td><?= $r['id'] ?></td>
                <td><?= htmlspecialchars($r['plate_number']) ?></td>
                <td><?= htmlspecialchars($r['driver_name']) ?></td>
                <td><?= htmlspecialchars($r['trip_date']) ?></td>
                <td><?= htmlspecialchars(strlen($r['destination'])>15?substr($r['destination'],0,15).'...':$r['destination']) ?></td>
                <td><?= htmlspecialchars($r['departure_time'] ?? 'N/A') ?></td>
                <td><?= htmlspecialchars($r['expected_arrival_time'] ?? 'N/A') ?></td>
                <td><?= htmlspecialchars($r['actual_arrival_time'] ?? 'N/A') ?></td>
                <td><?= htmlspecialchars($r['expected_return_time'] ?? 'N/A') ?></td>
                <td><?= htmlspecialchars($r['actual_return_time'] ?? 'N/A') ?></td>
                <td>
                  <?php 
                    $s = $r['status'];
                    if ($s === 'Pending') echo '<span class="badge badge-pending">Pending</span>';
                    elseif ($s === 'Approved') echo '<span class="badge badge-approved">Approved</span>';
                    elseif ($s === 'Completed') echo '<span class="badge badge-completed">Completed</span>';
                    elseif ($s === 'Cancelled') echo '<span class="badge badge-cancelled">Cancelled</span>';
                    elseif ($s === 'Reserved') echo '<span class="badge badge-reserved">Reserved</span>';
                    else echo '<span class="badge">'.htmlspecialchars($s).'</span>';
                  ?>
                </td>
                <td><?= htmlspecialchars(strlen($r['purpose'])>20?substr($r['purpose'],0,20).'...':$r['purpose']) ?></td>
                <td><?= htmlspecialchars($r['created_at'] ?? '-') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>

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

    <script src="script.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function()) {
            const form = document.getElementById('reservationForm');
            if (form) {
                form.addEventListener('submit', function(e) {
                    const vehicleSelect = document.getElementById('vehicleSelect');
                    const driverSelect = document.getElementById('driverSelect');
                    const tripDate = document.getElementById('tripDate');
                    const depTime = document.querySelector('input[name="departure_time"]').value;
                    const arrTime = document.querySelector('input[name="expected_arrival_time"]').value;
                    const retTime = document.querySelector('input[name="expected_return_time"]').value;

                    if (!vehicleSelect.value) {
                        alert('Please select a vehicle.');
                        e.preventDefault();
                        return;
                    }
                    if (!driverSelect.value) {
                        alert('Please select a driver.');
                        e.preventDefault();
                        return;
                    }
                    if (new Date(tripDate.value) < new Date().toISOString().split('T')[0]) {
                        alert('Trip date must be today or in the future.');
                        e.preventDefault();
                        return;
                    }
                    if (!depTime || !arrTime || !retTime) {
                        alert('All time fields are required.');
                        e.preventDefault();
                        return;
                    }
                    if (depTime >= arrTime || arrTime >= retTime) {
                        alert('Times must be in order: Departure < Arrival < Return.');
                        e.preventDefault();
                        return;
                    }
                });
            }
        }

            const approvedRows = document.querySelectorAll('table tr');
            approvedRows.forEach(row => {
                const statusCell = row.cells[9]; 
                if (statusCell && statusCell.textContent.trim() === 'Approved') {
                    const expReturnCell = row.cells[8]; 
                    const expReturn = expReturnCell.textContent.trim();
                    if (expReturn !== 'N/A') {
                        const now = new Date();
                        const [tripDate] = row.cells[3].textContent.trim().split(' '); 
                        const [hours, minutes] = expReturn.split(':');
                        const expReturnDate = new Date(tripDate + ' ' + expReturn);
                        if (now > expReturnDate) {
                            row.style.backgroundColor = '#ffebee'; 
                        }
                    }
                }
            });

    const hamburger = document.querySelector('.hamburger');
    const navMenu = document.querySelector('.nav-menu');
        
    hamburger.addEventListener('click', () => {
    navMenu.classList.toggle('active');
    )}
    </script>

</body>
</html>