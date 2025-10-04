<?php
// Include config file
require_once "config.php";

// Initialize date range with default values (current month)
$start_date = date('Y-m-01');
$end_date = date('Y-m-t');
$report_type = 'summary'; // Default report type

// Process form data when submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $start_date = trim($_POST["start_date"]);
    $end_date = trim($_POST["end_date"]);
    $report_type = trim($_POST["report_type"] ?? 'summary');
}

// Calculate date difference for dynamic reporting
$date1 = new DateTime($start_date);
$date2 = new DateTime($end_date);
$interval = $date1->diff($date2);
$days_diff = $interval->days + 1; // Inclusive of both dates

// Get summary statistics
$sql = "SELECT 
        COUNT(*) as total_trips,
        SUM(cargo_weight) as total_cargo,
        SUM(diesel_used) as total_diesel,
        SUM(amount_paid) as total_payments,
        AVG(cargo_weight) as avg_cargo_weight,
        AVG(diesel_used) as avg_diesel_used,
        AVG(amount_paid) as avg_payment,
        SUM(diesel_used) / SUM(cargo_weight) as overall_efficiency,
        SUM(amount_paid) / SUM(cargo_weight) as revenue_per_ton
        FROM trips 
        WHERE trip_date BETWEEN :start_date AND :end_date";

$stmt = $pdo->prepare($sql);
$stmt->bindParam(":start_date", $start_date, PDO::PARAM_STR);
$stmt->bindParam(":end_date", $end_date, PDO::PARAM_STR);
$stmt->execute();
$summary = $stmt->fetch(PDO::FETCH_ASSOC);

// Get trips by truck with efficiency
$sql = "SELECT 
        t.number_plate,
        t.diesel_capacity,
        COUNT(*) as trip_count,
        SUM(tr.cargo_weight) as total_cargo,
        SUM(tr.diesel_used) as total_diesel,
        SUM(tr.amount_paid) as total_earnings,
        AVG(tr.cargo_weight) as avg_cargo_weight,
        AVG(tr.diesel_used) as avg_diesel_used,
        SUM(tr.diesel_used) / SUM(tr.cargo_weight) as efficiency,
        SUM(tr.amount_paid) / SUM(tr.cargo_weight) as revenue_per_ton
        FROM trips tr
        JOIN trucks t ON tr.truck_id = t.id
        WHERE tr.trip_date BETWEEN :start_date AND :end_date
        GROUP BY t.id
        ORDER BY total_earnings DESC";

$stmt = $pdo->prepare($sql);
$stmt->bindParam(":start_date", $start_date, PDO::PARAM_STR);
$stmt->bindParam(":end_date", $end_date, PDO::PARAM_STR);
$stmt->execute();
$truck_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get trips by driver with performance metrics
$sql = "SELECT 
        d.name,
        d.license_number,
        COUNT(*) as trip_count,
        SUM(tr.cargo_weight) as total_cargo,
        SUM(tr.diesel_used) as total_diesel,
        SUM(tr.amount_paid) as total_earnings,
        AVG(tr.amount_paid) as avg_earnings_per_trip,
        SUM(tr.amount_paid) / SUM(tr.cargo_weight) as revenue_per_ton,
        SUM(tr.diesel_used) / SUM(tr.cargo_weight) as efficiency
        FROM trips tr
        JOIN drivers d ON tr.driver_id = d.id
        WHERE tr.trip_date BETWEEN :start_date AND :end_date
        GROUP BY d.id
        ORDER BY total_earnings DESC";

