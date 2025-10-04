<?php
// Include config file
require_once "config.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>Truck Management System</h1>
            <nav>
                <a href="index.php">Dashboard</a>
                <a href="trucks.php">Trucks</a>
                <a href="drivers.php">Drivers</a>
                <a href="trips.php">Trips</a>
                <a href="cargo.php">Cargo Types</a>
                <a href="reports.php">Reports</a>
                <a href="logout.php" style="color: #e74c3c;">Logout (<?php echo $_SESSION['username']; ?>)</a>
            </nav>
        </header>

        <main>
            <div class="error-container">
                <h2>Error</h2>
                <p>Sorry, an error has occurred. The requested page was not found.</p>
                <a href="index.php" class="btn">Return to Dashboard</a>
            </div>
        </main>

        <footer>
            <p>&copy; <?php echo date('Y'); ?> Port Truck Management System</p>
        </footer>
    </div>
</body>
</html>