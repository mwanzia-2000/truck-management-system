<?php
// Include config file
require_once "config.php";

// Initialize variables
$cargo_type_name = $description = "";
$cargo_type_name_err = "";
$success_msg = "";

// Get cargo ID from URL parameter
if (isset($_GET["id"]) && !empty(trim($_GET["id"]))) {
    $id = trim($_GET["id"]);
    
    // Prepare a select statement with additional statistics
    $sql = "SELECT ct.*, 
            COUNT(t.id) as total_trips,
            COALESCE(SUM(t.cargo_weight), 0) as total_weight,
            COALESCE(SUM(t.amount_paid), 0) as total_revenue,
            DATEDIFF(CURDATE(), ct.created_at) as days_active,
            (SELECT COUNT(*) FROM trips WHERE cargo_type_id = ct.id AND trip_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)) as recent_trips
            FROM cargo_types ct 
            LEFT JOIN trips t ON ct.id = t.cargo_type_id 
            WHERE ct.id = :id
            GROUP BY ct.id";
    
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
                $cargo_type_name = $row["name"];
                $description = $row["description"];
                $total_trips = $row["total_trips"];
                $total_weight = $row["total_weight"];
                $total_revenue = $row["total_revenue"];
                $days_active = $row["days_active"];
                $recent_trips = $row["recent_trips"];
                $created_at = $row["created_at"];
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
    // Validate cargo type name
    if (empty(trim($_POST["cargo_type_name"]))) {
        $cargo_type_name_err = "Please enter a cargo type name.";
    } else {
        $cargo_type_name = trim($_POST["cargo_type_name"]);
        // Check if cargo type name already exists (excluding current cargo type)
        $check_sql = "SELECT id FROM cargo_types WHERE name = :name AND id != :id";
        if ($check_stmt = $pdo->prepare($check_sql)) {
            $check_stmt->bindParam(":name", $cargo_type_name, PDO::PARAM_STR);
            $check_stmt->bindParam(":id", $id, PDO::PARAM_INT);
            if ($check_stmt->execute()) {
                if ($check_stmt->rowCount() > 0) {
                    $cargo_type_name_err = "This cargo type name already exists.";
                }
            }
        }
        unset($check_stmt);
    }
    
    // Get description
    $description = trim($_POST["description"]);
    
    // Check input errors before updating
    if (empty($cargo_type_name_err)) {
        // Prepare an update statement
        $sql = "UPDATE cargo_types SET name = :name, description = :description WHERE id = :id";
        
        if ($stmt = $pdo->prepare($sql)) {
            // Bind variables to the prepared statement as parameters
            $stmt->bindParam(":name", $param_name, PDO::PARAM_STR);
            $stmt->bindParam(":description", $param_description, PDO::PARAM_STR);
            $stmt->bindParam(":id", $param_id, PDO::PARAM_INT);
            
            // Set parameters
            $param_name = $cargo_type_name;
            $param_description = $description;
            $param_id = $id;
            
            // Attempt to execute the prepared statement
            if ($stmt->execute()) {
                $success_msg = "Cargo type updated successfully!";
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
    <title>Edit Cargo Type - ADRIOT SYSTEMS COMPANY</title>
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

        .cargo-preview {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            border-left: 4px solid #09f015ff;
        }

        .cargo-info-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .cargo-icon {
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

        .cargo-details h3 {
            font-family: 'Montserrat', sans-serif;
            color: #2c3e50;
            margin-bottom: 0.3rem;
        }

        .cargo-details p {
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
            font-size: 1.3rem;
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
            grid-template-columns: 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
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
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-group input, .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
        }

        .form-group input:focus, .form-group textarea:focus {
            border-color: #09f015ff;
            outline: none;
            box-shadow: 0 0 0 3px rgba(9, 240, 21, 0.1);
            transform: translateY(-2px);
        }

        .form-group textarea {
            min-height: 120px;
            resize: vertical;
        }

        .char-counter {
            text-align: right;
            font-size: 0.8rem;
            color: #7f8c8d;
            margin-top: 0.3rem;
        }

        .char-counter.warning {
            color: #e74c3c;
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
            
            .cargo-info-header {
                flex-direction: column;
                text-align: center;
            }
        }

        .activity-info {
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
                <a href="drivers.php"><i class="fas fa-id-card"></i> Drivers</a>
                <a href="trips.php"><i class="fas fa-route"></i> Trips</a>
                <a href="cargo.php" class="active"><i class="fas fa-box"></i> Cargo Types</a>
                <a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a>
                <a href="logout.php" style="background: rgba(231, 76, 60, 0.8);"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </nav>
        </header>

        <main>
            <div class="page-header">
                <div class="page-title">
                    <i class="fas fa-edit"></i>
                    <div>
                        <h2>Edit Cargo Type</h2>
                        <p>Update cargo type information and details</p>
                    </div>
                </div>
                <a href="cargo.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i> Back to Cargo Types
                </a>
            </div>

            <div class="form-container">
                <div class="form-header">
                    <h2>Edit Cargo Type Details</h2>
                    <p>Update the information for <?php echo htmlspecialchars($cargo_type_name); ?></p>
                </div>

                <?php if (!empty($success_msg)): ?>
                    <div class="success-message">
                        <i class="fas fa-check-circle"></i> <?php echo $success_msg; ?>
                    </div>
                <?php endif; ?>

                <div class="cargo-preview">
                    <div class="cargo-info-header">
                        <div class="cargo-icon">
                            <?php echo strtoupper(substr($cargo_type_name, 0, 2)); ?>
                        </div>
                        <div class="cargo-details">
                            <h3><?php echo htmlspecialchars($cargo_type_name); ?></h3>
                            <p>Created: <?php echo date('M j, Y', strtotime($created_at)); ?></p>
                            <?php if ($days_active > 0): ?>
                                <p class="activity-info">Active for <?php echo $days_active; ?> days | <?php echo $recent_trips; ?> trips in last 30 days</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="preview-stats">
                        <div class="preview-item">
                            <div class="preview-value"><?php echo $total_trips; ?></div>
                            <div class="preview-label">Total Trips</div>
                        </div>
                        <div class="preview-item">
                            <div class="preview-value"><?php echo number_format($total_weight, 1); ?>t</div>
                            <div class="preview-label">Total Weight</div>
                        </div>
                        <div class="preview-item">
                            <div class="preview-value">KSH <?php echo number_format($total_revenue); ?></div>
                            <div class="preview-label">Total Revenue</div>
                        </div>
                        <div class="preview-item">
                            <div class="preview-value"><?php echo $recent_trips; ?></div>
                            <div class="preview-label">Recent Trips (30d)</div>
                        </div>
                    </div>
                </div>

                <form action="<?php echo htmlspecialchars(basename($_SERVER['REQUEST_URI'])); ?>" method="post" id="editCargoForm">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="cargo_type_name"><i class="fas fa-tag"></i> Cargo Type Name</label>
                            <input type="text" id="cargo_type_name" name="cargo_type_name" 
                                   value="<?php echo htmlspecialchars($cargo_type_name); ?>" 
                                   placeholder="e.g., Containers, Bulk Grain, Construction Materials" required
                                   maxlength="100">
                            <span class="help-block"><?php echo $cargo_type_name_err; ?></span>
                        </div>
                        
                        <div class="form-group">
                            <label for="description"><i class="fas fa-align-left"></i> Description</label>
                            <textarea id="description" name="description" 
                                      placeholder="Describe the cargo type, handling requirements, or special notes"
                                      maxlength="500"><?php echo htmlspecialchars($description); ?></textarea>
                            <div class="char-counter" id="charCounter">
                                <span id="charCount">0</span>/500 characters
                            </div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="cargo.php" class="btn-cancel">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <button type="submit" class="btn-update">
                            <i class="fas fa-save"></i> Update Cargo Type
                        </button>
                    </div>
                </form>
            </div>
        </main>

        <footer>
            <p>&copy; <?php echo date('Y'); ?> ADRIOT SYSTEMS COMPANY | Cargo Management System</p>
        </footer>
    </div>

    <script>
        // Character counter for description
        const descriptionTextarea = document.getElementById('description');
        const charCounter = document.getElementById('charCounter');
        const charCount = document.getElementById('charCount');

        function updateCharCounter() {
            const currentLength = descriptionTextarea.value.length;
            charCount.textContent = currentLength;
            
            if (currentLength > 450) {
                charCounter.classList.add('warning');
            } else {
                charCounter.classList.remove('warning');
            }
        }

        // Initialize character counter
        descriptionTextarea.addEventListener('input', updateCharCounter);
        updateCharCounter(); // Set initial count

        // Form validation
        document.getElementById('editCargoForm').addEventListener('submit', function(e) {
            const cargoName = document.getElementById('cargo_type_name').value.trim();
            const description = document.getElementById('description').value.trim();
            
            if (cargoName === '') {
                e.preventDefault();
                alert('Please enter a cargo type name.');
                return false;
            }
            
            if (description.length > 500) {
                e.preventDefault();
                alert('Description cannot exceed 500 characters.');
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

        // Real-time name validation
        document.getElementById('cargo_type_name').addEventListener('input', function() {
            const name = this.value.trim();
            const helpBlock = this.parentElement.querySelector('.help-block');
            
            if (name === '') {
                helpBlock.textContent = 'Please enter a cargo type name.';
                this.style.borderColor = '#e74c3c';
            } else if (name.length > 100) {
                helpBlock.textContent = 'Cargo type name cannot exceed 100 characters.';
                this.style.borderColor = '#e74c3c';
            } else {
                helpBlock.textContent = '';
                this.style.borderColor = '#e1e5e9';
            }
        });

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            updateCharCounter();
        });
    </script>
</body>
</html>