<?php
// Include config file
require_once "config.php";

// Initialize variables
$cargo_type_name = $description = "";
$cargo_type_name_err = "";
$success_msg = "";

// Process form data when submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate cargo type name
    if (empty(trim($_POST["cargo_type_name"]))) {
        $cargo_type_name_err = "Please enter a cargo type name.";
    } else {
        $cargo_type_name = trim($_POST["cargo_type_name"]);
        // Check if cargo type name already exists
        $check_sql = "SELECT id FROM cargo_types WHERE name = :name";
        if ($check_stmt = $pdo->prepare($check_sql)) {
            $check_stmt->bindParam(":name", $cargo_type_name, PDO::PARAM_STR);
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
    
    // Check input errors before inserting
    if (empty($cargo_type_name_err)) {
        // Prepare an insert statement
        $sql = "INSERT INTO cargo_types (name, description) VALUES (:name, :description)";
        
        if ($stmt = $pdo->prepare($sql)) {
            // Bind variables to the prepared statement as parameters
            $stmt->bindParam(":name", $param_name, PDO::PARAM_STR);
            $stmt->bindParam(":description", $param_description, PDO::PARAM_STR);
            
            // Set parameters
            $param_name = $cargo_type_name;
            $param_description = $description;
            
            // Attempt to execute the prepared statement
            if ($stmt->execute()) {
                $success_msg = "Cargo type added successfully!";
                // Clear form fields
                $cargo_type_name = $description = "";
            } else {
                echo "Something went wrong. Please try again later.";
            }
        }
    }
}

// Get all cargo types with trip statistics
$sql = "SELECT ct.*, 
        COUNT(t.id) as total_trips,
        COALESCE(SUM(t.cargo_weight), 0) as total_weight,
        COALESCE(SUM(t.amount_paid), 0) as total_revenue,
        DATEDIFF(CURDATE(), ct.created_at) as days_active
        FROM cargo_types ct 
        LEFT JOIN trips t ON ct.id = t.cargo_type_id 
        GROUP BY ct.id 
        ORDER BY ct.created_at DESC";
$cargo_types = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

// Get statistics for dashboard
$total_cargo_types = $pdo->query("SELECT COUNT(*) as count FROM cargo_types")->fetch()['count'];
$active_cargo_types = $pdo->query("SELECT COUNT(DISTINCT cargo_type_id) as count FROM trips WHERE trip_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)")->fetch()['count'];
$total_trips_cargo = $pdo->query("SELECT COUNT(*) as count FROM trips")->fetch()['count'];
$total_weight_shipped = $pdo->query("SELECT COALESCE(SUM(cargo_weight), 0) as total FROM trips")->fetch()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cargo Type Management - ADRIOT SYSTEMS COMPANY</title>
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

        .stat-card.types { border-left-color: #3498db; }
        .stat-card.active { border-left-color: #9b59b6; }
        .stat-card.trips { border-left-color: #f39c12; }
        .stat-card.weight { border-left-color: #e74c3c; }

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
        }

        .form-group textarea {
            min-height: 120px;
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

        .sort-filter {
            display: flex;
            gap: 0.5rem;
        }

        .sort-btn {
            padding: 8px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            background: white;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .sort-btn.active, .sort-btn:hover {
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

        .cargo-name {
            font-weight: 600;
            color: #2c3e50;
            font-size: 1.1rem;
        }

        .cargo-description {
            color: #7f8c8d;
            font-size: 0.9rem;
            margin-top: 0.3rem;
        }

        .stats-badges {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-top: 0.5rem;
        }

        .stat-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .badge-trips { background: #e8f5e8; color: #155724; }
        .badge-weight { background: #fff3cd; color: #856404; }
        .badge-revenue { background: #d4edda; color: #155724; }

        .date-info {
            font-size: 0.8rem;
            color: #7f8c8d;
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

        .cargo-icon {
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

        .cargo-header {
            display: flex;
            align-items: center;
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
            
            .sort-filter {
                width: 100%;
                justify-content: center;
            }
            
            .cargo-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .cargo-icon {
                margin-bottom: 5px;
            }
            
            .stats-badges {
                justify-content: center;
            }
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
                <a href="cargo.php" class="active"><i class="fas fa-box"></i> Cargo Types</a>
                <a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a>
                <a href="logout.php" style="background: rgba(231, 76, 60, 0.8);"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </nav>
        </header>

        <main>
            <h2><i class="fas fa-boxes"></i> Cargo Type Management</h2>
            
            <!-- Statistics Overview -->
            <div class="stats-overview">
                <div class="stat-card types">
                    <h3><i class="fas fa-box"></i> Total Cargo Types</h3>
                    <p><?php echo $total_cargo_types; ?></p>
                </div>
                <div class="stat-card active">
                    <h3><i class="fas fa-chart-line"></i> Active Types (30d)</h3>
                    <p><?php echo $active_cargo_types; ?></p>
                </div>
                <div class="stat-card trips">
                    <h3><i class="fas fa-ship"></i> Total Trips</h3>
                    <p><?php echo $total_trips_cargo; ?></p>
                </div>
                <div class="stat-card weight">
                    <h3><i class="fas fa-weight-hanging"></i> Total Weight</h3>
                    <p><?php echo number_format($total_weight_shipped, 1); ?> tons</p>
                </div>
            </div>

            <div class="content-grid">
                <!-- Add Cargo Type Form -->
                <div class="form-container">
                    <h3><i class="fas fa-plus-circle"></i> Add New Cargo Type</h3>
                    
                    <?php if (!empty($success_msg)): ?>
                        <div class="success-message">
                            <i class="fas fa-check-circle"></i> <?php echo $success_msg; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                        <div class="form-group">
                            <label for="cargo_type_name"><i class="fas fa-tag"></i> Cargo Type Name</label>
                            <input type="text" id="cargo_type_name" name="cargo_type_name" 
                                   value="<?php echo htmlspecialchars($cargo_type_name); ?>" 
                                   placeholder="e.g., Containers, Bulk Grain, Construction Materials" required>
                            <span class="help-block"><?php echo $cargo_type_name_err; ?></span>
                        </div>
                        
                        <div class="form-group">
                            <label for="description"><i class="fas fa-align-left"></i> Description</label>
                            <textarea id="description" name="description" placeholder="Describe the cargo type, handling requirements, or special notes"><?php echo htmlspecialchars($description); ?></textarea>
                        </div>
                        
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> Add Cargo Type
                        </button>
                    </form>
                </div>

                <!-- Cargo Types Table -->
                <div class="table-container">
                    <div class="table-header">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="searchInput" placeholder="Search cargo types...">
                        </div>
                        <div class="sort-filter">
                            <button class="sort-btn active" data-sort="newest">Newest</button>
                            <button class="sort-btn" data-sort="popular">Most Popular</button>
                            <button class="sort-btn" data-sort="name">Name A-Z</button>
                        </div>
                    </div>
                    
                    <h3><i class="fas fa-list"></i> Cargo Type Catalog</h3>
                    
                    <table id="cargoTable">
                        <thead>
                            <tr>
                                <th>Cargo Type</th>
                                <th>Statistics</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($cargo_types)): ?>
                                <?php foreach ($cargo_types as $cargo): 
                                    $initials = strtoupper(substr($cargo['name'], 0, 2));
                                ?>
                                    <tr data-trips="<?php echo $cargo['total_trips']; ?>" data-name="<?php echo strtolower($cargo['name']); ?>">
                                        <td>
                                            <div class="cargo-header">
                                                <div class="cargo-icon">
                                                    <?php echo $initials; ?>
                                                </div>
                                                <div>
                                                    <div class="cargo-name"><?php echo htmlspecialchars($cargo['name']); ?></div>
                                                    <div class="cargo-description">
                                                        <?php echo !empty($cargo['description']) ? htmlspecialchars($cargo['description']) : 'No description provided'; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="stats-badges">
                                                <?php if ($cargo['total_trips'] > 0): ?>
                                                    <span class="stat-badge badge-trips">
                                                        <i class="fas fa-ship"></i> <?php echo $cargo['total_trips']; ?> trips
                                                    </span>
                                                    <span class="stat-badge badge-weight">
                                                        <i class="fas fa-weight-hanging"></i> <?php echo number_format($cargo['total_weight'], 1); ?> tons
                                                    </span>
                                                    <?php if ($cargo['total_revenue'] > 0): ?>
                                                        <span class="stat-badge badge-revenue">
                                                            <i class="fas fa-money-bill"></i> KSH <?php echo number_format($cargo['total_revenue']); ?>
                                                        </span>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span style="color: #7f8c8d; font-style: italic;">No trips recorded</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="date-info">
                                                <?php echo date('M j, Y', strtotime($cargo['created_at'])); ?>
                                                <?php if ($cargo['days_active'] > 0): ?>
                                                    <br><small><?php echo $cargo['days_active']; ?> days active</small>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="edit_cargo.php?id=<?php echo $cargo['id']; ?>" class="btn-edit">
                                                    <i class="fas fa-edit"></i> Edit
                                                </a>
                                                <a href="delete_cargo.php?id=<?php echo $cargo['id']; ?>" 
                                                   class="btn-delete" 
                                                   onclick="return confirm('Are you sure you want to delete this cargo type? This will affect associated trips.')">
                                                    <i class="fas fa-trash"></i> Delete
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4">
                                        <div class="empty-state">
                                            <i class="fas fa-box-open"></i>
                                            <h3>No Cargo Types Found</h3>
                                            <p>Start by adding your first cargo type to organize your shipments.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>

        <footer>
            <p>&copy; <?php echo date('Y'); ?> ADRIOT SYSTEMS COMPANY | Cargo Management System</p>
        </footer>
    </div>

    <script>
        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('#cargoTable tbody tr');
            
            rows.forEach(row => {
                const cargoName = row.querySelector('.cargo-name').textContent.toLowerCase();
                const cargoDescription = row.querySelector('.cargo-description').textContent.toLowerCase();
                
                if (cargoName.includes(searchTerm) || cargoDescription.includes(searchTerm)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });

        // Sort functionality
        document.querySelectorAll('.sort-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                // Update active button
                document.querySelectorAll('.sort-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                const sortType = this.dataset.sort;
                const rows = Array.from(document.querySelectorAll('#cargoTable tbody tr'));
                
                rows.sort((a, b) => {
                    switch (sortType) {
                        case 'newest':
                            return new Date(b.cells[2].textContent) - new Date(a.cells[2].textContent);
                        case 'popular':
                            const aTrips = parseInt(a.dataset.trips);
                            const bTrips = parseInt(b.dataset.trips);
                            return bTrips - aTrips;
                        case 'name':
                            const aName = a.dataset.name;
                            const bName = b.dataset.name;
                            return aName.localeCompare(bName);
                        default:
                            return 0;
                    }
                });
                
                // Reappend rows in sorted order
                const tbody = document.querySelector('#cargoTable tbody');
                tbody.innerHTML = '';
                rows.forEach(row => tbody.appendChild(row));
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

        // Character counter for description
        const descriptionTextarea = document.getElementById('description');
        if (descriptionTextarea) {
            descriptionTextarea.addEventListener('input', function() {
                const charCount = this.value.length;
                // You can add a character counter display if needed
            });
        }
    </script>
</body>
</html>