<?php
// Include config file
require_once "config.php";

// Initialize variables
$name = $license_number = $phone = $address = $hire_date = $salary = $status = "";
$name_err = $license_number_err = "";
$success_msg = "";

// Process form data when submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate name
    if (empty(trim($_POST["name"]))) {
        $name_err = "Please enter a name.";
    } else {
        $name = trim($_POST["name"]);
    }
    
    // Validate license number
    if (empty(trim($_POST["license_number"]))) {
        $license_number_err = "Please enter a license number.";
    } else {
        $license_number = trim($_POST["license_number"]);
        // Check if license number already exists
        $check_sql = "SELECT id FROM drivers WHERE license_number = :license_number";
        if ($check_stmt = $pdo->prepare($check_sql)) {
            $check_stmt->bindParam(":license_number", $license_number, PDO::PARAM_STR);
            if ($check_stmt->execute()) {
                if ($check_stmt->rowCount() > 0) {
                    $license_number_err = "This license number is already registered.";
                }
            }
        }
        unset($check_stmt);
    }
    
    // Get other values
    $phone = trim($_POST["phone"]);
    $address = trim($_POST["address"]);
    $hire_date = trim($_POST["hire_date"]);
    $salary = trim($_POST["salary"]);
    $status = trim($_POST["status"]);
    
    // Validate salary
    if ($salary < 0) {
        $salary_err = "Salary must be a positive value.";
    }
    
    // Check input errors before inserting
    if (empty($name_err) && empty($license_number_err) && empty($salary_err)) {
        // Prepare an insert statement
        $sql = "INSERT INTO drivers (name, license_number, phone, address, hire_date, salary, status) 
                VALUES (:name, :license_number, :phone, :address, :hire_date, :salary, :status)";
        
        if ($stmt = $pdo->prepare($sql)) {
            // Bind variables to the prepared statement as parameters
            $stmt->bindParam(":name", $param_name, PDO::PARAM_STR);
            $stmt->bindParam(":license_number", $param_license_number, PDO::PARAM_STR);
            $stmt->bindParam(":phone", $param_phone, PDO::PARAM_STR);
            $stmt->bindParam(":address", $param_address, PDO::PARAM_STR);
            $stmt->bindParam(":hire_date", $param_hire_date, PDO::PARAM_STR);
            $stmt->bindParam(":salary", $param_salary, PDO::PARAM_STR);
            $stmt->bindParam(":status", $param_status, PDO::PARAM_STR);
            
            // Set parameters
            $param_name = $name;
            $param_license_number = $license_number;
            $param_phone = $phone;
            $param_address = $address;
            $param_hire_date = $hire_date;
            $param_salary = $salary;
            $param_status = $status;
            
            // Attempt to execute the prepared statement
            if ($stmt->execute()) {
                $success_msg = "Driver added successfully!";
                // Clear form fields
                $name = $license_number = $phone = $address = $hire_date = $salary = $status = "";
            } else {
                echo "Something went wrong. Please try again later.";
            }
        }
    }
}

// Get all drivers with additional statistics
$sql = "SELECT d.*, 
        COUNT(t.id) as total_trips,
        COALESCE(SUM(t.amount_paid), 0) as total_earnings,
        DATEDIFF(CURDATE(), d.hire_date) as days_employed
        FROM drivers d 
        LEFT JOIN trips t ON d.id = t.driver_id 
        GROUP BY d.id 
        ORDER BY d.created_at DESC";
$drivers = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

