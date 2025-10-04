<?php
// Include config file
require_once "config.php";

// Initialize variables
$number_plate = $diesel_capacity = $current_diesel = $status = "";
$number_plate_err = $diesel_capacity_err = $current_diesel_err = "";
$success_msg = "";

// Get truck ID from URL parameter
if (isset($_GET["id"]) && !empty(trim($_GET["id"]))) {
    $id = trim($_GET["id"]);
    
    // Prepare a select statement
    $sql = "SELECT * FROM trucks WHERE id = :id";
    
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
                $number_plate = $row["number_plate"];
                $diesel_capacity = $row["diesel_capacity"];
                $current_diesel = $row["current_diesel"];
                $status = $row["status"];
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
    // Validate number plate
    if (empty(trim($_POST["number_plate"]))) {
        $number_plate_err = "Please enter a number plate.";
    } else {
        $number_plate = trim($_POST["number_plate"]);
        // Check if number plate already exists (excluding current truck)
        $check_sql = "SELECT id FROM trucks WHERE number_plate = :number_plate AND id != :id";
        if ($check_stmt = $pdo->prepare($check_sql)) {
            $check_stmt->bindParam(":number_plate", $number_plate, PDO::PARAM_STR);
            $check_stmt->bindParam(":id", $id, PDO::PARAM_INT);
            if ($check_stmt->execute()) {
                if ($check_stmt->rowCount() > 0) {
                    $number_plate_err = "This number plate is already registered to another truck.";
                }
            }
        }
        unset($check_stmt);
    }
    
    // Validate diesel capacity
    if (empty(trim($_POST["diesel_capacity"]))) {
        $diesel_capacity_err = "Please enter the diesel capacity.";
    } else if (trim($_POST["diesel_capacity"]) <= 0) {
        $diesel_capacity_err = "Diesel capacity must be greater than 0.";
    } else {
        $diesel_capacity = trim($_POST["diesel_capacity"]);
    }
    
    // Get other values
    $current_diesel = trim($_POST["current_diesel"]);
    $status = trim($_POST["status"]);
    
    // Validate current diesel doesn't exceed capacity
    if ($current_diesel > $diesel_capacity) {
        $current_diesel_err = "Current diesel cannot exceed capacity.";
    }
    
    // Check input errors before updating
    if (empty($number_plate_err) && empty($diesel_capacity_err) && empty($current_diesel_err)) {
        // Prepare an update statement
        $sql = "UPDATE trucks SET number_plate = :number_plate, diesel_capacity = :diesel_capacity, current_diesel = :current_diesel, status = :status WHERE id = :id";
        
        if ($stmt = $pdo->prepare($sql)) {
            // Bind variables to the prepared statement as parameters
            $stmt->bindParam(":number_plate", $param_number_plate, PDO::PARAM_STR);
            $stmt->bindParam(":diesel_capacity", $param_diesel_capacity, PDO::PARAM_STR);
            $stmt->bindParam(":current_diesel", $param_current_diesel, PDO::PARAM_STR);
            $stmt->bindParam(":status", $param_status, PDO::PARAM_STR);
            $stmt->bindParam(":id", $param_id, PDO::PARAM_INT);
            
            // Set parameters
            $param_number_plate = $number_plate;
            $param_diesel_capacity = $diesel_capacity;
            $param_current_diesel = $current_diesel;
            $param_status = $status;
            $param_id = $id;
            
            // Attempt to execute the prepared statement
            if ($stmt->execute()) {
                $success_msg = "Truck updated successfully!";
            } else {
                echo "Something went wrong. Please try again later.";
            }
        }
        
        // Close statement
        unset($stmt);
    }
    
    // Close connection
    unset($pdo);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Truck - ADRIOT SYSTEMS COMPANY</title>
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
            max-width: 800px;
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

        .truck-preview {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            border-left: 4px solid #09f015ff;
        }

        .truck-preview h3 {
            font-family: 'Montserrat', sans-serif;
            color: #2c3e50;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .preview-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .preview-item {
            display: flex;
            flex-direction: column;
        }

        .preview-label {
            font-size: 0.8rem;
            color: #7f8c8d;
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 0.3rem;
        }

        .preview-value {
            font-size: 1.1rem;
            font-weight: 600;
            color: #2c3e50;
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
            transform: translateY(-2px);
        }

        .diesel-indicator {
            margin-top: 0.5rem;
            font-size: 0.8rem;
            color: #7f8c8d;
        }

        .diesel-warning {
            color: #e74c3c;
            font-weight: 600;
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
        }

        /* Diesel level indicator */
        .diesel-level {
            height: 8px;
            background: #ecf0f1;
            border-radius: 4px;
            margin-top: 5px;
            overflow: hidden;
        }

        .diesel-fill {
            height: 100%;
            border-radius: 4px;
            transition: width 0.3s ease;
            background: #09f015ff;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>ADRIOT SYSTEMS COMPANY</h1>
            <nav>
                <a href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="trucks.php" class="active"><i class="fas fa-truck"></i> Trucks</a>
                <a href="drivers.php"><i class="fas fa-id-card"></i> Drivers</a>
                <a href="trips.php"><i class="fas fa-route"></i> Trips</a>
                <a href="cargo.php"><i class="fas fa-box"></i> Cargo Types</a>
                <a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a>
                <a href="logout.php" style="background: rgba(231, 76, 60, 0.8);"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </nav>
        </header>

        <main>
            <div class="page-header">
                <div class="page-title">
                    <i class="fas fa-truck"></i>
                    <div>
                        <h2>Edit Truck</h2>
                        <p>Update truck information and status</p>
                    </div>
                </div>
                <a href="trucks.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i> Back to Trucks
                </a>
            </div>

            <div class="form-container">
                <div class="form-header">
                    <h2>Edit Truck Details</h2>
                    <p>Update the information for truck <?php echo htmlspecialchars($number_plate); ?></p>
                </div>

                <?php if (!empty($success_msg)): ?>
                    <div class="success-message">
                        <i class="fas fa-check-circle"></i> <?php echo $success_msg; ?>
                    </div>
                <?php endif; ?>

                <div class="truck-preview">
                    <h3><i class="fas fa-info-circle"></i> Current Truck Information</h3>
                    <div class="preview-info">
                        <div class="preview-item">
                            <span class="preview-label">Number Plate</span>
                            <span class="preview-value"><?php echo htmlspecialchars($number_plate); ?></span>
                        </div>
                        <div class="preview-item">
                            <span class="preview-label">Diesel Capacity</span>
                            <span class="preview-value"><?php echo number_format($diesel_capacity, 1); ?> L</span>
                        </div>
                        <div class="preview-item">
                            <span class="preview-label">Current Diesel</span>
                            <span class="preview-value"><?php echo number_format($current_diesel, 1); ?> L</span>
                        </div>
                        <div class="preview-item">
                            <span class="preview-label">Status</span>
                            <span class="preview-value" style="text-transform: capitalize;"><?php echo $status; ?></span>
                        </div>
                    </div>
                </div>

                <form action="<?php echo htmlspecialchars(basename($_SERVER['REQUEST_URI'])); ?>" method="post" id="editTruckForm">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="number_plate"><i class="fas fa-car"></i> Number Plate</label>
                            <input type="text" id="number_plate" name="number_plate" 
                                   value="<?php echo htmlspecialchars($number_plate); ?>" 
                                   placeholder="e.g., KAA 123A" required>
                            <span class="help-block"><?php echo $number_plate_err; ?></span>
                        </div>
                        
                        <div class="form-group">
                            <label for="diesel_capacity"><i class="fas fa-gas-pump"></i> Diesel Capacity (Liters)</label>
                            <input type="number" step="0.01" id="diesel_capacity" name="diesel_capacity" 
                                   value="<?php echo htmlspecialchars($diesel_capacity); ?>" 
                                   placeholder="e.g., 200.00" required>
                            <span class="help-block"><?php echo $diesel_capacity_err; ?></span>
                        </div>
                        
                        <div class="form-group">
                            <label for="current_diesel"><i class="fas fa-tachometer-alt"></i> Current Diesel (Liters)</label>
                            <input type="number" step="0.01" id="current_diesel" name="current_diesel" 
                                   value="<?php echo htmlspecialchars($current_diesel); ?>" 
                                   placeholder="e.g., 150.00">
                            <span class="help-block"><?php echo $current_diesel_err; ?></span>
                            <div class="diesel-indicator" id="dieselIndicator">
                                <?php 
                                $diesel_percentage = $diesel_capacity > 0 ? ($current_diesel / $diesel_capacity) * 100 : 0;
                                echo "Current level: " . number_format($diesel_percentage, 1) . "%";
                                ?>
                            </div>
                            <div class="diesel-level">
                                <div class="diesel-fill" id="dieselFill" style="width: <?php echo $diesel_percentage; ?>%"></div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="status"><i class="fas fa-status"></i> Status</label>
                            <select id="status" name="status">
                                <option value="active" <?php echo ($status == 'active') ? 'selected' : ''; ?>>Active</option>
                                <option value="maintenance" <?php echo ($status == 'maintenance') ? 'selected' : ''; ?>>Maintenance</option>
                                <option value="inactive" <?php echo ($status == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="trucks.php" class="btn-cancel">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <button type="submit" class="btn-update">
                            <i class="fas fa-save"></i> Update Truck
                        </button>
                    </div>
                </form>
            </div>
        </main>

        <footer>
            <p>&copy; <?php echo date('Y'); ?> ADRIOT SYSTEMS COMPANY | Truck Management System</p>
        </footer>
    </div>

    <script>
        // Diesel level indicator update
        function updateDieselIndicator() {
            const capacity = parseFloat(document.getElementById('diesel_capacity').value) || 0;
            const current = parseFloat(document.getElementById('current_diesel').value) || 0;
            const percentage = capacity > 0 ? (current / capacity) * 100 : 0;
            
            document.getElementById('dieselFill').style.width = percentage + '%';
            document.getElementById('dieselIndicator').textContent = 'Current level: ' + percentage.toFixed(1) + '%';
            
            // Add warning if current diesel exceeds capacity
            const indicator = document.getElementById('dieselIndicator');
            if (current > capacity) {
                indicator.innerHTML = 'Current level: ' + percentage.toFixed(1) + '% <span class="diesel-warning">(Exceeds capacity!)</span>';
                indicator.classList.add('diesel-warning');
            } else {
                indicator.classList.remove('diesel-warning');
            }
        }

        // Event listeners for diesel inputs
        document.getElementById('diesel_capacity').addEventListener('input', updateDieselIndicator);
        document.getElementById('current_diesel').addEventListener('input', updateDieselIndicator);

        // Form validation
        document.getElementById('editTruckForm').addEventListener('submit', function(e) {
            const capacity = parseFloat(document.getElementById('diesel_capacity').value);
            const current = parseFloat(document.getElementById('current_diesel').value);
            
            if (current > capacity) {
                e.preventDefault();
                alert('Current diesel cannot exceed capacity. Please adjust the values.');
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

        // Initialize diesel indicator on page load
        document.addEventListener('DOMContentLoaded', updateDieselIndicator);
    </script>
</body>
</html>