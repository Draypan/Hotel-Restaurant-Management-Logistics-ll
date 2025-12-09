<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}
include 'config_login.php';

$users = $conn->query("SELECT id, email, role FROM users_ ORDER BY id DESC");
?>
<!doctype html>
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

.main-container {
  max-width: 1000px;
  margin: 40px auto;
  background: white;
  padding: 2rem;
  border-radius: 12px;
  box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.table-container {
  overflow-x: auto;
  margin-top: 1rem;
}

table {
  width: 100%;
  border-collapse: collapse;
}

th, td {
  padding: 12px 15px;
  border-bottom: 1px solid #e5e7eb;
  text-align: left;
}

th {
  background-color: #f9fafb;
  color: #111827;
  font-weight: 600;
}

tr:hover {
  background-color: #f3f4f6;
}

.btn {
  padding: 8px 14px;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-size: 0.9rem;
  transition: all 0.3s ease;
}

.btn-primary { 
  background: #3b82f6; 
  color: white; 
}

.btn-primary:hover { 
  background: #2563eb; 
}

.btn-danger { 
  background: #ef4444; 
  color: white; 
}

.btn-danger:hover { 
  background: #dc2626; 
}

.btn-success { 
  background: #10b981; 
  color: white; 
}

.btn-success:hover { 
  background: #059669; 
}

.btn-secondary { 
  background: #9ca3af; 
  color: white; 
}

.btn-secondary:hover { 
  background: #6b7280; 
}

.modal {
  position: fixed;
  top: 0; left: 0;
  width: 100%; height: 100%;
  background: rgba(0,0,0,0.5);
  display: none;
  justify-content: center;
  align-items: center;
  z-index: 1000;
}

.modal.active {
  display: flex;
}

.modal-content {
  background: white;
  border-radius: 12px;
  padding: 20px;
  width: 90%;
  max-width: 450px;
  box-shadow: 0 4px 15px rgba(0,0,0,0.2);
  animation: slideDown .3s ease;
}

@keyframes slideDown {
  from { transform: translateY(-10px); opacity: 0; }
  to { transform: translateY(0); opacity: 1; }
}

.modal-header, .modal-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.modal-footer {
  margin-top: 20px;
}

.close-btn {
  background: none;
  border: none;
  font-size: 1.5rem;
  cursor: pointer;
}

.input-group {
  margin-bottom: 15px;
}

.input-group label {
  display: block;
  font-weight: 600;
  margin-bottom: 5px;
}

.input-group input, .input-group select {
  width: 100%;
  padding: 8px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 0.9rem;
}

::-webkit-scrollbar { 
  width: 8px; 
  height: 8px; 
}

::-webkit-scrollbar-thumb { 
  background-color: rgba(100,116,139,0.5); 
  border-radius: 4px; 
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

      <div class="main-container">
    <div class="flex justify-between items-center mb-4">
      <h2 class="text-xl font-semibold text-gray-800">User Management</h2>
      <button class="btn btn-success" onclick="openModal('createModal')">Create User</button>
    </div>

    <div class="table-container">
      <table>
        <thead>
          <tr><th>ID</th><th>Email</th><th>Role</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php while($u = $users->fetch_assoc()): ?>
          <tr>
            <td><?= $u['id'] ?></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td><?= htmlspecialchars($u['role']) ?></td>
            <td>
              <button class="btn btn-primary" onclick="openModal('editModal<?= $u['id'] ?>')">Edit</button>
              <form method="POST" action="user_action.php" style="display:inline;">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                <button class="btn btn-danger" onclick="return confirm('Delete user?')">Delete</button>
              </form>
            </td>
          </tr>

          <!-- Edit Modal -->
          <div id="editModal<?= $u['id'] ?>" class="modal">
            <div class="modal-content">
              <div class="modal-header">
                <h3>Edit User</h3>
                <button class="close-btn" onclick="closeModal('editModal<?= $u['id'] ?>')">&times;</button>
              </div>
              <form method="POST" action="user_action.php">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                <div class="input-group">
                  <label>Email</label>
                  <input name="email" value="<?= htmlspecialchars($u['email']) ?>" required>
                </div>
                <div class="input-group">
                  <label>Role</label>
                  <select name="role" required>
                    <option value="admin" <?= $u['role']=='admin'?'selected':'' ?>>Admin</option>
                    <option value="driver" <?= $u['role']=='driver'?'selected':'' ?>>Driver</option>
                  </select>
                </div>
                <div class="input-group">
                  <label>New Password (optional)</label>
                  <input name="password" type="password">
                </div>
                <div class="modal-footer">
                  <button type="button" class="btn btn-secondary" onclick="closeModal('editModal<?= $u['id'] ?>')">Close</button>
                  <button class="btn btn-primary">Save</button>
                </div>
              </form>
            </div>
          </div>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div id="createModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Create User</h3>
        <button class="close-btn" onclick="closeModal('createModal')">&times;</button>
      </div>
      <form method="POST" action="user_action.php">
        <input type="hidden" name="action" value="create">
        <div class="input-group">
          <label>Email</label>
          <input name="email" required>
        </div>
        <div class="input-group">
          <label>Password</label>
          <input name="password" type="password" required>
        </div>
        <div class="input-group">
          <label>Role</label>
          <select name="role" required>
            <option value="driver">Driver</option>
            <option value="admin">Admin</option>
          </select>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" onclick="closeModal('createModal')">Close</button>
          <button class="btn btn-success">Create</button>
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
    const hamburger = document.querySelector('.hamburger');
    const navMenu = document.querySelector('.nav-menu');
        
    hamburger.addEventListener('click', () => {
    navMenu.classList.toggle('active');
});
</script>

  <script>
    function openModal(id) { document.getElementById(id).classList.add('active'); }
    function closeModal(id) { document.getElementById(id).classList.remove('active'); }
  </script>
  </body>
</html>
