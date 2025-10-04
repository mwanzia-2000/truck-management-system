<?php
// Include config file
require_once "config.php";

// Display success message from delete operation
if (isset($_SESSION['success_message'])) {
    $success_msg = $_SESSION['success_message'];
    unset($_SESSION['success_message']); // Clear the message after displaying
}

// Initialize variables
$truck_id = $driver_id = $cargo_type_id = $cargo_weight = $diesel_used = $trip_date = $amount_paid = $notes = "";
$truck_id_err = $driver_id_err = $cargo_type_id_err = $cargo_weight_err = $diesel_used_err = $trip_date_err = $amount_paid_err = "";
$success_msg = "";

// Process form data when submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate truck
    if (empty(trim($_POST["truck_id"]))) {
        $truck_id_err = "Please select a truck.";
    } else {
        $truck_id = trim($_POST["truck_id"]);
    }
    
    // Validate driver
    if (empty(trim($_POST["driver_id"]))) {
        $driver_id_err = "Please select a driver.";
    } else {
        $driver_id = trim($_POST["driver_id"]);
    }
    
    // Validate cargo type
    if (empty(trim($_POST["cargo_type_id"]))) {
        $cargo_type_id_err = "Please select a cargo type.";
    } else {
        $cargo_type_id = trim($_POST["cargo_type_id"]);
    }
    
    // Validate cargo weight
    if (empty(trim($_POST["cargo_weight"]))) {
        $cargo_weight_err = "Please enter cargo weight.";
    } else if (trim($_POST["cargo_weight"]) <= 0) {
        $cargo_weight_err = "Cargo weight must be greater than 0.";
    } else {
        $cargo_weight = trim($_POST["cargo_weight"]);
    }
    
    // Validate diesel used
    if (empty(trim($_POST["diesel_used"]))) {
        $diesel_used_err = "Please enter diesel used.";
    } else if (trim($_POST["diesel_used"]) <= 0) {
        $diesel_used_err = "Diesel used must be greater than 0.";
    } else {
        $diesel_used = trim($_POST["diesel_used"]);
    }
    
    // Validate trip date
    if (empty(trim($_POST["trip_date"]))) {
        $trip_date_err = "Please enter trip date.";
    } else {
        $trip_date = trim($_POST["trip_date"]);
        // Check if trip date is not in the future
        if (strtotime($trip_date) > time()) {
            $trip_date_err = "Trip date cannot be in the future.";
        }
    }
    
    // Validate amount paid
    if (empty(trim($_POST["amount_paid"]))) {
        $amount_paid_err = "Please enter amount paid.";
    } else if (trim($_POST["amount_paid"]) <= 0) {
        $amount_paid_err = "Amount paid must be greater than 0.";
    } else {
        $amount_paid = trim($_POST["amount_paid"]);
    }
    
    // Get notes
    $notes = trim($_POST["notes"]);
    
    // Check input errors before inserting
    if (empty($truck_id_err) && empty($driver_id_err) && empty($cargo_type_id_err) && 
        empty($cargo_weight_err) && empty($diesel_used_err) && empty($trip_date_err) && empty($amount_paid_err)) {
        
        // Check if truck has sufficient diesel
        $diesel_check_sql = "SELECT current_diesel FROM trucks WHERE id = :truck_id";
        $diesel_check_stmt = $pdo->prepare($diesel_check_sql);
        $diesel_check_stmt->bindParam(":truck_id", $truck_id, PDO::PARAM_INT);
        $diesel_check_stmt->execute();
        $current_diesel = $diesel_check_stmt->fetch()['current_diesel'];
        
        if ($current_diesel < $diesel_used) {
            $diesel_used_err = "Insufficient diesel in truck. Available: " . $current_diesel . "L";
        } else {
            // Prepare an insert statement
            $sql = "INSERT INTO trips (truck_id, driver_id, cargo_type_id, cargo_weight, diesel_used, trip_date, amount_paid, notes) 
                    VALUES (:truck_id, :driver_id, :cargo_type_id, :cargo_weight, :diesel_used, :trip_date, :amount_paid, :notes)";
            
            if ($stmt = $pdo->prepare($sql)) {
                // Bind variables to the prepared statement as parameters
                $stmt->bindParam(":truck_id", $param_truck_id, PDO::PARAM_INT);
                $stmt->bindParam(":driver_id", $param_driver_id, PDO::PARAM_INT);
                $stmt->bindParam(":cargo_type_id", $param_cargo_type_id, PDO::PARAM_INT);
                $stmt->bindParam(":cargo_weight", $param_cargo_weight, PDO::PARAM_STR);
                $stmt->bindParam(":diesel_used", $param_diesel_used, PDO::PARAM_STR);
                $stmt->bindParam(":trip_date", $param_trip_date, PDO::PARAM_STR);
                $stmt->bindParam(":amount_paid", $param_amount_paid, PDO::PARAM_STR);
                $stmt->bindParam(":notes", $param_notes, PDO::PARAM_STR);
                
                // Set parameters
                $param_truck_id = $truck_id;
                $param_driver_id = $driver_id;
                $param_cargo_type_id = $cargo_type_id;
                $param_cargo_weight = $cargo_weight;
                $param_diesel_used = $diesel_used;
                $param_trip_date = $trip_date;
                $param_amount_paid = $amount_paid;
                $param_notes = $notes;
                
                // Attempt to execute the prepared statement
                if ($stmt->execute()) {
                    // Update truck's current diesel
                    $update_sql = "UPDATE trucks SET current_diesel = current_diesel - :diesel_used WHERE id = :truck_id";
                    $update_stmt = $pdo->prepare($update_sql);
                    $update_stmt->bindParam(":diesel_used", $param_diesel_used, PDO::PARAM_STR);
                    $update_stmt->bindParam(":truck_id", $param_truck_id, PDO::PARAM_INT);
                    $update_stmt->execute();
                    
                    $success_msg = "Trip recorded successfully!";
                    // Clear form fields
                    $truck_id = $driver_id = $cargo_type_id = $cargo_weight = $diesel_used = $amount_paid = $notes = "";
                    $trip_date = date('Y-m-d');
                } else {
                    echo "Something went wrong. Please try again later.";
                }
            }
        }
    }
}

