<?php
// Include config file
require_once "config.php";

// Get counts for dashboard
$truck_count = $driver_count = $trip_count = $total_revenue = 0;

$sql = "SELECT COUNT(*) as count FROM trucks";
$stmt = $pdo->query($sql);
$truck_count = $stmt->fetch()['count'];

$sql = "SELECT COUNT(*) as count FROM drivers";
$stmt = $pdo->query($sql);
$driver_count = $stmt->fetch()['count'];

$sql = "SELECT COUNT(*) as count FROM trips WHERE trip_date = CURDATE()";
$stmt = $pdo->query($sql);
$trip_count = $stmt->fetch()['count'];

// Get total revenue for today
$sql = "SELECT SUM(amount_paid) as total FROM trips WHERE trip_date = CURDATE()";
$stmt = $pdo->query($sql);
$total_revenue = $stmt->fetch()['total'] ?? 0;

// Get recent trips
$sql = "SELECT t.id, tr.number_plate, d.name as driver_name, ct.name as cargo_type, 
        t.cargo_weight, t.diesel_used, t.trip_date, t.amount_paid 
        FROM trips t 
        JOIN trucks tr ON t.truck_id = tr.id 
        JOIN drivers d ON t.driver_id = d.id 
        JOIN cargo_types ct ON t.cargo_type_id = ct.id 
        ORDER BY t.trip_date DESC, t.created_at DESC 
        LIMIT 10";
$recent_trips = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adriot Systems Company - Dashboard</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.95);
            min-height: 100vh;
            box-shadow: 0 0 30px rgba(0, 0, 0, 0.1);
        }

        header {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            padding: 1.5rem 2rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        header h1 {
            font-family: 'Montserrat', sans-serif;
            font-weight: 700;
            font-size: 2.2rem;
            margin-bottom: 1rem;
            text-align: center;
            letter-spacing: 1px;
            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.2);
        }

        nav {
            display: flex;
            justify-content: center;
            gap: 1.5rem;
            flex-wrap: wrap;
        }

        nav a {
            color: white;
            text-decoration: none;
            padding: 0.7rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
        }

        nav a:hover, nav a.active {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        nav a i {
            font-size: 1.1rem;
        }

        main {
            padding: 2rem;
        }

        h2 {
            font-family: 'Montserrat', sans-serif;
            font-size: 2rem;
            margin-bottom: 1.5rem;
            color: #2c3e50;
            text-align: center;
            position: relative;
            padding-bottom: 0.5rem;
        }

        h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: linear-gradient(to right, #09f015ff, #3dbd43ff);
            border-radius: 2px;
        }

        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2.5rem;
        }

        .stat-card {
            background: white;
            padding: 1.8rem;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border-left: 5px solid #09f015ff;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .stat-card h3 {
            font-size: 1rem;
            color: #7f8c8d;
            margin-bottom: 0.8rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .stat-card p {
            font-size: 2.5rem;
            font-weight: 700;
            color: #2c3e50;
            margin: 0;
        }

        .stat-card.trucks { border-left-color: #3498db; }
        .stat-card.drivers { border-left-color: #e74c3c; }
        .stat-card.trips { border-left-color: #f39c12; }
        .stat-card.revenue { border-left-color: #9b59b6; }

        .recent-trips {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }

        .recent-trips h3 {
            font-family: 'Montserrat', sans-serif;
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        table th {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.9rem;
        }

        table td {
            padding: 1rem;
            border-bottom: 1px solid #ecf0f1;
        }

        table tr:hover {
            background-color: #f8f9fa;
        }

        table tr:last-child td {
            border-bottom: none;
        }

        footer {
            text-align: center;
            padding: 2rem;
            margin-top: 2rem;
            color: #7f8c8d;
            border-top: 1px solid #ecf0f1;
            font-size: 0.9rem;
        }

        footer p {
            font-weight: 500;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            nav {
                flex-direction: column;
                gap: 0.8rem;
            }
            
            nav a {
                justify-content: center;
            }
            
            .dashboard-stats {
                grid-template-columns: 1fr;
            }
            
            table {
                display: block;
                overflow-x: auto;
            }
            
            header h1 {
                font-size: 1.8rem;
            }
            
            h2 {
                font-size: 1.6rem;
            }
        }

        /* Animation for stats */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .stat-card {
            animation: fadeInUp 0.6s ease-out;
        }

        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.2s; }
        .stat-card:nth-child(3) { animation-delay: 0.3s; }
        .stat-card:nth-child(4) { animation-delay: 0.4s; }

        /* Welcome message */
        .welcome-message {
            text-align: center;
            margin-bottom: 2rem;
            color: #7f8c8d;
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>CARGO SYSTEMS COMPANY</h1>
            <nav>
                <a href="index.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="trucks.php"><i class="fas fa-truck"></i> Trucks</a>
                <a href="drivers.php"><i class="fas fa-id-card"></i> Drivers</a>
                <a href="trips.php"><i class="fas fa-route"></i> Trips</a>
                <a href="cargo.php"><i class="fas fa-box"></i> Cargo Types</a>
                <a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a>
                <a href="logout.php" style="color: #eaf1f1ff; background: rgba(231, 76, 60, 0.8);"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </nav>
        </header>

        <main>
            <h2>Dashboard</h2>
            
            <div class="welcome-message">
                <p>Welcome back! Here's your operational overview for today.</p>
            </div>
            
            <div class="dashboard-stats">
                <div class="stat-card trucks">
                    <h3><i class="fas fa-truck"></i> Total Trucks</h3>
                    <p><?php echo $truck_count; ?></p>
                </div>
                <div class="stat-card drivers">
                    <h3><i class="fas fa-id-card"></i> Total Drivers</h3>
                    <p><?php echo $driver_count; ?></p>
                </div>
                <div class="stat-card trips">
                    <h3><i class="fas fa-route"></i> Today's Trips</h3>
                    <p><?php echo $trip_count; ?></p>
                </div>
                <div class="stat-card revenue">
                    <h3><i class="fas fa-money-bill-wave"></i> Today's Revenue</h3>
                    <p>KSH <?php echo number_format($total_revenue); ?></p>
                </div>
            </div>

            <section class="recent-trips">
                <h3><i class="fas fa-clock"></i> Recent Trips</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Truck</th>
                            <th>Driver</th>
                            <th>Cargo Type</th>
                            <th>Weight (tons)</th>
                            <th>Diesel Used (L)</th>
                            <th>Amount Paid (KSH)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($recent_trips)): ?>
                            <?php foreach ($recent_trips as $trip): ?>
                                <tr>
                                    <td><?php echo date('M j, Y', strtotime($trip['trip_date'])); ?></td>
                                    <td><?php echo $trip['number_plate']; ?></td>
                                    <td><?php echo $trip['driver_name']; ?></td>
                                    <td><?php echo $trip['cargo_type']; ?></td>
                                    <td><?php echo number_format($trip['cargo_weight'], 1); ?></td>
                                    <td><?php echo number_format($trip['diesel_used'], 1); ?></td>
                                    <td><strong><?php echo number_format($trip['amount_paid']); ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 2rem; color: #7f8c8d;">
                                    <i class="fas fa-info-circle" style="font-size: 2rem; margin-bottom: 1rem; display: block;"></i>
                                    No trips recorded yet. Start by adding your first trip!
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>
        </main>

        <footer>
            <p>&copy; <?php echo date('Y'); ?> ADRIOT SYSTEMS COMPANY | Truck Management System</p>
        </footer>
    </div>

    <script>
        // Simple animation on page load
        document.addEventListener('DOMContentLoaded', function() {
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
            });
        });
    </script>
</body>
</html>