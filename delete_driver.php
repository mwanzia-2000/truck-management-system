<?php
// Include config file
require_once "config.php";

// Check if id parameter exists
if (isset($_GET["id"]) && !empty(trim($_GET["id"]))) {
    // Get ID parameter
    $id = trim($_GET["id"]);
    
    // Prepare a delete statement
    $sql = "DELETE FROM drivers WHERE id = :id";
    
    if ($stmt = $pdo->prepare($sql)) {
        // Bind variables to the prepared statement as parameters
        $stmt->bindParam(":id", $param_id, PDO::PARAM_INT);
        
        // Set parameters
        $param_id = $id;
        
        // Attempt to execute the prepared statement
        if ($stmt->execute()) {
            // Records deleted successfully. Redirect to drivers page
            header("location: drivers.php");
            exit();
        } else {
            echo "Oops! Something went wrong. Please try again later.";
        }
    }
    
    // Close statement
    unset($stmt);
    
    // Close connection
    unset($pdo);
} else {
    // URL doesn't contain id parameter. Redirect to error page
    header("location: error.php");
    exit();
}
?>