// Get all trucks, drivers, and cargo types for dropdowns
$trucks = $pdo->query("SELECT id, number_plate, current_diesel FROM trucks WHERE status = 'active'")->fetchAll(PDO::FETCH_ASSOC);
$drivers = $pdo->query("SELECT id, name FROM drivers WHERE status = 'active'")->fetchAll(PDO::FETCH_ASSOC);
$cargo_types = $pdo->query("SELECT id, name FROM cargo_types")->fetchAll(PDO::FETCH_ASSOC);

// Get all trips with related data and additional statistics
$sql = "SELECT t.id, tr.number_plate, d.name as driver_name, ct.name as cargo_type, 
        t.cargo_weight, t.diesel_used, t.trip_date, t.amount_paid, t.notes,
        (t.amount_paid / t.cargo_weight) as rate_per_ton,
        (t.diesel_used / t.cargo_weight) as efficiency
        FROM trips t 
        JOIN trucks tr ON t.truck_id = tr.id 
        JOIN drivers d ON t.driver_id = d.id 
        JOIN cargo_types ct ON t.cargo_type_id = ct.id 
        ORDER BY t.trip_date DESC, t.created_at DESC 
        LIMIT 50";
$trips = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

// Get statistics for dashboard
$today_trips = $pdo->query("SELECT COUNT(*) as count FROM trips WHERE trip_date = CURDATE()")->fetch()['count'];
$week_trips = $pdo->query("SELECT COUNT(*) as count FROM trips WHERE trip_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)")->fetch()['count'];
$month_revenue = $pdo->query("SELECT COALESCE(SUM(amount_paid), 0) as total FROM trips WHERE MONTH(trip_date) = MONTH(CURDATE())")->fetch()['total'];
$total_trips = $pdo->query("SELECT COUNT(*) as count FROM trips")->fetch()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trip Management - ADRIOT SYSTEMS COMPANY</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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

        .stats-overview {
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
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .stat-card.today { border-left-color: #3498db; }
        .stat-card.week { border-left-color: #9b59b6; }
        .stat-card.revenue { border-left-color: #f39c12; }
        .stat-card.total { border-left-color: #e74c3c; }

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

        .content-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        @media (max-width: 1024px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        .form-container {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            height: fit-content;
            position: sticky;
            top: 2rem;
        }

        .form-container h3 {
            font-family: 'Montserrat', sans-serif;
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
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

        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
        }

        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            border-color: #09f015ff;
            outline: none;
            box-shadow: 0 0 0 3px rgba(9, 240, 21, 0.1);
        }

        .form-group textarea {
            min-height: 80px;
            resize: vertical;
        }

        .help-block {
            color: #e74c3c;
            font-size: 0.85rem;
            margin-top: 0.5rem;
            display: block;
        }

        .btn-primary {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #09f015ff, #3dbd43ff);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            transition: all 0.3s ease;
            font-family: 'Montserrat', sans-serif;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #3dbd43ff, #09f015ff);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(9, 240, 21, 0.3);
        }

        .success-message {
            background: linear-gradient(135deg, #09f015ff, #3dbd43ff);
            color: white;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            text-align: center;
            font-weight: 500;
            animation: slideIn 0.5s ease-out;
        }

        @keyframes slideIn {
            from { transform: translateY(-20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .diesel-info {
            font-size: 0.8rem;
            color: #7f8c8d;
            margin-top: 0.3rem;
        }

        .diesel-warning {
            color: #e74c3c;
            font-weight: 600;
        }

        .table-container {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .table-container h3 {
            font-family: 'Montserrat', sans-serif;
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            gap: 1rem;
        }

        .search-box {
            flex: 1;
            position: relative;
        }

        .search-box input {
            width: 100%;
            padding: 10px 15px 10px 40px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 0.9rem;
        }

        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #7f8c8d;
        }

        .date-filter {
            display: flex;
            gap: 0.5rem;
        }

        .date-btn {
            padding: 8px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            background: white;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .date-btn.active, .date-btn:hover {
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

        .trip-date {
            font-weight: 600;
            color: #2c3e50;
        }

        .trip-info {
            display: flex;
            flex-direction: column;
            gap: 0.2rem;
        }

        .truck-info {
            font-weight: 600;
            color: #2c3e50;
        }

        .driver-info {
            font-size: 0.9rem;
            color: #7f8c8d;
        }

        .cargo-badge {
            background: #e8f5e8;
            color: #155724;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }

        .amount-paid {
            font-weight: 700;
            color: #27ae60;
        }

        .efficiency {
            font-size: 0.8rem;
            color: #7f8c8d;
        }

        .notes-preview {
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn-edit, .btn-delete {
            padding: 6px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.8rem;
            font-weight: 500;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .btn-edit {
            background: #3498db;
            color: white;
        }

        .btn-edit:hover {
            background: #2980b9;
            transform: translateY(-1px);
        }

        .btn-delete {
            background: #e74c3c;
            color: white;
        }

        .btn-delete:hover {
            background: #c0392b;
            transform: translateY(-1px);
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
            
            .content-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }
            
            .form-container {
                position: static;
            }
            
            .table-header {
                flex-direction: column;
            }
            
            .date-filter {
                width: 100%;
                justify-content: center;
            }
            
            table {
                display: block;
                overflow-x: auto;
            }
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
                <a href="trips.php" class="active"><i class="fas fa-route"></i> Trips</a>
                <a href="cargo.php"><i class="fas fa-box"></i> Cargo Types</a>
                <a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a>
                <a href="logout.php" style="background: rgba(231, 76, 60, 0.8);"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </nav>
        </header>

        <main>
            <h2><i class="fas fa-route"></i> Trip Management</h2>
            
            <!-- Statistics Overview -->
            <div class="stats-overview">
                <div class="stat-card today">
                    <h3><i class="fas fa-calendar-day"></i> Today's Trips</h3>
                    <p><?php echo $today_trips; ?></p>
                </div>
                <div class="stat-card week">
                    <h3><i class="fas fa-calendar-week"></i> This Week</h3>
                    <p><?php echo $week_trips; ?></p>
                </div>
                <div class="stat-card revenue">
                    <h3><i class="fas fa-money-bill-wave"></i> Monthly Revenue</h3>
                    <p>KSH <?php echo number_format($month_revenue); ?></p>
                </div>
                <div class="stat-card total">
                    <h3><i class="fas fa-chart-line"></i> Total Trips</h3>
                    <p><?php echo $total_trips; ?></p>
                </div>
            </div>

            <div class="content-grid">
                <!-- Record Trip Form -->
                <div class="form-container">
                    <h3><i class="fas fa-plus-circle"></i> Record New Trip</h3>
                    
                    <?php if (!empty($success_msg)): ?>
                        <div class="success-message">
                            <i class="fas fa-check-circle"></i> <?php echo $success_msg; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" id="tripForm">
                        <div class="form-group">
                            <label for="truck_id"><i class="fas fa-truck"></i> Truck</label>
                            <select id="truck_id" name="truck_id" required>
                                <option value="">Select Truck</option>
                                <?php foreach ($trucks as $truck): ?>
                                    <option value="<?php echo $truck['id']; ?>" data-diesel="<?php echo $truck['current_diesel']; ?>">
                                        <?php echo $truck['number_plate']; ?> (<?php echo $truck['current_diesel']; ?>L available)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="help-block"><?php echo $truck_id_err; ?></span>
                        </div>
                        
                        <div class="form-group">
                            <label for="driver_id"><i class="fas fa-user"></i> Driver</label>
                            <select id="driver_id" name="driver_id" required>
                                <option value="">Select Driver</option>
                                <?php foreach ($drivers as $driver): ?>
                                    <option value="<?php echo $driver['id']; ?>"><?php echo $driver['name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                            <span class="help-block"><?php echo $driver_id_err; ?></span>
                        </div>
                        
                        <div class="form-group">
                            <label for="cargo_type_id"><i class="fas fa-box"></i> Cargo Type</label>
                            <select id="cargo_type_id" name="cargo_type_id" required>
                                <option value="">Select Cargo Type</option>
                                <?php foreach ($cargo_types as $cargo): ?>
                                    <option value="<?php echo $cargo['id']; ?>"><?php echo $cargo['name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                            <span class="help-block"><?php echo $cargo_type_id_err; ?></span>
                        </div>
                        
                        <div class="form-group">
                            <label for="cargo_weight"><i class="fas fa-weight-hanging"></i> Cargo Weight (tons)</label>
                            <input type="number" step="0.01" id="cargo_weight" name="cargo_weight" 
                                   value="<?php echo htmlspecialchars($cargo_weight); ?>" placeholder="e.g., 15.50" required>
                            <span class="help-block"><?php echo $cargo_weight_err; ?></span>
                        </div>
                        
                        <div class="form-group">
                            <label for="diesel_used"><i class="fas fa-gas-pump"></i> Diesel Used (Liters)</label>
                            <input type="number" step="0.01" id="diesel_used" name="diesel_used" 
                                   value="<?php echo htmlspecialchars($diesel_used); ?>" placeholder="e.g., 45.00" required>
                            <span class="help-block"><?php echo $diesel_used_err; ?></span>
                            <div class="diesel-info" id="dieselInfo">Select a truck to see available diesel</div>
                        </div>
                        
                        <div class="form-group">
                            <label for="trip_date"><i class="fas fa-calendar-alt"></i> Trip Date</label>
                            <input type="date" id="trip_date" name="trip_date" 
                                   value="<?php echo htmlspecialchars($trip_date ?: date('Y-m-d')); ?>" required>
                            <span class="help-block"><?php echo $trip_date_err; ?></span>
                        </div>
                        
                        <div class="form-group">
                            <label for="amount_paid"><i class="fas fa-money-bill-wave"></i> Amount Paid (KSH)</label>
                            <input type="number" step="0.01" id="amount_paid" name="amount_paid" 
                                   value="<?php echo htmlspecialchars($amount_paid); ?>" placeholder="e.g., 50000.00" required>
                            <span class="help-block"><?php echo $amount_paid_err; ?></span>
                        </div>
                        
                        <div class="form-group">
                            <label for="notes"><i class="fas fa-sticky-note"></i> Notes</label>
                            <textarea id="notes" name="notes" placeholder="Additional notes about the trip"><?php echo htmlspecialchars($notes); ?></textarea>
                        </div>
                        
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> Record Trip
                        </button>
                    </form>
                </div>

                <!-- Trips Table -->
                <div class="table-container">
                    <div class="table-header">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="searchInput" placeholder="Search trips...">
                        </div>
                        <div class="date-filter">
                            <button class="date-btn active" data-days="all">All</button>
                            <button class="date-btn" data-days="7">Last 7 Days</button>
                            <button class="date-btn" data-days="30">Last 30 Days</button>
                            <button class="date-btn" data-days="365">Last Year</button>
                        </div>
                    </div>
                    
                    <h3><i class="fas fa-history"></i> Recent Trips</h3>
                    
                    <table id="tripsTable">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Truck & Driver</th>
                                <th>Cargo</th>
                                <th>Weight</th>
                                <th>Diesel</th>
                                <th>Amount</th>
                                <th>Efficiency</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($trips)): ?>
                                <?php foreach ($trips as $trip): ?>
                                    <tr data-date="<?php echo $trip['trip_date']; ?>">
                                        <td>
                                            <div class="trip-date"><?php echo date('M j, Y', strtotime($trip['trip_date'])); ?></div>
                                            <div style="font-size: 0.8rem; color: #7f8c8d;"><?php echo date('D', strtotime($trip['trip_date'])); ?></div>
                                        </td>
                                        <td>
                                            <div class="trip-info">
                                                <div class="truck-info"><?php echo $trip['number_plate']; ?></div>
                                                <div class="driver-info"><?php echo $trip['driver_name']; ?></div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="cargo-badge"><?php echo $trip['cargo_type']; ?></span>
                                        </td>
                                        <td>
                                            <strong><?php echo number_format($trip['cargo_weight'], 1); ?> tons</strong>
                                        </td>
                                        <td>
                                            <?php echo number_format($trip['diesel_used'], 1); ?>L
                                        </td>
                                        <td>
                                            <div class="amount-paid">KSH <?php echo number_format($trip['amount_paid']); ?></div>
                                            <div class="efficiency">KSH <?php echo number_format($trip['rate_per_ton'], 1); ?>/ton</div>
                                        </td>
                                        <td>
                                            <div class="efficiency">
                                                <?php echo number_format($trip['efficiency'], 2); ?> L/ton
                                            </div>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="edit_trip.php?id=<?php echo $trip['id']; ?>" class="btn-edit">
                                                    <i class="fas fa-edit"></i> Edit
                                                </a>
                                                <a href="delete_trip.php?id=<?php echo $trip['id']; ?>" 
                                                   class="btn-delete" 
                                                   onclick="return confirm('Are you sure you want to delete this trip?')">
                                                    <i class="fas fa-trash"></i> Delete
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 2rem; color: #7f8c8d;">
                                        <i class="fas fa-route" style="font-size: 3rem; margin-bottom: 1rem; display: block; opacity: 0.5;"></i>
                                        No trips recorded yet. Record your first trip to get started!
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>

        <footer>
            <p>&copy; <?php echo date('Y'); ?> ADRIOT SYSTEMS COMPANY | Trip Management System</p>
        </footer>
    </div>

    <script>
        // Diesel availability check
        document.getElementById('truck_id').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const availableDiesel = selectedOption.getAttribute('data-diesel');
            const dieselInfo = document.getElementById('dieselInfo');
            
            if (availableDiesel) {
                dieselInfo.textContent = 'Available diesel: ' + availableDiesel + 'L';
                dieselInfo.className = 'diesel-info';
            } else {
                dieselInfo.textContent = 'Select a truck to see available diesel';
                dieselInfo.className = 'diesel-info';
            }
        });

        // Real-time diesel validation
        document.getElementById('diesel_used').addEventListener('input', function() {
            const truckSelect = document.getElementById('truck_id');
            const selectedOption = truckSelect.options[truckSelect.selectedIndex];
            const availableDiesel = parseFloat(selectedOption.getAttribute('data-diesel')) || 0;
            const dieselUsed = parseFloat(this.value) || 0;
            const dieselInfo = document.getElementById('dieselInfo');
            
            if (dieselUsed > availableDiesel) {
                dieselInfo.innerHTML = 'Available diesel: ' + availableDiesel + 'L <span class="diesel-warning">(Insufficient!)</span>';
                dieselInfo.className = 'diesel-info diesel-warning';
            } else if (availableDiesel > 0) {
                dieselInfo.textContent = 'Available diesel: ' + availableDiesel + 'L';
                dieselInfo.className = 'diesel-info';
            }
        });

        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('#tripsTable tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });

        // Date filter functionality
        document.querySelectorAll('.date-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                // Update active button
                document.querySelectorAll('.date-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                const days = this.dataset.days;
                const rows = document.querySelectorAll('#tripsTable tbody tr');
                const today = new Date();
                
                rows.forEach(row => {
                    if (days === 'all') {
                        row.style.display = '';
                    } else {
                        const tripDate = new Date(row.getAttribute('data-date'));
                        const diffTime = today - tripDate;
                        const diffDays = diffTime / (1000 * 60 * 60 * 24);
                        
                        if (diffDays <= parseInt(days)) {
                            row.style.display = '';
                        } else {
                            row.style.display = 'none';
                        }
                    }
                });
            });
        });

        // Auto-hide success message after 5 seconds
        <?php if (!empty($success_msg)): ?>
            setTimeout(() => {
                const successMsg = document.querySelector('.success-message');
                if (successMsg) {
                    successMsg.style.display = 'none';
                }
            }, 5000);
        <?php endif; ?>

        // Form validation for future dates
        document.getElementById('tripForm').addEventListener('submit', function(e) {
            const tripDate = new Date(document.getElementById('trip_date').value);
            const today = new Date();
            
            if (tripDate > today) {
                e.preventDefault();
                alert('Trip date cannot be in the future. Please select a valid date.');
                return false;
            }
        });
    </script>
</body>
</html>