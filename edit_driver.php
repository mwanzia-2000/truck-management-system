<?php
// Include config file
require_once "config.php";

// Initialize variables
$name = $license_number = $phone = $address = $hire_date = $salary = $status = "";
$name_err = $license_number_err = $salary_err = "";
$success_msg = "";

// Get driver ID from URL parameter
if (isset($_GET["id"]) && !empty(trim($_GET["id"]))) {
    $id = trim($_GET["id"]);
    
    // Prepare a select statement with additional statistics
    $sql = "SELECT d.*, 
            COUNT(t.id) as total_trips,
            COALESCE(SUM(t.amount_paid), 0) as total_earnings,
            DATEDIFF(CURDATE(), d.hire_date) as days_employed
            FROM drivers d 
            LEFT JOIN trips t ON d.id = t.driver_id 
            WHERE d.id = :id
            GROUP BY d.id";
    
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
                $name = $row["name"];
                $license_number = $row["license_number"];
                $phone = $row["phone"];
                $address = $row["address"];
                $hire_date = $row["hire_date"];
                $salary = $row["salary"];
                $status = $row["status"];
                $total_trips = $row["total_trips"];
                $total_earnings = $row["total_earnings"];
                $days_employed = $row["days_employed"];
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
        // Check if license number already exists (excluding current driver)
        $check_sql = "SELECT id FROM drivers WHERE license_number = :license_number AND id != :id";
        if ($check_stmt = $pdo->prepare($check_sql)) {
            $check_stmt->bindParam(":license_number", $license_number, PDO::PARAM_STR);
            $check_stmt->bindParam(":id", $id, PDO::PARAM_INT);
            if ($check_stmt->execute()) {
                if ($check_stmt->rowCount() > 0) {
                    $license_number_err = "This license number is already registered to another driver.";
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
    
    // Check input errors before updating
    if (empty($name_err) && empty($license_number_err) && empty($salary_err)) {
        // Prepare an update statement
        $sql = "UPDATE drivers SET name = :name, license_number = :license_number, phone = :phone, address = :address, hire_date = :hire_date, salary = :salary, status = :status WHERE id = :id";
        
        if ($stmt = $pdo->prepare($sql)) {
            // Bind variables to the prepared statement as parameters
            $stmt->bindParam(":name", $param_name, PDO::PARAM_STR);
            $stmt->bindParam(":license_number", $param_license_number, PDO::PARAM_STR);
            $stmt->bindParam(":phone", $param_phone, PDO::PARAM_STR);
            $stmt->bindParam(":address", $param_address, PDO::PARAM_STR);
            $stmt->bindParam(":hire_date", $param_hire_date, PDO::PARAM_STR);
            $stmt->bindParam(":salary", $param_salary, PDO::PARAM_STR);
            $stmt->bindParam(":status", $param_status, PDO::PARAM_STR);
            $stmt->bindParam(":id", $param_id, PDO::PARAM_INT);
            
            // Set parameters
            $param_name = $name;
            $param_license_number = $license_number;
            $param_phone = $phone;
            $param_address = $address;
            $param_hire_date = $hire_date;
            $param_salary = $salary;
            $param_status = $status;
            $param_id = $id;
            
            // Attempt to execute the prepared statement
            if ($stmt->execute()) {
                $success_msg = "Driver updated successfully!";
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

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Driver - ADRIOT SYSTEMS COMPANY</title>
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
            max-width: 900px;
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

        .driver-preview {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            border-left: 4px solid #09f015ff;
        }

        .driver-info-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .driver-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1.5rem;
        }

        .driver-details h3 {
            font-family: 'Montserrat', sans-serif;
            color: #2c3e50;
            margin-bottom: 0.3rem;
        }

        .driver-details p {
            color: #7f8c8d;
            font-size: 0.9rem;
        }

        .preview-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
        }

        .preview-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            padding: 1rem;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .preview-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 0.3rem;
        }

        .preview-label {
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
            
            .preview-stats {
                grid-template-columns: 1fr;
            }
            
            .driver-info-header {
                flex-direction: column;
                text-align: center;
            }
        }

        .employment-duration {
            font-size: 0.8rem;
            color: #7f8c8d;
            margin-top: 0.3rem;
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
            <div class="page-header">
                <div class="page-title">
                    <i class="fas fa-user-edit"></i>
                    <div>
                        <h2>Edit Driver</h2>
                        <p>Update driver information and status</p>
                    </div>
                </div>
                <a href="drivers.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i> Back to Drivers
                </a>
            </div>

            <div class="form-container">
                <div class="form-header">
                    <h2>Edit Driver Details</h2>
                    <p>Update the information for <?php echo htmlspecialchars($name); ?></p>
                </div>

                <?php if (!empty($success_msg)): ?>
                    <div class="success-message">
                        <i class="fas fa-check-circle"></i> <?php echo $success_msg; ?>
                    </div>
                <?php endif; ?>

                <div class="driver-preview">
                    <div class="driver-info-header">
                        <div class="driver-avatar">
                            <?php echo getInitials($name); ?>
                        </div>
                        <div class="driver-details">
                            <h3><?php echo htmlspecialchars($name); ?></h3>
                            <p>License: <?php echo htmlspecialchars($license_number); ?> | Status: <span style="text-transform: capitalize;"><?php echo $status; ?></span></p>
                            <?php if ($hire_date): ?>
                                <p class="employment-duration">
                                    Employed since <?php echo date('M j, Y', strtotime($hire_date)); ?> 
                                    (<?php echo floor($days_employed / 365); ?> years, <?php echo floor(($days_employed % 365) / 30); ?> months)
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="preview-stats">
                        <div class="preview-item">
                            <div class="preview-value"><?php echo $total_trips; ?></div>
                            <div class="preview-label">Total Trips</div>
                        </div>
                        <div class="preview-item">
                            <div class="preview-value">KSH <?php echo number_format($total_earnings); ?></div>
                            <div class="preview-label">Total Earnings</div>
                        </div>
                        <div class="preview-item">
                            <div class="preview-value">KSH <?php echo number_format($salary); ?></div>
                            <div class="preview-label">Monthly Salary</div>
                        </div>
                        <div class="preview-item">
                            <div class="preview-value"><?php echo $days_employed; ?></div>
                            <div class="preview-label">Days Employed</div>
                        </div>
                    </div>
                </div>

                <form action="<?php echo htmlspecialchars(basename($_SERVER['REQUEST_URI'])); ?>" method="post" id="editDriverForm">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="name"><i class="fas fa-user"></i> Full Name</label>
                            <input type="text" id="name" name="name" 
                                   value="<?php echo htmlspecialchars($name); ?>" 
                                   placeholder="Enter driver's full name" required>
                            <span class="help-block"><?php echo $name_err; ?></span>
                        </div>
                        
                        <div class="form-group">
                            <label for="license_number"><i class="fas fa-id-card"></i> License Number</label>
                            <input type="text" id="license_number" name="license_number" 
                                   value="<?php echo htmlspecialchars($license_number); ?>" 
                                   placeholder="e.g., DL123456789" required>
                            <span class="help-block"><?php echo $license_number_err; ?></span>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone"><i class="fas fa-phone"></i> Phone Number</label>
                            <input type="text" id="phone" name="phone" 
                                   value="<?php echo htmlspecialchars($phone); ?>" 
                                   placeholder="e.g., +254712345678">
                        </div>
                        
                        <div class="form-group full-width">
                            <label for="address"><i class="fas fa-map-marker-alt"></i> Address</label>
                            <textarea id="address" name="address" placeholder="Enter driver's address"><?php echo htmlspecialchars($address); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="hire_date"><i class="fas fa-calendar-alt"></i> Hire Date</label>
                            <input type="date" id="hire_date" name="hire_date" 
                                   value="<?php echo htmlspecialchars($hire_date); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="salary"><i class="fas fa-money-bill"></i> Monthly Salary (KSH)</label>
                            <input type="number" step="0.01" id="salary" name="salary" 
                                   value="<?php echo htmlspecialchars($salary); ?>" 
                                   placeholder="e.g., 50000.00">
                            <span class="help-block"><?php echo $salary_err; ?></span>
                        </div>
                        
                        <div class="form-group">
                            <label for="status"><i class="fas fa-status"></i> Status</label>
                            <select id="status" name="status">
                                <option value="active" <?php echo ($status == 'active') ? 'selected' : ''; ?>>Active</option>
                                <option value="on_leave" <?php echo ($status == 'on_leave') ? 'selected' : ''; ?>>On Leave</option>
                                <option value="inactive" <?php echo ($status == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="drivers.php" class="btn-cancel">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <button type="submit" class="btn-update">
                            <i class="fas fa-save"></i> Update Driver
                        </button>
                    </div>
                </form>
            </div>
        </main>

        <footer>
            <p>&copy; <?php echo date('Y'); ?> ADRIOT SYSTEMS COMPANY | Driver Management System</p>
        </footer>
    </div>

    <script>
        // Form validation
        document.getElementById('editDriverForm').addEventListener('submit', function(e) {
            const salary = parseFloat(document.getElementById('salary').value);
            
            if (salary < 0) {
                e.preventDefault();
                alert('Salary must be a positive value. Please adjust the amount.');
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

        // Real-time salary validation
        document.getElementById('salary').addEventListener('input', function() {
            const salary = parseFloat(this.value);
            const helpBlock = this.parentElement.querySelector('.help-block');
            
            if (salary < 0) {
                helpBlock.textContent = 'Salary must be a positive value.';
                this.style.borderColor = '#e74c3c';
            } else {
                helpBlock.textContent = '';
                this.style.borderColor = '#e1e5e9';
            }
        });
    </script>
</body>
</html>