<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
?>

<?php
include 'conn-dash.php';

$vehiclesResult = mysqli_query($conn, "SELECT COUNT(*) AS totalVehicles FROM vehicles");
$vehicles = mysqli_fetch_assoc($vehiclesResult)['totalVehicles'] ?? 0;


$driversResult = mysqli_query($conn, "SELECT COUNT(*) AS totalDrivers FROM drivers");
$drivers = mysqli_fetch_assoc($driversResult)['totalDrivers'] ?? 0;


$reservationsResult = mysqli_query($conn, "SELECT COUNT(*) AS totalReservations FROM reservations");
$reservations = mysqli_fetch_assoc($reservationsResult)['totalReservations'] ?? 0;


$tripsResult = mysqli_query($conn, "SELECT COUNT(*) AS totalTrips FROM reservations WHERE status='Completed'");
$trips = mysqli_fetch_assoc($tripsResult)['totalTrips'] ?? 0;


$costResult = mysqli_query($conn, "SELECT SUM(fuel + tolls + other) AS totalCost FROM trip_data");
$totalCost = mysqli_fetch_assoc($costResult)['totalCost'] ?? 0;
$totalCost = number_format($totalCost, 2);
?>

<?php
$vehicless = [
    ['id' => 1, 'type' => 'Sedan', 'status' => 'Available', 'capacity' => '5'],
    ['id' => 2, 'type' => 'Montero', 'status' => 'In Maintenance', 'capacity' => '7'],
    ['id' => 3, 'type' => 'SUV', 'status' => 'Available', 'capacity' => '8'],
];

$reservationss = [
    ['id' => 1, 'vehicleId' => 2, 'driver' => 'John Smith', 'purpose' => 'Supplier Pickup', 'startTime' => '2025-10-16 12:30PM', 'endTime' => '2025-10-16 04:20PM'],
    ['id' => 2, 'vehicleId' => 1, 'driver' => 'Mike Davis', 'purpose' => 'Staff Transport', 'startTime' => '2025-10-18 06:00AM', 'endTime' => '2025-10-18 09:00AM'],
];

$driverss = [
    ['id' => 1, 'name' => 'John Smith', 'trips' => 1, 'status' => 'Available', 'completed' => 1],
    ['id' => 2, 'name' => 'Mike Davis', 'trips' => 1, 'status' => 'Available', 'completed' => 1],
    ['id' => 3, 'name' => 'Robert Brown', 'trips' => 0, 'status' => 'Available', 'completed' => 0],
];

$costDataa = [
    ['month' => 'Aug', 'fuel' => 2100, 'others' => 3000, 'total' => 5100],
    ['month' => 'Sept', 'fuel' => 1500, 'others' => 1000, 'total' => 2500],
    ['month' => 'Oct', 'fuel' => 1000, 'others' => 6500, 'total' => 7500],
];
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fleet & Transport Operations</title>
    <link rel="stylesheet" href="styl.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=logout" />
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

.card {
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
}

.status-available {
    color: #2563eb;
}

