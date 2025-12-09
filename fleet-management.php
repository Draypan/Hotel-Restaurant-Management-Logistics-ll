<?php
session_start();

if (!isset($_SESSION['user_id'])) {
  header('Location: login.php');
  exit;
}

include 'config-fleet.php';
include 'audit_log.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] === 'update') {
    $stmt = $pdo->prepare("UPDATE vehicles SET plate_number=?, type=?, capacity=?, status=? WHERE id=?");
    $stmt->execute([
        $_POST['plate_number'],
        $_POST['type'],
        $_POST['capacity'],
        $_POST['status'],
        $_POST['id']
    ]);

    logAction($_SESSION['user_email'], 'Update Vehicle', "Updated vehicle ID: {$_POST['id']} ({$_POST['plate_number']})");

    } elseif ($_POST['action'] === 'add') {
        $stmt = $pdo->prepare("INSERT INTO vehicles (plate_number, type, capacity, status) VALUES (?, ?, ?, ?)");
        $stmt->execute([
            $_POST['plate_number'],
            $_POST['type'],
            $_POST['capacity'],
            $_POST['status']
        ]);

        $vehicle_id = $pdo->lastInsertId();

        logAction($_SESSION['user_Id'], 'Add Vehicle', 'User added a new vehicle');
    }

    header('Location: fleet-management.php');
    exit;
}

if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM vehicles WHERE id=?");
    $stmt->execute([$_GET['delete']]);

    logAction($_SESSION['user_id'], 'Delete Vehicle', 'Deleted Vehicle ID: ' . $_GET['delete']);

    header('Location: fleet-management.php');
    exit;
}

$stmt = $pdo->query("SELECT * FROM vehicles ORDER BY id DESC");
$vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Fleet & Transport Operations</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=logout" />

