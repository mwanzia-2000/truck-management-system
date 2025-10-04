<?php
// Include config file
require_once "config.php";

// Check if id parameter exists
if (isset($_GET["id"]) && !empty(trim($_GET["id"]))) {
    // Get ID parameter
    $id = trim($_GET["id"]);
    
    // First, get the trip details to handle diesel reconciliation
    $select_sql = "SELECT truck_id, diesel_used FROM trips WHERE id = :id";
    $select_stmt = $pdo->prepare($select_sql);
    $select_stmt->bindParam(":id", $param_id, PDO::PARAM_INT);
    $param_id = $id;
    
    if ($select_stmt->execute()) {
        if ($select_stmt->rowCount() == 1) {
            $trip = $select_stmt->fetch(PDO::FETCH_ASSOC);
            $truck_id = $trip['truck_id'];
            $diesel_used = $trip['diesel_used'];
            
            // Start transaction for data consistency
            $pdo->beginTransaction();
            
            try {
                // First, return the diesel to the truck
                $update_sql = "UPDATE trucks SET current_diesel = current_diesel + :diesel_used WHERE id = :truck_id";
                $update_stmt = $pdo->prepare($update_sql);
                $update_stmt->bindParam(":diesel_used", $diesel_used, PDO::PARAM_STR);
                $update_stmt->bindParam(":truck_id", $truck_id, PDO::PARAM_INT);
                $update_stmt->execute();
                
                // Then delete the trip
                $delete_sql = "DELETE FROM trips WHERE id = :id";
                $delete_stmt = $pdo->prepare($delete_sql);
                $delete_stmt->bindParam(":id", $param_id, PDO::PARAM_INT);
                
                if ($delete_stmt->execute()) {
                    // Commit transaction
                    $pdo->commit();
                    
                    // Store success message in session
                    session_start();
                    $_SESSION['success_message'] = "Trip deleted successfully. Diesel has been returned to the truck.";
                    
                    // Redirect to trips page
                    header("location: trips.php");
                    exit();
                } else {
                    $pdo->rollBack();
                    echo "Oops! Something went wrong. Please try again later.";
                }
            } catch (Exception $e) {
                $pdo->rollBack();
                echo "Error deleting trip: " . $e->getMessage();
            }
        } else {
            // URL doesn't contain valid id. Redirect to error page
            header("location: error.php");
            exit();
        }
    } else {
        echo "Oops! Something went wrong. Please try again later.";
    }
    
    // Close statements
    unset($select_stmt);
    unset($update_stmt);
    unset($delete_stmt);
} else {
    // URL doesn't contain id parameter. Redirect to error page
    header("location: error.php");
    exit();
}

// Close connection
unset($pdo);
?>