.status-in-maintenance {
    color: #16a34a;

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

<div class="container mx-auto px-4 py-8">
        <header class="mb-8">
            <h1 class="text-3xl font-bold text-gray-800 mt-14 mb-5">Fleet & Transportation Operations</h1>
            <p class="text-gray-600 mb-10">A centralized system to monitor and manage all fleet and transport activities. This includes vehicle availability, driver assignments, reservations, and monthly operational costs to ensure smooth logistics and efficient resource utilization.</p>
        </header>


<div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-center">
  <div class="bg-white shadow-md rounded-lg p-6">
    <h3 class="text-lg font-semibold mb-2">Total Vehicles</h3>
    <p class="text-2xl font-bold text-teal-600"><?php echo $vehicles; ?></p>
  </div>

  <div class="bg-white shadow-md rounded-lg p-6">
    <h3 class="text-lg font-semibold mb-2">Active Drivers</h3>
    <p class="text-2xl font-bold text-blue-600"><?php echo $drivers; ?></p>
  </div>

  <div class="bg-white shadow-md rounded-lg p-6">
    <h3 class="text-lg font-semibold mb-2">Reservations</h3>
    <p class="text-2xl font-bold text-indigo-600"><?php echo $reservations; ?></p>
  </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6 justify-center text-center mt-6 max-w-3xl mx-auto">

  <div class="bg-white shadow-md rounded-lg p-6">
    <h3 class="text-lg font-semibold mb-2">Trips Completed</h3>
    <p class="text-2xl font-bold text-green-600"><?php echo $trips; ?></p>
  </div>

  <div class="bg-white shadow-md rounded-lg p-6">
    <h3 class="text-lg font-semibold mb-2">Total Transport Cost</h3>
    <p class="text-2xl font-bold text-red-600">₱<?php echo $totalCost; ?></p>
  </div>

</div>


<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-7">
            <div class="bg-white rounded-lg shadow card">
                <div class="p-6">
                    <h2 class="text-xl font-bold text-gray-800 mb-2">Fleet & Vehicle Management</h2>
                    <p class="text-gray-600 mb-4">Keep track of your company’s vehicles in one place. Monitor availability, capacity, and maintenance status to ensure every trip runs smoothly and efficiently.</p>
                    
                    <div class="space-y-4">
                        <?php foreach ($vehicless as $vehicle): ?>
                        <div class="flex items-center justify-between p-3 border rounded-lg">
                            <div>
                                <h3 class="font-semibold"><?php echo $vehicle['type']; ?></h3>
                                <p class="text-sm status-<?php echo strtolower(str_replace(' ', '-', $vehicle['status'])); ?>">
                                    Status: <?php echo $vehicle['status']; ?>
                                </p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm">Capacity: <?php echo $vehicle['capacity']; ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <div class="pt-4">
                            <a href="fleet-management.php">
                            <button class="bg-[#264653] hover:bg-[#2A9D8F] text-white px-4 py-2 rounded-md">
                                Add New
                            </button>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow card">
                <div class="p-6">
                    <h2 class="text-xl font-bold text-gray-800 mb-2">Reservation & Dispatch</h2>
                    <p class="text-gray-600 mb-4">Easily schedule and manage trips for suppliers, staff, and deliveries. Assign drivers and vehicles, and track dispatch times for streamlined operations.</p>
                    
                    <div class="space-y-4">
                        <?php foreach ($reservationss as $reservation): 
                            $vehicle = array_filter($vehicless, function($v) use ($reservation) {
                                return $v['id'] == $reservation['vehicleId'];
                            });
                            $vehicle = reset($vehicle);
                        ?>
                        <div class="p-3 border rounded-lg">
                            <div class="flex justify-between items-start">
                                <div>
                                    <h3 class="font-semibold"><?php echo $reservation['purpose']; ?></h3>
                                    <p class="text-sm">Driver: <?php echo $reservation['driver']; ?></p>
                                    <p class="text-sm">Vehicle: <?php echo $vehicle['type']; ?></p>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm"><?php echo $reservation['startTime']; ?></p>
                                    <p class="text-sm">to <?php echo $reservation['endTime']; ?></p>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <div class="pt-4">
                            <a href="vehicle-reservation-dispatch.php">
                            <button class="bg-[#264653] hover:bg-[#E9C46A] text-white px-4 py-2 rounded-md">
                                Create New
                            </button>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow card">
                <div class="p-6">
                    <h2 class="text-xl font-bold text-gray-800 mb-2">Driver Performance</h2>
                    <p class="text-gray-600 mb-4">View driver activity and performance at a glance. Track trip history, completed assignments, and availability to maintain accountability and efficiency.</p>
                    
                    <div class="space-y-4">
                        <?php foreach ($driverss as $driver): ?>
                        <div class="flex items-center justify-between p-3 border rounded-lg">
                            <div>
                                <h3 class="font-semibold"><?php echo $driver['name']; ?></h3>
                                <p class="text-sm">Trips: <?php echo $driver['trips']; ?></p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm">Status: <?php echo $driver['status']; ?></p>
                                <p class="text-sm">Completed: <?php echo $driver['completed']; ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <div class="pt-4">
                            <a href="#">
                            <button class="bg-[#264653] hover:bg-[#F4A261] text-white px-4 py-2 rounded-md">
                                View Reports
                            </button>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow card">
                <div class="p-6">
                    <h2 class="text-xl font-bold text-gray-800 mb-2">Cost Analysis</h2>
                    <p class="text-gray-600 mb-4">Monitor your fleet expenses with detailed monthly summaries. Compare fuel and other operational costs to optimize budget and reduce spending.</p>
                    
                    <div class="space-y-4">
                        <?php foreach (array_slice($costDataa, -3) as $data): ?>
                        <div class="p-3 border rounded-lg">
                            <div class="flex justify-between items-center">
                                <h3 class="font-semibold"><?php echo $data['month']; ?></h3>
                                <p class="font-bold">&#8369;<?php echo $data['total']; ?></p>
                            </div>
                            <div class="grid grid-cols-2 gap-2 mt-2">
                                <p class="text-sm">Fuel: &#8369;<?php echo $data['fuel']; ?></p>
                                <p class="text-sm">Others: &#8369;<?php echo $data['others']; ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <div class="pt-4">
                            <a href="#">
                            <button class="bg-[#264653] hover:bg-[#E76F51] text-white px-4 py-2 rounded-md">
                                Generate Cost
                            </button>
                            </a>
                        </div>
                    </div>
                </div>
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
    const hamburger = document.querySelector('.hamburger');
    const navMenu = document.querySelector('.nav-menu');
        
    hamburger.addEventListener('click', () => {
    navMenu.classList.toggle('active');
});
</script>

</body>
</html>