<style>
body {
  background: linear-gradient(135deg, #eef2ff 0%, #fef3c7 100%);
  font-family: 'Poppins', sans-serif;
  min-height: 100vh;
  padding: 20px;
}

* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
  font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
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

.fleet-section {
  max-width: 1100px;
  margin: 80px auto;
  padding: 40px;
  border-radius: 25px;
  backdrop-filter: blur(15px);
  background: rgba(255, 255, 255, 0.6);
  box-shadow: 0 8px 25px rgba(0,0,0,0.1);
  border: 1px solid rgba(255,255,255,0.4);
  font-family: "Poppins", sans-serif;
}

.fleet {
  text-align: center;
  margin: 3rem auto 2rem auto;
  max-width: 800px;
  color: #111827;
}
.fleet h2 {
  font-size: 2.3rem;
  font-weight: 800;
  text-shadow: 1px 1px #60a5fa;
}
.fleet p {
  color: #374151;
  margin-top: 1rem;
}
    
.fleet-header h2{
  text-align: center;
  font-size: 1.3rem;
  font-weight: bold;
}
.fleet-count {
  background: linear-gradient(90deg, #007bff, #00bcd4);
  color: #fff;
  padding: 8px 18px;
  border-radius: 20px;
  font-size: 0.95rem;
  box-shadow: 0 2px 6px rgba(0,0,0,0.15);
  margin-left: 53rem;
  margin-bottom: 1rem;
  width: 10rem;
}

.table-container {
  overflow-x: auto;
  border-radius: 15px;
  box-shadow: 0 6px 15px rgba(0,0,0,0.08);
  background: rgba(255,255,255,0.8);
}

.fleet-table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
}

.fleet-table thead {
  background: linear-gradient(90deg, #007bff, #00bcd4);
  color: #fff;
  text-transform: uppercase;
  font-size: 0.8rem;
  letter-spacing: 0.5px;
}

.fleet-table th, .fleet-table td {
  padding: 14px 18px;
}

.fleet-table tbody tr {
  transition: background-color 0.2s ease;
}

.fleet-table tbody tr:hover {
  background-color: rgba(0, 123, 255, 0.06);
}

.status {
  padding: 6px 12px;
  border-radius: 20px;
  font-size: 0.8rem;
  font-weight: 500;
}

.status.available {
  background: #d4edda;
  color: #155724;
}

.status.reserved {
  background: #fff3cd;
  color: #856404;
}

.status.in-maintenance {
  background: #ffe5b4;
  color: #7a3e00;
}

.status.unavailable {
  background: #f8d7da;
  color: #721c24;
}

.btn {
  border: none;
  outline: none;
  cursor: pointer;
  padding: 6px 10px;
  border-radius: 8px;
  color: #fff;
  font-size: 0.9rem;
  margin: 0 3px;
  transition: background 0.3s ease;
  box-shadow: 0 2px 6px rgba(0,0,0,0.1);
}

.edit-btn {
  background: linear-gradient(90deg, #007bff, #00bcd4);
}

.edit-btn:hover {
  background: linear-gradient(90deg, #0069d9, #0097a7);
}

.delete-btn {
  background: linear-gradient(90deg, #dc3545, #c82333);
}

.delete-btn:hover {
  background: linear-gradient(90deg, #bd2130, #a71d2a);
}

@media (max-width: 768px) {
  .fleet-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 10px;
  }

  .fleet-count {
    align-self: flex-end;
  }

  .fleet-section {
    padding: 25px;
  }

  .fleet-table th, .fleet-table td {
    padding: 10px;
  }
}

.glass {
  background: rgba(255, 255, 255, 0.8);
  backdrop-filter: blur(14px);
  -webkit-backdrop-filter: blur(14px);
  border-radius: 1rem;
  box-shadow: 0 8px 24px rgba(0,0,0,0.08);
}
.nav-item:hover {
  color: #2563eb;
}
.btn {
  transition: all 0.3s ease;
}
.btn:hover {
  transform: scale(1.05);
}
.badge {
  font-weight: 500;
  border-radius: 9999px;
  padding: 4px 12px;
}
.modal {
  animation: fadeIn 0.3s ease-in-out;
}
@keyframes fadeIn {
  from {opacity: 0; transform: scale(0.9);}
  to {opacity: 1; transform: scale(1);}
}
.table-wrapper::-webkit-scrollbar {
  height: 6px;
}
.table-wrapper::-webkit-scrollbar-thumb {
  background-color: rgba(107, 114, 128, 0.3);
  border-radius: 3px;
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

<body class="text-gray-800">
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
    
  <div class="fleet">
    <h2>Transport Cost Analysis & Optimization</h2>
    <p>Easily Manage all vehicles in the fleet by adding, updating, and checking their details. Keep track of plate numbers, type, capacity, and status to ensure vehicles are always ready for use.</p>
  </div>

<section class="max-w-5xl mx-auto glass p-8 mt-6">
  <h2 class="text-2xl font-bold mb-6 text-center text-gray-800">Add or Update Vehicle</h2>
  <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <input type="hidden" name="action" value="add" id="action">
    <input type="hidden" name="id" id="editId">

    <div>
      <label class="block font-medium mb-2">Plate Number</label>
      <input type="text" name="plate_number" required class="w-full p-3 border rounded-lg focus:ring-2 focus:ring-blue-400 focus:outline-none">
    </div>

    <div>
      <label class="block font-medium mb-2">Type</label>
      <input type="text" name="type" required class="w-full p-3 border rounded-lg focus:ring-2 focus:ring-blue-400 focus:outline-none">
    </div>

    <div>
      <label class="block font-medium mb-2">Capacity</label>
      <input type="number" name="capacity" required class="w-full p-3 border rounded-lg focus:ring-2 focus:ring-blue-400 focus:outline-none">
    </div>

    <div>
      <label class="block font-medium mb-2">Status</label>
      <select name="status" class="w-full p-3 border rounded-lg focus:ring-2 focus:ring-blue-400 focus:outline-none">
        <option value="Available">Available</option>
        <option value="Reserved">Reserved</option>
        <option value="In Maintenance">In Maintenance</option>
        <option value="Out of Service">Out of Service</option>
      </select>
    </div>

    <div class="col-span-full text-center mt-4">
      <button type="submit" class="btn bg-gradient-to-r from-blue-600 to-blue-400 text-white px-8 py-3 rounded-lg shadow-md hover:shadow-lg">
       Save Vehicle
      </button>
    </div>
  </form>
</section>

<section class="fleet-section">
  <div class="fleet-header">
    <div>
      <h2>Fleet Overview</h2>
    </div>
    <div class="fleet-count">
      Total Vehicles: <span><?= count($vehicles) ?></span>
    </div>
  </div>

  <div class="table-container">
    <table class="fleet-table">
      <thead>
        <tr>
          <th>#</th>
          <th>Plate</th>
          <th>Type</th>
          <th>Capacity</th>
          <th>Status</th>
          <th class="text-center">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($vehicles as $v): ?>
        <tr>
          <td><?= $v['id'] ?></td>
          <td><?= htmlspecialchars($v['plate_number']) ?></td>
          <td><?= htmlspecialchars($v['type']) ?></td>
          <td><?= $v['capacity'] ?></td>
          <td>
            <span class="status <?= strtolower(str_replace(' ', '-', $v['status'])) ?>">
              <?= $v['status'] ?>
            </span>
          </td>
          <td class="text-center">
            <button onclick='editVehicle(<?= json_encode($v) ?>)' class="btn edit-btn">
              <i class="fa-solid fa-pen"></i>
            </button>
            <a href="?delete=<?= $v['id'] ?>" onclick="return confirm('Delete this vehicle?')" class="btn delete-btn">
              <i class="fa-solid fa-trash"></i>
            </a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<div id="editModal" class="hidden fixed inset-0 bg-black bg-opacity-5 items-center justify-center z-50 modal">
  <div class="bg-white rounded-2xl p-8 w-full max-w-md shadow-lg">
    <h2 class="text-2xl font-semibold mb-4 text-gray-800">Edit Vehicle</h2>
    <form id="editForm" method="POST" class="space-y-4">
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="id" id="editId">
      <div>
        <label class="block mb-1 font-medium">Plate Number</label>
        <input type="text" name="plate_number" class="w-full border rounded-lg p-2">
      </div>
      <div>
        <label class="block mb-1 font-medium">Type</label>
        <input type="text" name="type" class="w-full border rounded-lg p-2">
      </div>
      <div>
        <label class="block mb-1 font-medium">Capacity</label>
        <input type="number" name="capacity" class="w-full border rounded-lg p-2">
      </div>
      <div>
        <label class="block mb-1 font-medium">Status</label>
        <select name="status" class="w-full border rounded-lg p-2">
          <option value="Available">Available</option>
          <option value="Reserved">Reserved</option>
          <option value="In Maintenance">In Maintenance</option>
          <option value="Out of Service">Out of Service</option>
        </select>
      </div>
      <div class="flex justify-end gap-2">
        <button type="button" id="cancelModal" class="bg-gray-300 px-4 py-2 rounded hover:bg-gray-400">Cancel</button>
        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Save</button>
      </div>
    </form>
  </div>
</div>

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
const editModal = document.getElementById('editModal');
const cancelModal = document.getElementById('cancelModal');
const editForm = document.getElementById('editForm');

function editVehicle(vehicle) {
  editModal.classList.remove('hidden');
  editModal.classList.add('flex');
  editForm.querySelector('[name=id]').value = vehicle.id;
  editForm.querySelector('[name=plate_number]').value = vehicle.plate_number;
  editForm.querySelector('[name=type]').value = vehicle.type;
  editForm.querySelector('[name=capacity]').value = vehicle.capacity;
  editForm.querySelector('[name=status]').value = vehicle.status;
}
cancelModal.addEventListener('click', () => editModal.classList.add('hidden'));
editModal.addEventListener('click', e => { if (e.target === editModal) editModal.classList.add('hidden'); });
</script>

<script>
    const hamburger = document.querySelector('.hamburger');
    const navMenu = document.querySelector('.nav-menu');
        
    hamburger.addEventListener('click', () => {
    navMenu.classList.toggle('active');
});
</script>


</body>
</html>
