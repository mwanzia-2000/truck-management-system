<?php
// Include config file
require_once "config.php";

// Initialize variables
$number_plate = $diesel_capacity = $current_diesel = $status = "";
$number_plate_err = $diesel_capacity_err = "";
$success_msg = "";

// Process form data when submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate number plate
    if (empty(trim($_POST["number_plate"]))) {
        $number_plate_err = "Please enter a number plate.";
    } else {
        $number_plate = trim($_POST["number_plate"]);
        // Check if number plate already exists
        $check_sql = "SELECT id FROM trucks WHERE number_plate = :number_plate";
        if ($check_stmt = $pdo->prepare($check_sql)) {
            $check_stmt->bindParam(":number_plate", $number_plate, PDO::PARAM_STR);
            if ($check_stmt->execute()) {
                if ($check_stmt->rowCount() > 0) {
                    $number_plate_err = "This number plate is already registered.";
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
    
    // Check input errors before inserting
    if (empty($number_plate_err) && empty($diesel_capacity_err) && empty($current_diesel_err)) {
        // Prepare an insert statement
        $sql = "INSERT INTO trucks (number_plate, diesel_capacity, current_diesel, status) VALUES (:number_plate, :diesel_capacity, :current_diesel, :status)";
        
        if ($stmt = $pdo->prepare($sql)) {
            // Bind variables to the prepared statement as parameters
            $stmt->bindParam(":number_plate", $param_number_plate, PDO::PARAM_STR);
            $stmt->bindParam(":diesel_capacity", $param_diesel_capacity, PDO::PARAM_STR);
            $stmt->bindParam(":current_diesel", $param_current_diesel, PDO::PARAM_STR);
            $stmt->bindParam(":status", $param_status, PDO::PARAM_STR);
            
            // Set parameters
            $param_number_plate = $number_plate;
            $param_diesel_capacity = $diesel_capacity;
            $param_current_diesel = $current_diesel;
            $param_status = $status;
            
            // Attempt to execute the prepared statement
            if ($stmt->execute()) {
                $success_msg = "Truck added successfully!";
                // Clear form fields
                $number_plate = $diesel_capacity = $current_diesel = $status = "";
            } else {
                echo "Something went wrong. Please try again later.";
            }
        }
    }
}

// Get all trucks with additional statistics
$sql = "SELECT t.*, 
        COUNT(tr.id) as total_trips,
        COALESCE(SUM(tr.diesel_used), 0) as total_diesel_used,
        (t.diesel_capacity - t.current_diesel) as diesel_consumed
        FROM trucks t 
        LEFT JOIN trips tr ON t.id = tr.truck_id 
        GROUP BY t.id 
        ORDER BY t.created_at DESC";
$trucks = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

// Get statistics for dashboard
$active_trucks = $pdo->query("SELECT COUNT(*) as count FROM trucks WHERE status = 'active'")->fetch()['count'];
$maintenance_trucks = $pdo->query("SELECT COUNT(*) as count FROM trucks WHERE status = 'maintenance'")->fetch()['count'];
$inactive_trucks = $pdo->query("SELECT COUNT(*) as count FROM trucks WHERE status = 'inactive'")->fetch()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Truck Management - ADRIOT SYSTEMS COMPANY</title>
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

        .stat-card.active { border-left-color: #09f015ff; }
        .stat-card.maintenance { border-left-color: #f39c12; }
        .stat-card.inactive { border-left-color: #e74c3c; }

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
            justify-content: between;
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

        .status-filter {
            display: flex;
            gap: 0.5rem;
        }

        .status-btn {
            padding: 8px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            background: white;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .status-btn.active, .status-btn:hover {
            background: #09f015ff;
            color: white;
            border-color: #09f015ff;
        }

         table {
                display: block;
                overflow-x: auto;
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

        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-active { background: #d4edda; color: #155724; }
        .status-maintenance { background: #fff3cd; color: #856404; }
        .status-inactive { background: #f8d7da; color: #721c24; }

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

        .diesel-gauge {
            height: 8px;
            background: #ecf0f1;
            border-radius: 4px;
            margin-top: 5px;
            overflow: hidden;
        }

        .diesel-level {
            height: 100%;
            border-radius: 4px;
            transition: width 0.3s ease;
        }

        .diesel-high { background: #09f015ff; }
        .diesel-medium { background: #f39c12; }
        .diesel-low { background: #e74c3c; }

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
            
            .status-filter {
                width: 100%;
                justify-content: center;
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
                <a href="trucks.php" class="active"><i class="fas fa-truck"></i> Trucks</a>
                <a href="drivers.php"><i class="fas fa-id-card"></i> Drivers</a>
                <a href="trips.php"><i class="fas fa-route"></i> Trips</a>
                <a href="cargo.php"><i class="fas fa-box"></i> Cargo Types</a>
                <a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a>
                <a href="logout.php" style="background: rgba(231, 76, 60, 0.8);"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </nav>
        </header>

        <main>
            <h2><i class="fas fa-truck"></i> Truck Management</h2>
            
            <!-- Statistics Overview -->
            <div class="stats-overview">
                <div class="stat-card active">
                    <h3><i class="fas fa-check-circle"></i> Active Trucks</h3>
                    <p><?php echo $active_trucks; ?></p>
                </div>
                <div class="stat-card maintenance">
                    <h3><i class="fas fa-tools"></i> In Maintenance</h3>
                    <p><?php echo $maintenance_trucks; ?></p>
                </div>
                <div class="stat-card inactive">
                    <h3><i class="fas fa-times-circle"></i> Inactive Trucks</h3>
                    <p><?php echo $inactive_trucks; ?></p>
                </div>
            </div>

            <div class="content-grid">
                <!-- Add Truck Form -->
                <div class="form-container">
                    <h3><i class="fas fa-plus-circle"></i> Add New Truck</h3>
                    
                    <?php if (!empty($success_msg)): ?>
                        <div class="success-message">
                            <i class="fas fa-check-circle"></i> <?php echo $success_msg; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                        <div class="form-group">
                            <label for="number_plate"><i class="fas fa-car"></i> Number Plate</label>
                            <input type="text" id="number_plate" name="number_plate" value="<?php echo htmlspecialchars($number_plate); ?>" 
                                   placeholder="e.g., KAA 123A" required>
                            <span class="help-block"><?php echo $number_plate_err; ?></span>
                        </div>
                        
                        <div class="form-group">
                            <label for="diesel_capacity"><i class="fas fa-gas-pump"></i> Diesel Capacity (Liters)</label>
                            <input type="number" step="0.01" id="diesel_capacity" name="diesel_capacity" 
                                   value="<?php echo htmlspecialchars($diesel_capacity); ?>" placeholder="e.g., 200.00" required>
                            <span class="help-block"><?php echo $diesel_capacity_err; ?></span>
                        </div>
                        
                        <div class="form-group">
                            <label for="current_diesel"><i class="fas fa-tachometer-alt"></i> Current Diesel (Liters)</label>
                            <input type="number" step="0.01" id="current_diesel" name="current_diesel" 
                                   value="<?php echo htmlspecialchars($current_diesel); ?>" placeholder="e.g., 150.00">
                            
                        </div>
                        
                        <div class="form-group">
                            <label for="status"><i class="fas fa-status"></i> Status</label>
                            <select id="status" name="status">
                                <option value="active">Active</option>
                                <option value="maintenance">Maintenance</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> Add Truck
                        </button>
                    </form>
                </div>

                <!-- Trucks Table -->
                <div class="table-container">
                    <div class="table-header">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="searchInput" placeholder="Search trucks...">
                        </div>
                        <div class="status-filter">
                            <button class="status-btn active" data-status="all">All</button>
                            <button class="status-btn" data-status="active">Active</button>
                            <button class="status-btn" data-status="maintenance">Maintenance</button>
                            <button class="status-btn" data-status="inactive">Inactive</button>
                        </div>
                    </div>
                    
                    <h3><i class="fas fa-list"></i> Truck Fleet</h3>
                    
                    <table id="trucksTable">
                        <thead>
                            <tr>
                                <th>Number Plate</th>
                                <th>Diesel Level</th>
                                <th>Capacity</th>
                                <th>Trips</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <div style="overflow-x:auto; width:100%;">
                            <?php if (!empty($trucks)): ?>
                                <?php foreach ($trucks as $truck): 
                                    $diesel_percentage = ($truck['current_diesel'] / $truck['diesel_capacity']) * 100;
                                    $diesel_class = $diesel_percentage > 50 ? 'diesel-high' : ($diesel_percentage > 20 ? 'diesel-medium' : 'diesel-low');
                                ?>
                                    <tr data-status="<?php echo $truck['status']; ?>">
                                        <td>
                                            <strong><?php echo htmlspecialchars($truck['number_plate']); ?></strong>
                                        </td>
                                        <td>
                                            <div><?php echo number_format($truck['current_diesel'], 1); ?>L</div>
                                            <div class="diesel-gauge">
                                                <div class="diesel-level <?php echo $diesel_class; ?>" 
                                                     style="width: <?php echo $diesel_percentage; ?>%"></div>
                                            </div>
                                        </td>
                                        <td><?php echo number_format($truck['diesel_capacity'], 1); ?>L</td>
                                        <td>
                                            <span class="badge"><?php echo $truck['total_trips']; ?> trips</span>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo $truck['status']; ?>">
                                                <?php echo ucfirst($truck['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="edit_truck.php?id=<?php echo $truck['id']; ?>" class="btn-edit">
                                                    <i class="fas fa-edit"></i> Edit
                                                </a>
                                                <a href="delete_truck.php?id=<?php echo $truck['id']; ?>" 
                                                   class="btn-delete" 
                                                   onclick="return confirm('Are you sure you want to delete this truck?')">
                                                    <i class="fas fa-trash"></i> Delete
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 2rem; color: #7f8c8d;">
                                        <i class="fas fa-truck" style="font-size: 3rem; margin-bottom: 1rem; display: block; opacity: 0.5;"></i>
                                        No trucks found in the fleet. Add your first truck to get started!
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                  
                </div>
            </div>
        </main>

        <footer>
            <p>&copy; <?php echo date('Y'); ?> ADRIOT SYSTEMS COMPANY | Truck Management System</p>
        </footer>
    </div>

    <script>
        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('#trucksTable tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });

        // Status filter functionality
        document.querySelectorAll('.status-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                // Update active button
                document.querySelectorAll('.status-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                const status = this.dataset.status;
                const rows = document.querySelectorAll('#trucksTable tbody tr');
                
                rows.forEach(row => {
                    if (status === 'all' || row.dataset.status === status) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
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
    </script>
</body>
</html>