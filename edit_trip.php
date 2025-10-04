<?php
// Include config file
require_once "config.php";

// Initialize variables
$truck_id = $driver_id = $cargo_type_id = $cargo_weight = $diesel_used = $trip_date = $amount_paid = $notes = "";
$truck_id_err = $driver_id_err = $cargo_type_id_err = $cargo_weight_err = $diesel_used_err = $trip_date_err = $amount_paid_err = "";
$success_msg = "";
$original_diesel_used = 0;
$original_truck_id = 0;

// Get trip ID from URL parameter
if (isset($_GET["id"]) && !empty(trim($_GET["id"]))) {
    $id = trim($_GET["id"]);
    
    // Prepare a select statement with detailed trip information
    $sql = "SELECT t.*, 
            tr.number_plate as truck_plate, 
            tr.current_diesel as truck_diesel,
            d.name as driver_name,
            ct.name as cargo_type_name,
            (t.amount_paid / t.cargo_weight) as rate_per_ton,
            (t.diesel_used / t.cargo_weight) as efficiency
            FROM trips t 
            JOIN trucks tr ON t.truck_id = tr.id 
            JOIN drivers d ON t.driver_id = d.id 
            JOIN cargo_types ct ON t.cargo_type_id = ct.id 
            WHERE t.id = :id";
    
    if ($stmt = $pdo->prepare($sql)) {
        // Bind variables to the prepared statement as parameters
        $stmt->bindParam(":id", $param_id, PDO::PARAM_INT);
        
        // Set parameters
        $param_id = $id;
        
        // Attempt to execute the prepared statement
        if ($stmt->execute()) {
            if ($stmt->rowCount() == 1) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Retrieve individual field value
                $truck_id = $row["truck_id"];
                $driver_id = $row["driver_id"];
                $cargo_type_id = $row["cargo_type_id"];
                $cargo_weight = $row["cargo_weight"];
                $diesel_used = $row["diesel_used"];
                $trip_date = $row["trip_date"];
                $amount_paid = $row["amount_paid"];
                $notes = $row["notes"];
                $original_diesel_used = $row["diesel_used"];
                $original_truck_id = $row["truck_id"];
                
                // Additional display information
                $truck_plate = $row["truck_plate"];
                $driver_name = $row["driver_name"];
                $cargo_type_name = $row["cargo_type_name"];
                $truck_diesel = $row["truck_diesel"];
                $rate_per_ton = $row["rate_per_ton"];
                $efficiency = $row["efficiency"];
            } else {
                // URL doesn't contain valid id. Redirect to error page
                header("location: error.php");
                exit();
            }
        } else {
            echo "Oops! Something went wrong. Please try again later.";
        }
    }
    
    // Close statement
    unset($stmt);
} else {
    // URL doesn't contain id parameter. Redirect to error page
    header("location: error.php");
    exit();
}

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
    
    // Check input errors before updating
    if (empty($truck_id_err) && empty($driver_id_err) && empty($cargo_type_id_err) && 
        empty($cargo_weight_err) && empty($diesel_used_err) && empty($trip_date_err) && empty($amount_paid_err)) {
        
        // Calculate diesel difference
        $diesel_difference = $diesel_used - $original_diesel_used;
        
        // Check if truck has sufficient diesel (only if truck changed or diesel increased)
        if ($truck_id != $original_truck_id || $diesel_difference > 0) {
            $diesel_check_sql = "SELECT current_diesel FROM trucks WHERE id = :truck_id";
            $diesel_check_stmt = $pdo->prepare($diesel_check_sql);
            $diesel_check_stmt->bindParam(":truck_id", $truck_id, PDO::PARAM_INT);
            $diesel_check_stmt->execute();
            $current_diesel = $diesel_check_stmt->fetch()['current_diesel'];
            
            if ($current_diesel < $diesel_difference) {
                $diesel_used_err = "Insufficient diesel in selected truck. Available: " . $current_diesel . "L, Required: " . $diesel_difference . "L";
            }
        }
        
        if (empty($diesel_used_err)) {
            // Start transaction for data consistency
            $pdo->beginTransaction();
            
            try {
                // First, revert the original diesel usage
                if ($original_truck_id > 0) {
                    $revert_sql = "UPDATE trucks SET current_diesel = current_diesel + :diesel_used WHERE id = :truck_id";
                    $revert_stmt = $pdo->prepare($revert_sql);
                    $revert_stmt->bindParam(":diesel_used", $original_diesel_used, PDO::PARAM_STR);
                    $revert_stmt->bindParam(":truck_id", $original_truck_id, PDO::PARAM_INT);
                    $revert_stmt->execute();
                }
                
                // Prepare an update statement
                $sql = "UPDATE trips SET truck_id = :truck_id, driver_id = :driver_id, cargo_type_id = :cargo_type_id, 
                        cargo_weight = :cargo_weight, diesel_used = :diesel_used, trip_date = :trip_date, 
                        amount_paid = :amount_paid, notes = :notes WHERE id = :id";
                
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
                    $stmt->bindParam(":id", $param_id, PDO::PARAM_INT);
                    
                    // Set parameters
                    $param_truck_id = $truck_id;
                    $param_driver_id = $driver_id;
                    $param_cargo_type_id = $cargo_type_id;
                    $param_cargo_weight = $cargo_weight;
                    $param_diesel_used = $diesel_used;
                    $param_trip_date = $trip_date;
                    $param_amount_paid = $amount_paid;
                    $param_notes = $notes;
                    $param_id = $id;
                    
                    // Execute the update
                    if ($stmt->execute()) {
                        // Update new truck's current diesel
                        $update_sql = "UPDATE trucks SET current_diesel = current_diesel - :diesel_used WHERE id = :truck_id";
                        $update_stmt = $pdo->prepare($update_sql);
                        $update_stmt->bindParam(":diesel_used", $param_diesel_used, PDO::PARAM_STR);
                        $update_stmt->bindParam(":truck_id", $param_truck_id, PDO::PARAM_INT);
                        $update_stmt->execute();
                        
                        // Commit transaction
                        $pdo->commit();
                        $success_msg = "Trip updated successfully!";
                    } else {
                        $pdo->rollBack();
                        echo "Something went wrong. Please try again later.";
                    }
                }
            } catch (Exception $e) {
                $pdo->rollBack();
                echo "Error updating trip: " . $e->getMessage();
            }
        }
    }
}