// Get statistics for dashboard
$active_drivers = $pdo->query("SELECT COUNT(*) as count FROM drivers WHERE status = 'active'")->fetch()['count'];
$on_leave_drivers = $pdo->query("SELECT COUNT(*) as count FROM drivers WHERE status = 'on_leave'")->fetch()['count'];
$inactive_drivers = $pdo->query("SELECT COUNT(*) as count FROM drivers WHERE status = 'inactive'")->fetch()['count'];
$total_salary = $pdo->query("SELECT COALESCE(SUM(salary), 0) as total FROM drivers WHERE status = 'active'")->fetch()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Management - ADRIOT SYSTEMS COMPANY</title>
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
        .stat-card.leave { border-left-color: #f39c12; }
        .stat-card.inactive { border-left-color: #e74c3c; }
        .stat-card.salary { border-left-color: #9b59b6; }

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
            min-height: 100px;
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
        .status-on_leave { background: #fff3cd; color: #856404; }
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

        .driver-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1rem;
            margin-right: 10px;
        }

        .driver-info {
            display: flex;
            align-items: center;
        }

        .driver-details {
            line-height: 1.4;
        }

        .driver-name {
            font-weight: 600;
            color: #2c3e50;
        }

        .driver-phone {
            font-size: 0.8rem;
            color: #7f8c8d;
        }

        .earnings-badge {
            background: #e8f5e8;
            color: #155724;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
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
            
            .status-filter {
                width: 100%;
                justify-content: center;
            }
            
            .driver-info {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .driver-avatar {
                margin-bottom: 5px;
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
                <a href="drivers.php" class="active"><i class="fas fa-id-card"></i> Drivers</a>
                <a href="trips.php"><i class="fas fa-route"></i> Trips</a>
                <a href="cargo.php"><i class="fas fa-box"></i> Cargo Types</a>
                <a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a>
                <a href="logout.php" style="background: rgba(231, 76, 60, 0.8);"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </nav>
        </header>

        <main>
            <h2><i class="fas fa-users"></i> Driver Management</h2>
            
            <!-- Statistics Overview -->
            <div class="stats-overview">
                <div class="stat-card active">
                    <h3><i class="fas fa-check-circle"></i> Active Drivers</h3>
                    <p><?php echo $active_drivers; ?></p>
                </div>
                <div class="stat-card leave">
                    <h3><i class="fas fa-umbrella-beach"></i> On Leave</h3>
                    <p><?php echo $on_leave_drivers; ?></p>
                </div>
                <div class="stat-card inactive">
                    <h3><i class="fas fa-times-circle"></i> Inactive Drivers</h3>
                    <p><?php echo $inactive_drivers; ?></p>
                </div>
                <div class="stat-card salary">
                    <h3><i class="fas fa-money-bill-wave"></i> Monthly Salary</h3>
                    <p>KSH <?php echo number_format($total_salary); ?></p>
                </div>
            </div>

            <div class="content-grid">
                <!-- Add Driver Form -->
                <div class="form-container">
                    <h3><i class="fas fa-user-plus"></i> Add New Driver</h3>
                    
                    <?php if (!empty($success_msg)): ?>
                        <div class="success-message">
                            <i class="fas fa-check-circle"></i> <?php echo $success_msg; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                        <div class="form-group">
                            <label for="name"><i class="fas fa-user"></i> Full Name</label>
                            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($name); ?>" 
                                   placeholder="Enter driver's full name" required>
                            <span class="help-block"><?php echo $name_err; ?></span>
                        </div>
                        
                        <div class="form-group">
                            <label for="license_number"><i class="fas fa-id-card"></i> License Number</label>
                            <input type="text" id="license_number" name="license_number" 
                                   value="<?php echo htmlspecialchars($license_number); ?>" placeholder="e.g., DL123456789" required>
                            <span class="help-block"><?php echo $license_number_err; ?></span>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone"><i class="fas fa-phone"></i> Phone Number</label>
                            <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($phone); ?>" 
                                   placeholder="e.g., +254712345678">
                        </div>
                        
                        <div class="form-group">
                            <label for="address"><i class="fas fa-map-marker-alt"></i> Address</label>
                            <textarea id="address" name="address" placeholder="Enter driver's address"><?php echo htmlspecialchars($address); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="hire_date"><i class="fas fa-calendar-alt"></i> Hire Date</label>
                            <input type="date" id="hire_date" name="hire_date" value="<?php echo htmlspecialchars($hire_date); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="salary"><i class="fas fa-money-bill"></i> Monthly Salary (KSH)</label>
                            <input type="number" step="0.01" id="salary" name="salary" 
                                   value="<?php echo htmlspecialchars($salary); ?>" placeholder="e.g., 50000.00">
                           
                        </div>
                        
                        <div class="form-group">
                            <label for="status"><i class="fas fa-status"></i> Status</label>
                            <select id="status" name="status">
                                <option value="active">Active</option>
                                <option value="on_leave">On Leave</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> Add Driver
                        </button>
                    </form>
                </div>

                <!-- Drivers Table -->
                <div class="table-container">
                    <div class="table-header">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="searchInput" placeholder="Search drivers...">
                        </div>
                        <div class="status-filter">
                            <button class="status-btn active" data-status="all">All</button>
                            <button class="status-btn" data-status="active">Active</button>
                            <button class="status-btn" data-status="on_leave">On Leave</button>
                            <button class="status-btn" data-status="inactive">Inactive</button>
                        </div>
                    </div>
                    
                    <h3><i class="fas fa-list"></i> Driver Roster</h3>
                    
                    <table id="driversTable">
                        <thead>
                            <tr>
                                <th>Driver</th>
                                <th>License</th>
                                <th>Hire Date</th>
                                <th>Salary</th>
                                <th>Trips</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($drivers)): ?>
                                <?php foreach ($drivers as $driver): 
                                    $initials = getInitials($driver['name']);
                                    $employment_years = floor($driver['days_employed'] / 365);
                                ?>
                                    <tr data-status="<?php echo $driver['status']; ?>">
                                        <td>
                                            <div class="driver-info">
                                                <div class="driver-avatar">
                                                    <?php echo $initials; ?>
                                                </div>
                                                <div class="driver-details">
                                                    <div class="driver-name"><?php echo htmlspecialchars($driver['name']); ?></div>
                                                    <div class="driver-phone"><?php echo $driver['phone'] ? htmlspecialchars($driver['phone']) : 'N/A'; ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <code><?php echo htmlspecialchars($driver['license_number']); ?></code>
                                        </td>
                                        <td>
                                            <?php echo $driver['hire_date'] ? date('M j, Y', strtotime($driver['hire_date'])) : 'N/A'; ?>
                                            <?php if ($employment_years > 0): ?>
                                                <br><small><?php echo $employment_years; ?> year(s)</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong>KSH <?php echo number_format($driver['salary']); ?></strong>
                                        </td>
                                        <td>
                                            <div><?php echo $driver['total_trips']; ?> trips</div>
                                            <?php if ($driver['total_earnings'] > 0): ?>
                                                <div class="earnings-badge">KSH <?php echo number_format($driver['total_earnings']); ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo $driver['status']; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $driver['status'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="edit_driver.php?id=<?php echo $driver['id']; ?>" class="btn-edit">
                                                    <i class="fas fa-edit"></i> Edit
                                                </a>
                                                <a href="delete_driver.php?id=<?php echo $driver['id']; ?>" 
                                                   class="btn-delete" 
                                                   onclick="return confirm('Are you sure you want to delete this driver?')">
                                                    <i class="fas fa-trash"></i> Delete
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: 2rem; color: #7f8c8d;">
                                        <i class="fas fa-user-slash" style="font-size: 3rem; margin-bottom: 1rem; display: block; opacity: 0.5;"></i>
                                        No drivers found in the system. Add your first driver to get started!
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>

        <footer>
            <p>&copy; <?php echo date('Y'); ?> ADRIOT SYSTEMS COMPANY | Driver Management System</p>
        </footer>
    </div>

    <script>
        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('#driversTable tbody tr');
            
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
                const rows = document.querySelectorAll('#driversTable tbody tr');
                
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

<?php
// Helper function to get initials from name
function getInitials($name) {
    $words = explode(' ', $name);
    $initials = '';
    foreach ($words as $word) {
        $initials .= strtoupper(substr($word, 0, 1));
    }
    return substr($initials, 0, 2);
}
?>