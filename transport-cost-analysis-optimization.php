<?php
session_start();

if (!isset($_SESSION['user_id'])) {
  header('Location: login.php');
  exit;
}

include 'conn.php';
include 'audit_log.php';
?>

 
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Fleet & Transport Operations</title>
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

.transport {
  background: rgba(255, 255, 255, 0.55);
  backdrop-filter: blur(10px);
  border-radius: 1rem;
  padding: 2rem;
  margin: auto;
  max-width: 1000px;
  box-shadow: 0 10px 20px rgba(0,0,0,0.1);
}

.transport h3 {
  font-size: 1.6rem;
  font-weight: 600;
  margin-bottom: 1.5rem;
  color: #1e293b;
  text-align: center;
}

.ino {
  display: flex;
  flex-wrap: wrap;
  gap: 1rem;
  justify-content: center;
}

input {
  flex: 1;
  min-width: 200px;
  padding: 0.75rem;
  border-radius: 8px;
  border: 1px solid #d1d5db;
  text-align: center;
  transition: 0.3s;
}

input:focus {
  outline: none;
  border-color: #2563eb;
  box-shadow: 0 0 5px rgba(37, 99, 235, 0.3);
}

button {
  background: linear-gradient(90deg, #3b82f6, #06b6d4);
  color: #007bff;
  border: none;
  padding: 0.75rem 1.5rem;
  border-radius: 8px;
  cursor: pointer;
  transition: 0.3s;
  font-weight: bold;
}

button:hover {
  background: linear-gradient(90deg, #2563eb, #0891b2);
  transform: translateY(-2px);
}

table {
  width: 100%;
  margin-top: 2rem;
  border-collapse: collapse;
}

th, td {
  padding: 0.8rem;
  text-align: center;
  border-bottom: 1px solid #e5e7eb;
}

th {
  background: linear-gradient(90deg, #007bff, #00bcd4);
  color: white;
  font-weight: bold;
  text-transform: uppercase;
  font-size: 0.8rem;
}

tr:nth-child(even) {
  background-color: #f9fafb;
}

tr:hover {
  background-color: #eff6ff;
}

.week {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 2rem;
  margin-top: 3rem;
}

.box {
  background: rgba(255, 255, 255, 0.6);
  backdrop-filter: blur(8px);
  border-radius: 1rem;
  box-shadow: 0 8px 16px rgba(0,0,0,0.1);
  padding: 1.5rem;
  width: 350px;
}

.box h2 {
  font-size: 1.4rem;
  color: #1e293b;
  margin-bottom: 1rem;
  font-weight: 600;
}

.footer {
  background-color: transparent;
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
    <h2>Transport Cost Analysis & Optimization</h2>
    <p>Easily track and record transport expenses like fuel, tolls, and other costs. Get clear weekly and monthly overviews to help manage and reduce spending.</p>
  </div>

  <div class="transport">
    <h3>Trip Summary</h3>
    <form method="POST" id="tripForm">
      <div class="ino">
        <input type="date" name="tripDate" required>
        <input type="number" name="fuel" required placeholder="Fuel">
        <input type="number" name="tolls" required placeholder="Tolls">
        <input type="number" name="other" required placeholder="Other Costs">
        <button type="submit" class="text-white bg-blue-500 text-xs font-bold px-1 py-1">Add New</button>
      </div>
    </form>

    <table id="tripTable">
      <thead>
        <tr>
          <th>Date</th>
          <th>Fuel</th>
          <th>Tolls</th>
          <th>Other</th>
          <th>Total</th>
        </tr>
      </thead>
      <tbody></tbody>
    </table>

    <div class="week">
      <div class="box">
        <h2>Weekly Cost Overview</h2>
        <ul id="weeklyReport"></ul>
      </div>
      <div class="box">
        <h2>Monthly Cost Overview</h2>
        <ul id="monthlyReport"></ul>
      </div>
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
    document.getElementById('tripForm').addEventListener('submit', function(e) {
      e.preventDefault();
      const formData = new FormData(this);
      fetch('submit.php', {
        method: 'POST',
        body: formData
      }).then(res => res.text())
      .then(response => {
        if (response.trim() === "success") {
          loadTrips();
          this.reset();
        }
      });
    });

    function loadTrips() {
      fetch('fetch.php')
      .then(res => res.json())
      .then(data => {
        const tbody = document.querySelector('#tripTable tbody');
        tbody.innerHTML = '';
        let weekly = {};
        let monthly = {};

        data.forEach(trip => {
          const total = trip.total;
          const row = `<tr>
            <td>${trip.trip_date}</td>
            <td>₱${trip.fuel}</td>
            <td>₱${trip.tolls}</td>
            <td>₱${trip.other}</td>
            <td>₱${total.toFixed(2)}</td>
          </tr>`;
          tbody.innerHTML += row;

          const week = getWeek(trip.trip_date);
          if (!weekly[week]) weekly[week] = 0;
          weekly[week] += total;

          const month = trip.trip_date.substring(0, 7);
          if (!monthly[month]) monthly[month] = 0;
          monthly[month] += total;
        });

        updateReport('weeklyReport', weekly);
        updateReport('monthlyReport', monthly);
      });
    }

    function getWeek(dateStr) {
      const date = new Date(dateStr);
      const onejan = new Date(date.getFullYear(), 0, 1);
      const week = Math.ceil((((date - onejan) / 86400000) + onejan.getDay() + 1) / 7);
      return `${date.getFullYear()}-W${week}`;
    }

    function updateReport(id, data) {
      const ul = document.getElementById(id);
      ul.innerHTML = '';
      for (const key in data) {
        ul.innerHTML += `<li><strong>${key}:</strong> ₱${data[key].toFixed(2)}</li>`;
      }
    }

    window.onload = loadTrips;
  </script>
</body>
</html>