// Get all trucks, drivers, and cargo types for dropdowns
$trucks = $pdo->query("SELECT id, number_plate, current_diesel FROM trucks WHERE status = 'active'")->fetchAll(PDO::FETCH_ASSOC);
$drivers = $pdo->query("SELECT id, name FROM drivers WHERE status = 'active'")->fetchAll(PDO::FETCH_ASSOC);
$cargo_types = $pdo->query("SELECT id, name FROM cargo_types")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Trip - ADRIOT SYSTEMS COMPANY</title>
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
            max-width: 1200px;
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
            max-width: 1000px;
            margin: 0 auto;
        }

        .page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #ecf0f1;
        }

        .page-title {
            font-family: 'Montserrat', sans-serif;
            font-size: 2rem;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .page-title i {
            color: #09f015ff;
            font-size: 2.5rem;
        }

        .btn-back {
            background: linear-gradient(135deg, #95a5a6, #7f8c8d);
            color: white;
            padding: 0.8rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-back:hover {
            background: linear-gradient(135deg, #7f8c8d, #95a5a6);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .form-container {
            background: white;
            padding: 2.5rem;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: 1px solid #e1e5e9;
            position: relative;
            overflow: hidden;
        }

        .form-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #09f015ff, #3dbd43ff, #09f015ff);
        }

        .form-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .form-header h2 {
            font-family: 'Montserrat', sans-serif;
            font-size: 1.8rem;
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }

        .form-header p {
            color: #7f8c8d;
            font-size: 1rem;
        }

        .trip-preview {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            border-left: 4px solid #09f015ff;
        }

        .trip-info-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
        }

        .trip-basic-info h3 {
            font-family: 'Montserrat', sans-serif;
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }

        .trip-basic-info p {
            color: #7f8c8d;
            font-size: 0.9rem;
        }

        .trip-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
        }

        .stat-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            padding: 1rem;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .stat-value {
            font-size: 1.3rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 0.3rem;
        }

        .stat-label {
            font-size: 0.8rem;
            color: #7f8c8d;
            text-transform: uppercase;
            font-weight: 600;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #2c3e50;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: flex;
            align-items: center;
            gap: 0.5rem;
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
            transform: translateY(-2px);
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .help-block {
            color: #e74c3c;
            font-size: 0.85rem;
            margin-top: 0.5rem;
            display: block;
            font-weight: 500;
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

        .efficiency-calc {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
            margin-top: 0.5rem;
            font-size: 0.9rem;
        }

        .efficiency-value {
            font-weight: 600;
            color: #2c3e50;
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #ecf0f1;
        }

        .btn-update {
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
        }

        .btn-update:hover {
            background: linear-gradient(135deg, #3dbd43ff, #09f015ff);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(9, 240, 21, 0.3);
        }

        .btn-cancel {
            padding: 12px 30px;
            background: #95a5a6;
            color: white;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            font-size: 1rem;
            font-weight: 600;
            transition: all 0.3s ease;
            font-family: 'Montserrat', sans-serif;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-cancel:hover {
            background: #7f8c8d;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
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
            
            .page-header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .btn-update, .btn-cancel {
                width: 100%;
                justify-content: center;
            }
            
            .trip-stats {
                grid-template-columns: 1fr;
            }
            
            .trip-info-header {
                flex-direction: column;
                text-align: center;
                gap: 1rem;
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
            <div class="page-header">
                <div class="page-title">
                    <i class="fas fa-route"></i>
                    <div>
                        <h2>Edit Trip</h2>
                        <p>Update trip information and details</p>
                    </div>
                </div>
                <a href="trips.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i> Back to Trips
                </a>
            </div>

            <div class="form-container">
                <div class="form-header">
                    <h2>Edit Trip Details</h2>
                    <p>Update the information for trip recorded on <?php echo date('M j, Y', strtotime($trip_date)); ?></p>
                </div>

                <?php if (!empty($success_msg)): ?>
                    <div class="success-message">
                        <i class="fas fa-check-circle"></i> <?php echo $success_msg; ?>
                    </div>
                <?php endif; ?>

                <div class="trip-preview">
                    <div class="trip-info-header">
                        <div class="trip-basic-info">
                            <h3>Trip Overview</h3>
                            <p>Truck: <?php echo htmlspecialchars($truck_plate); ?> | Driver: <?php echo htmlspecialchars($driver_name); ?></p>
                            <p>Cargo: <?php echo htmlspecialchars($cargo_type_name); ?> | Date: <?php echo date('M j, Y', strtotime($trip_date)); ?></p>
                        </div>
                    </div>
                    
                    <div class="trip-stats">
                        <div class="stat-item">
                            <div class="stat-value"><?php echo number_format($cargo_weight, 1); ?> tons</div>
                            <div class="stat-label">Cargo Weight</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-value"><?php echo number_format($diesel_used, 1); ?>L</div>
                            <div class="stat-label">Diesel Used</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-value">KSH <?php echo number_format($amount_paid); ?></div>
                            <div class="stat-label">Amount Paid</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-value"><?php echo number_format($efficiency, 2); ?> L/ton</div>
                            <div class="stat-label">Efficiency</div>
                        </div>
                    </div>
                </div>

                <form action="<?php echo htmlspecialchars(basename($_SERVER['REQUEST_URI'])); ?>" method="post" id="editTripForm">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="truck_id"><i class="fas fa-truck"></i> Truck</label>
                            <select id="truck_id" name="truck_id" required>
                                <option value="">Select Truck</option>
                                <?php foreach ($trucks as $truck): ?>
                                    <option value="<?php echo $truck['id']; ?>" 
                                            data-diesel="<?php echo $truck['current_diesel']; ?>"
                                            <?php echo ($truck['id'] == $truck_id) ? 'selected' : ''; ?>>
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
                                    <option value="<?php echo $driver['id']; ?>" 
                                            <?php echo ($driver['id'] == $driver_id) ? 'selected' : ''; ?>>
                                        <?php echo $driver['name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="help-block"><?php echo $driver_id_err; ?></span>
                        </div>
                        
                        <div class="form-group">
                            <label for="cargo_type_id"><i class="fas fa-box"></i> Cargo Type</label>
                            <select id="cargo_type_id" name="cargo_type_id" required>
                                <option value="">Select Cargo Type</option>
                                <?php foreach ($cargo_types as $cargo): ?>
                                    <option value="<?php echo $cargo['id']; ?>" 
                                            <?php echo ($cargo['id'] == $cargo_type_id) ? 'selected' : ''; ?>>
                                        <?php echo $cargo['name']; ?>
                                    </option>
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
                            <div class="diesel-info" id="dieselInfo">
                                Original: <?php echo $original_diesel_used; ?>L | Difference: <span id="dieselDifference">0</span>L
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="trip_date"><i class="fas fa-calendar-alt"></i> Trip Date</label>
                            <input type="date" id="trip_date" name="trip_date" 
                                   value="<?php echo htmlspecialchars($trip_date); ?>" required>
                            <span class="help-block"><?php echo $trip_date_err; ?></span>
                        </div>
                        
                        <div class="form-group">
                            <label for="amount_paid"><i class="fas fa-money-bill-wave"></i> Amount Paid (KSH)</label>
                            <input type="number" step="0.01" id="amount_paid" name="amount_paid" 
                                   value="<?php echo htmlspecialchars($amount_paid); ?>" placeholder="e.g., 50000.00" required>
                            <span class="help-block"><?php echo $amount_paid_err; ?></span>
                        </div>
                        
                        <div class="form-group full-width">
                            <label for="notes"><i class="fas fa-sticky-note"></i> Notes</label>
                            <textarea id="notes" name="notes" placeholder="Additional notes about the trip"><?php echo htmlspecialchars($notes); ?></textarea>
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="trips.php" class="btn-cancel">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <button type="submit" class="btn-update">
                            <i class="fas fa-save"></i> Update Trip
                        </button>
                    </div>
                </form>
            </div>
        </main>

        <footer>
            <p>&copy; <?php echo date('Y'); ?> ADRIOT SYSTEMS COMPANY | Trip Management System</p>
        </footer>
    </div>

    <script>
        // Diesel calculations and validation
        function updateDieselInfo() {
            const originalDiesel = <?php echo $original_diesel_used; ?>;
            const currentDiesel = parseFloat(document.getElementById('diesel_used').value) || 0;
            const difference = currentDiesel - originalDiesel;
            
            document.getElementById('dieselDifference').textContent = difference.toFixed(1);
            
            // Update color based on difference
            const dieselInfo = document.getElementById('dieselInfo');
            if (difference > 0) {
                dieselInfo.innerHTML = `Original: ${originalDiesel}L | Difference: <span style="color: #e74c3c;">+${difference.toFixed(1)}L</span>`;
            } else if (difference < 0) {
                dieselInfo.innerHTML = `Original: ${originalDiesel}L | Difference: <span style="color: #27ae60;">${difference.toFixed(1)}L</span>`;
            } else {
                dieselInfo.innerHTML = `Original: ${originalDiesel}L | Difference: ${difference.toFixed(1)}L`;
            }
        }

        // Truck diesel availability check
        document.getElementById('truck_id').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const availableDiesel = selectedOption.getAttribute('data-diesel');
            updateDieselAvailability(availableDiesel);
        });

        function updateDieselAvailability(availableDiesel) {
            const dieselUsed = parseFloat(document.getElementById('diesel_used').value) || 0;
            const originalDiesel = <?php echo $original_diesel_used; ?>;
            const difference = dieselUsed - originalDiesel;
            
            let dieselInfo = document.getElementById('dieselInfo');
            
            if (availableDiesel) {
                if (difference > availableDiesel) {
                    dieselInfo.innerHTML = `Available: ${availableDiesel}L | <span class="diesel-warning">Insufficient diesel!</span>`;
                } else {
                    dieselInfo.innerHTML = `Available: ${availableDiesel}L | Difference: ${difference.toFixed(1)}L`;
                }
            }
        }

        // Real-time efficiency calculation
        function calculateEfficiency() {
            const cargoWeight = parseFloat(document.getElementById('cargo_weight').value) || 0;
            const dieselUsed = parseFloat(document.getElementById('diesel_used').value) || 0;
            const amountPaid = parseFloat(document.getElementById('amount_paid').value) || 0;
            
            if (cargoWeight > 0) {
                const efficiency = dieselUsed / cargoWeight;
                const ratePerTon = amountPaid / cargoWeight;
                
                // You can display this information in a separate div if needed
                console.log(`Efficiency: ${efficiency.toFixed(2)} L/ton, Rate: KSH ${ratePerTon.toFixed(2)}/ton`);
            }
        }

        // Event listeners
        document.getElementById('diesel_used').addEventListener('input', function() {
            updateDieselInfo();
            calculateEfficiency();
            
            // Update diesel availability when diesel used changes
            const truckSelect = document.getElementById('truck_id');
            const selectedOption = truckSelect.options[truckSelect.selectedIndex];
            const availableDiesel = selectedOption.getAttribute('data-diesel');
            if (availableDiesel) {
                updateDieselAvailability(availableDiesel);
            }
        });

        document.getElementById('cargo_weight').addEventListener('input', calculateEfficiency);
        document.getElementById('amount_paid').addEventListener('input', calculateEfficiency);

        // Form validation for future dates
        document.getElementById('editTripForm').addEventListener('submit', function(e) {
            const tripDate = new Date(document.getElementById('trip_date').value);
            const today = new Date();
            
            if (tripDate > today) {
                e.preventDefault();
                alert('Trip date cannot be in the future. Please select a valid date.');
                return false;
            }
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

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            updateDieselInfo();
            calculateEfficiency();
            
            // Set initial diesel availability
            const truckSelect = document.getElementById('truck_id');
            const selectedOption = truckSelect.options[truckSelect.selectedIndex];
            const availableDiesel = selectedOption.getAttribute('data-diesel');
            if (availableDiesel) {
                updateDieselAvailability(availableDiesel);
            }
        });
    </script>
</body>
</html>