$stmt = $pdo->prepare($sql);
$stmt->bindParam(":start_date", $start_date, PDO::PARAM_STR);
$stmt->bindParam(":end_date", $end_date, PDO::PARAM_STR);
$stmt->execute();
$driver_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get trips by cargo type
$sql = "SELECT 
        ct.name as cargo_type,
        COUNT(*) as trip_count,
        SUM(tr.cargo_weight) as total_weight,
        SUM(tr.amount_paid) as total_revenue,
        AVG(tr.amount_paid) as avg_revenue_per_trip,
        SUM(tr.amount_paid) / SUM(tr.cargo_weight) as revenue_per_ton
        FROM trips tr
        JOIN cargo_types ct ON tr.cargo_type_id = ct.id
        WHERE tr.trip_date BETWEEN :start_date AND :end_date
        GROUP BY ct.id
        ORDER BY total_revenue DESC";

$stmt = $pdo->prepare($sql);
$stmt->bindParam(":start_date", $start_date, PDO::PARAM_STR);
$stmt->bindParam(":end_date", $end_date, PDO::PARAM_STR);
$stmt->execute();
$cargo_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get daily trends for charts
$sql = "SELECT 
        trip_date,
        COUNT(*) as daily_trips,
        SUM(cargo_weight) as daily_cargo,
        SUM(diesel_used) as daily_diesel,
        SUM(amount_paid) as daily_earnings
        FROM trips 
        WHERE trip_date BETWEEN :start_date AND :end_date
        GROUP BY trip_date 
        ORDER BY trip_date";

$stmt = $pdo->prepare($sql);
$stmt->bindParam(":start_date", $start_date, PDO::PARAM_STR);
$stmt->bindParam(":end_date", $end_date, PDO::PARAM_STR);
$stmt->execute();
$daily_trends = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Prepare data for charts
$chart_dates = [];
$chart_trips = [];
$chart_cargo = [];
$chart_diesel = [];
$chart_earnings = [];

foreach ($daily_trends as $day) {
    $chart_dates[] = date('M j', strtotime($day['trip_date']));
    $chart_trips[] = $day['daily_trips'];
    $chart_cargo[] = $day['daily_cargo'];
    $chart_diesel[] = $day['daily_diesel'];
    $chart_earnings[] = $day['daily_earnings'];
}

// Get monthly comparison data
$prev_start_date = date('Y-m-d', strtotime($start_date . ' -1 month'));
$prev_end_date = date('Y-m-d', strtotime($end_date . ' -1 month'));

$sql = "SELECT 
        COUNT(*) as total_trips,
        SUM(cargo_weight) as total_cargo,
        SUM(amount_paid) as total_payments
        FROM trips 
        WHERE trip_date BETWEEN :start_date AND :end_date";

$stmt = $pdo->prepare($sql);
$stmt->bindParam(":start_date", $prev_start_date, PDO::PARAM_STR);
$stmt->bindParam(":end_date", $prev_end_date, PDO::PARAM_STR);
$stmt->execute();
$prev_month_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Calculate percentage changes
$trips_change = $prev_month_stats['total_trips'] ? 
    (($summary['total_trips'] - $prev_month_stats['total_trips']) / $prev_month_stats['total_trips']) * 100 : 0;
$cargo_change = $prev_month_stats['total_cargo'] ? 
    (($summary['total_cargo'] - $prev_month_stats['total_cargo']) / $prev_month_stats['total_cargo']) * 100 : 0;
$revenue_change = $prev_month_stats['total_payments'] ? 
    (($summary['total_payments'] - $prev_month_stats['total_payments']) / $prev_month_stats['total_payments']) * 100 : 0;

// Export functionality
if (isset($_GET['export'])) {
    exportReport($_GET['export'], $start_date, $end_date, $pdo);
}

function exportReport($type, $start_date, $end_date, $pdo) {
    header('Content-Type: text/csv; charset=utf-8');
    
    switch($type) {
        case 'trucks':
            $filename = 'truck_performance_' . $start_date . '_to_' . $end_date . '.csv';
            $sql = "SELECT 
                    t.number_plate,
                    COUNT(*) as trip_count,
                    SUM(tr.cargo_weight) as total_cargo,
                    SUM(tr.diesel_used) as total_diesel,
                    SUM(tr.amount_paid) as total_earnings,
                    SUM(tr.diesel_used) / SUM(tr.cargo_weight) as efficiency
                    FROM trips tr
                    JOIN trucks t ON tr.truck_id = t.id
                    WHERE tr.trip_date BETWEEN :start_date AND :end_date
                    GROUP BY t.id
                    ORDER BY total_earnings DESC";
            break;
            
        case 'drivers':
            $filename = 'driver_performance_' . $start_date . '_to_' . $end_date . '.csv';
            $sql = "SELECT 
                    d.name,
                    d.license_number,
                    COUNT(*) as trip_count,
                    SUM(tr.cargo_weight) as total_cargo,
                    SUM(tr.amount_paid) as total_earnings
                    FROM trips tr
                    JOIN drivers d ON tr.driver_id = d.id
                    WHERE tr.trip_date BETWEEN :start_date AND :end_date
                    GROUP BY d.id
                    ORDER BY total_earnings DESC";
            break;
            
        case 'summary':
        default:
            $filename = 'summary_report_' . $start_date . '_to_' . $end_date . '.csv';
            $sql = "SELECT 
                    COUNT(*) as total_trips,
                    SUM(cargo_weight) as total_cargo,
                    SUM(diesel_used) as total_diesel,
                    SUM(amount_paid) as total_payments
                    FROM trips 
                    WHERE trip_date BETWEEN :start_date AND :end_date";
            break;
    }
    
    header('Content-Disposition: attachment; filename=' . $filename);
    $output = fopen('php://output', 'w');
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":start_date", $start_date, PDO::PARAM_STR);
    $stmt->bindParam(":end_date", $end_date, PDO::PARAM_STR);
    $stmt->execute();
    
    if ($type == 'summary') {
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        fputcsv($output, array('Metric', 'Value'));
        fputcsv($output, array('Total Trips', $data['total_trips']));
        fputcsv($output, array('Total Cargo (tons)', $data['total_cargo']));
        fputcsv($output, array('Total Diesel Used (L)', $data['total_diesel']));
        fputcsv($output, array('Total Payments (KSH)', $data['total_payments']));
    } else {
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($data)) {
            fputcsv($output, array_keys($data[0]));
            foreach ($data as $row) {
                fputcsv($output, $row);
            }
        }
    }
    
    fclose($output);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advanced Reports - ADRIOT SYSTEMS COMPANY</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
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

        .report-controls {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            margin-bottom: 2rem;
        }

        .controls-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr auto;
            gap: 1.5rem;
            align-items: end;
        }

        @media (max-width: 1024px) {
            .controls-grid {
                grid-template-columns: 1fr;
            }
        }

        .form-group {
            margin-bottom: 0;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #2c3e50;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
        }

        .form-group input:focus, .form-group select:focus {
            border-color: #09f015ff;
            outline: none;
            box-shadow: 0 0 0 3px rgba(9, 240, 21, 0.1);
        }

        .btn-generate {
            padding: 12px 30px;
            background: linear-gradient(135deg, #09f015ff, #3dbd43ff);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            transition: all 0.3s ease;
            font-family: 'Montserrat', sans-serif;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            white-space: nowrap;
        }

        .btn-generate:hover {
            background: linear-gradient(135deg, #3dbd43ff, #09f015ff);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(9, 240, 21, 0.3);
        }

        .summary-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2.5rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border-left: 5px solid #09f015ff;
            position: relative;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .stat-card.trips { border-left-color: #3498db; }
        .stat-card.cargo { border-left-color: #9b59b6; }
        .stat-card.diesel { border-left-color: #f39c12; }
        .stat-card.revenue { border-left-color: #e74c3c; }
        .stat-card.efficiency { border-left-color: #27ae60; }
        .stat-card.performance { border-left-color: #8e44ad; }

        .stat-card h3 {
            font-size: 0.9rem;
            color: #7f8c8d;
            margin-bottom: 0.8rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .stat-card p {
            font-size: 2rem;
            font-weight: 700;
            color: #2c3e50;
            margin: 0;
        }

        .change-indicator {
            position: absolute;
            top: 10px;
            right: 10px;
            font-size: 0.8rem;
            padding: 2px 8px;
            border-radius: 12px;
            font-weight: 600;
        }

        .change-positive {
            background: #d4edda;
            color: #155724;
        }

        .change-negative {
            background: #f8d7da;
            color: #721c24;
        }

        .change-neutral {
            background: #e2e3e5;
            color: #383d41;
        }

        .chart-container {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            margin-bottom: 2rem;
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .chart-header h3 {
            font-family: 'Montserrat', sans-serif;
            font-size: 1.5rem;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .chart-actions {
            display: flex;
            gap: 0.5rem;
        }

        .chart-btn {
            padding: 6px 12px;
            border: 2px solid #e1e5e9;
            border-radius: 6px;
            background: white;
            cursor: pointer;
            font-size: 0.8rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .chart-btn.active, .chart-btn:hover {
            background: #09f015ff;
            color: white;
            border-color: #09f015ff;
        }

        .chart-wrapper {
            height: 300px;
            position: relative;
        }

        .report-section {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            margin-bottom: 2rem;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .section-header h3 {
            font-family: 'Montserrat', sans-serif;
            font-size: 1.5rem;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .export-actions {
            display: flex;
            gap: 0.5rem;
        }

        .btn-export {
            padding: 8px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 6px;
            background: white;
            cursor: pointer;
            font-size: 0.8rem;
            font-weight: 500;
            transition: all 0.3s ease;
            text-decoration: none;
            color: #333;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .btn-export:hover {
            background: #09f015ff;
            color: white;
            border-color: #09f015ff;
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

        .performance-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .badge-high { background: #d4edda; color: #155724; }
        .badge-medium { background: #fff3cd; color: #856404; }
        .badge-low { background: #f8d7da; color: #721c24; }

        .efficiency-value {
            font-weight: 600;
            color: #2c3e50;
        }

        .revenue-value {
            font-weight: 700;
            color: #27ae60;
        }

        footer {
            text-align: center;
            padding: 2rem;
            margin-top: 2rem;
            color: #7f8c8d;
            border-top: 1px solid #ecf0f1;
            font-size: 0.9rem;
        }

        @media (max-width: 768px) {
            nav {
                flex-direction: column;
                gap: 0.8rem;
            }
            
            .summary-stats {
                grid-template-columns: 1fr;
            }
            
            .chart-header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .section-header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .export-actions {
                justify-content: center;
            }
            
            table {
                display: block;
                overflow-x: auto;
            }
        }

        .report-period {
            text-align: center;
            color: #7f8c8d;
            margin-bottom: 2rem;
            font-size: 1.1rem;
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #7f8c8d;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>ADRIOT SYSTEMS COMPANY</h1>
            <nav>
                <a href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="trucks.php"><i class="fas fa-truck"></i> Trucks</a>
                <a href="drivers.php"><i class="fas fa-id-card"></i> Drivers</a>
                <a href="trips.php"><i class="fas fa-route"></i> Trips</a>
                <a href="cargo.php"><i class="fas fa-box"></i> Cargo Types</a>
                <a href="reports.php" class="active"><i class="fas fa-chart-bar"></i> Reports</a>
                <a href="logout.php" style="background: rgba(231, 76, 60, 0.8);"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </nav>
        </header>

        <main>
            <h2><i class="fas fa-analytics"></i> Advanced Analytics & Reports</h2>
            
            <div class="report-period">
                <i class="fas fa-calendar-alt"></i> Reporting Period: 
                <?php echo date('F j, Y', strtotime($start_date)); ?> to <?php echo date('F j, Y', strtotime($end_date)); ?>
                (<?php echo $days_diff; ?> days)
            </div>

            <!-- Report Controls -->
            <div class="report-controls">
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                    <div class="controls-grid">
                        <div class="form-group">
                            <label for="start_date"><i class="fas fa-calendar-day"></i> Start Date</label>
                            <input type="date" id="start_date" name="start_date" value="<?php echo $start_date; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="end_date"><i class="fas fa-calendar-day"></i> End Date</label>
                            <input type="date" id="end_date" name="end_date" value="<?php echo $end_date; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="report_type"><i class="fas fa-chart-line"></i> Report Type</label>
                            <select id="report_type" name="report_type">
                                <option value="summary" <?php echo $report_type == 'summary' ? 'selected' : ''; ?>>Summary Report</option>
                                <option value="detailed" <?php echo $report_type == 'detailed' ? 'selected' : ''; ?>>Detailed Analysis</option>
                                <option value="performance" <?php echo $report_type == 'performance' ? 'selected' : ''; ?>>Performance Metrics</option>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn-generate">
                            <i class="fas fa-sync-alt"></i> Generate Report
                        </button>
                    </div>
                </form>
            </div>

            <!-- Summary Statistics -->
            <div class="summary-stats">
                <div class="stat-card trips">
                    <h3><i class="fas fa-route"></i> Total Trips</h3>
                    <p><?php echo $summary['total_trips'] ?? 0; ?></p>
                    <?php if ($trips_change != 0): ?>
                        <span class="change-indicator <?php echo $trips_change > 0 ? 'change-positive' : 'change-negative'; ?>">
                            <?php echo $trips_change > 0 ? '↑' : '↓'; ?> <?php echo number_format(abs($trips_change), 1); ?>%
                        </span>
                    <?php endif; ?>
                </div>
                
                <div class="stat-card cargo">
                    <h3><i class="fas fa-weight-hanging"></i> Total Cargo</h3>
                    <p><?php echo number_format($summary['total_cargo'] ?? 0, 1); ?> tons</p>
                    <?php if ($cargo_change != 0): ?>
                        <span class="change-indicator <?php echo $cargo_change > 0 ? 'change-positive' : 'change-negative'; ?>">
                            <?php echo $cargo_change > 0 ? '↑' : '↓'; ?> <?php echo number_format(abs($cargo_change), 1); ?>%
                        </span>
                    <?php endif; ?>
                </div>
                
                <div class="stat-card diesel">
                    <h3><i class="fas fa-gas-pump"></i> Diesel Used</h3>
                    <p><?php echo number_format($summary['total_diesel'] ?? 0, 1); ?> L</p>
                </div>
                
                <div class="stat-card revenue">
                    <h3><i class="fas fa-money-bill-wave"></i> Total Revenue</h3>
                    <p>KSH <?php echo number_format($summary['total_payments'] ?? 0); ?></p>
                    <?php if ($revenue_change != 0): ?>
                        <span class="change-indicator <?php echo $revenue_change > 0 ? 'change-positive' : 'change-negative'; ?>">
                            <?php echo $revenue_change > 0 ? '↑' : '↓'; ?> <?php echo number_format(abs($revenue_change), 1); ?>%
                        </span>
                    <?php endif; ?>
                </div>
                
                <div class="stat-card efficiency">
                    <h3><i class="fas fa-tachometer-alt"></i> Avg Efficiency</h3>
                    <p><?php echo number_format($summary['overall_efficiency'] ?? 0, 2); ?> L/ton</p>
                </div>
                
                <div class="stat-card performance">
                    <h3><i class="fas fa-chart-line"></i> Revenue/Ton</h3>
                    <p>KSH <?php echo number_format($summary['revenue_per_ton'] ?? 0, 2); ?></p>
                </div>
            </div>

            <!-- Daily Trends Chart -->
            <div class="chart-container">
                <div class="chart-header">
                    <h3><i class="fas fa-chart-line"></i> Daily Performance Trends</h3>
                    <div class="chart-actions">
                        <button class="chart-btn active" data-chart="earnings">Earnings</button>
                        <button class="chart-btn" data-chart="trips">Trips</button>
                        <button class="chart-btn" data-chart="cargo">Cargo</button>
                        <button class="chart-btn" data-chart="diesel">Diesel</button>
                    </div>
                </div>
                <div class="chart-wrapper">
                    <canvas id="trendsChart"></canvas>
                </div>
            </div>

            <!-- Truck Performance -->
            <div class="report-section">
                <div class="section-header">
                    <h3><i class="fas fa-truck"></i> Truck Performance Analysis</h3>
                    <div class="export-actions">
                        <a href="?export=trucks&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" class="btn-export"><i class="fas fa-file-csv"></i> CSV</a>
                        <a href="#" class="btn-export" onclick="window.print()"><i class="fas fa-print"></i> Print</a>
                    </div>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>Truck</th>
                            <th>Trips</th>
                            <th>Total Cargo (tons)</th>
                            <th>Diesel Used (L)</th>
                            <th>Revenue</th>
                            <th>Efficiency (L/ton)</th>
                            <th>Revenue/Ton</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($truck_stats)): ?>
                            <?php foreach ($truck_stats as $stat): 
                                $efficiency_class = $stat['efficiency'] < 2 ? 'badge-high' : ($stat['efficiency'] < 4 ? 'badge-medium' : 'badge-low');
                            ?>
                                <tr>
                                    <td><strong><?php echo $stat['number_plate']; ?></strong></td>
                                    <td><?php echo $stat['trip_count']; ?></td>
                                    <td><?php echo number_format($stat['total_cargo'], 1); ?></td>
                                    <td><?php echo number_format($stat['total_diesel'], 1); ?></td>
                                    <td class="revenue-value">KSH <?php echo number_format($stat['total_earnings']); ?></td>
                                    <td>
                                        <span class="performance-badge <?php echo $efficiency_class; ?>">
                                            <?php echo number_format($stat['efficiency'], 2); ?>
                                        </span>
                                    </td>
                                    <td class="revenue-value">KSH <?php echo number_format($stat['revenue_per_ton'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state">
                                        <i class="fas fa-chart-bar"></i>
                                        <h3>No Data Available</h3>
                                        <p>No truck performance data found for the selected period.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Driver Performance -->
            <div class="report-section">
                <div class="section-header">
                    <h3><i class="fas fa-users"></i> Driver Performance Report</h3>
                    <div class="export-actions">
                        <a href="?export=drivers&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" class="btn-export"><i class="fas fa-file-csv"></i> CSV</a>
                        <a href="#" class="btn-export" onclick="window.print()"><i class="fas fa-print"></i> Print</a>
                    </div>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>Driver</th>
                            <th>License</th>
                            <th>Trips</th>
                            <th>Total Cargo (tons)</th>
                            <th>Total Earnings</th>
                            <th>Avg/Trip</th>
                            <th>Efficiency</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($driver_stats)): ?>
                            <?php foreach ($driver_stats as $stat): ?>
                                <tr>
                                    <td><strong><?php echo $stat['name']; ?></strong></td>
                                    <td><code><?php echo $stat['license_number']; ?></code></td>
                                    <td><?php echo $stat['trip_count']; ?></td>
                                    <td><?php echo number_format($stat['total_cargo'], 1); ?></td>
                                    <td class="revenue-value">KSH <?php echo number_format($stat['total_earnings']); ?></td>
                                    <td>KSH <?php echo number_format($stat['avg_earnings_per_trip'], 2); ?></td>
                                    <td class="efficiency-value"><?php echo number_format($stat['efficiency'], 2); ?> L/ton</td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state">
                                        <i class="fas fa-user-friends"></i>
                                        <h3>No Data Available</h3>
                                        <p>No driver performance data found for the selected period.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Cargo Type Analysis -->
            <div class="report-section">
                <div class="section-header">
                    <h3><i class="fas fa-boxes"></i> Cargo Type Performance</h3>
                    <div class="export-actions">
                        <a href="?export=summary&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" class="btn-export"><i class="fas fa-file-csv"></i> CSV</a>
                        <a href="#" class="btn-export" onclick="window.print()"><i class="fas fa-print"></i> Print</a>
                    </div>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>Cargo Type</th>
                            <th>Trips</th>
                            <th>Total Weight (tons)</th>
                            <th>Total Revenue</th>
                            <th>Avg Revenue/Trip</th>
                            <th>Revenue/Ton</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($cargo_stats)): ?>
                            <?php foreach ($cargo_stats as $stat): ?>
                                <tr>
                                    <td><strong><?php echo $stat['cargo_type']; ?></strong></td>
                                    <td><?php echo $stat['trip_count']; ?></td>
                                    <td><?php echo number_format($stat['total_weight'], 1); ?></td>
                                    <td class="revenue-value">KSH <?php echo number_format($stat['total_revenue']); ?></td>
                                    <td>KSH <?php echo number_format($stat['avg_revenue_per_trip'], 2); ?></td>
                                    <td class="revenue-value">KSH <?php echo number_format($stat['revenue_per_ton'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6">
                                    <div class="empty-state">
                                        <i class="fas fa-boxes"></i>
                                        <h3>No Data Available</h3>
                                        <p>No cargo type data found for the selected period.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>

        <footer>
            <p>&copy; <?php echo date('Y'); ?> ADRIOT SYSTEMS COMPANY. All rights reserved.</p>
        </footer>
    </div>

    <script>
        // Initialize the trends chart
        const trendsCtx = document.getElementById('trendsChart').getContext('2d');
        const trendsChart = new Chart(trendsCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($chart_dates); ?>,
                datasets: [{
                    label: 'Daily Earnings (KSH)',
                    data: <?php echo json_encode($chart_earnings); ?>,
                    borderColor: '#09f015ff',
                    backgroundColor: 'rgba(9, 240, 21, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            drawBorder: false
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        // Chart type switcher
        document.querySelectorAll('.chart-btn').forEach(button => {
            button.addEventListener('click', function() {
                // Update active state
                document.querySelectorAll('.chart-btn').forEach(btn => btn.classList.remove('active'));
                this.classList.add('active');
                
                // Update chart data based on selection
                const chartType = this.getAttribute('data-chart');
                updateChart(chartType);
            });
        });

        function updateChart(type) {
            let newData = [];
            let label = '';
            let color = '';
            
            switch(type) {
                case 'trips':
                    newData = <?php echo json_encode($chart_trips); ?>;
                    label = 'Daily Trips';
                    color = '#3498db';
                    break;
                case 'cargo':
                    newData = <?php echo json_encode($chart_cargo); ?>;
                    label = 'Daily Cargo (tons)';
                    color = '#9b59b6';
                    break;
                case 'diesel':
                    newData = <?php echo json_encode($chart_diesel); ?>;
                    label = 'Daily Diesel (L)';
                    color = '#f39c12';
                    break;
                case 'earnings':
                default:
                    newData = <?php echo json_encode($chart_earnings); ?>;
                    label = 'Daily Earnings (KSH)';
                    color = '#09f015ff';
                    break;
            }
            
            trendsChart.data.datasets[0].data = newData;
            trendsChart.data.datasets[0].label = label;
            trendsChart.data.datasets[0].borderColor = color;
            trendsChart.data.datasets[0].backgroundColor = color.replace(')', ', 0.1)').replace('rgb', 'rgba');
            trendsChart.update();
        }

        // Auto-refresh data every 5 minutes
        setInterval(() => {
            // You could implement AJAX refresh here if needed
            console.log('Data refresh interval reached');
        }, 300000);
    </script>
</body>
</html>