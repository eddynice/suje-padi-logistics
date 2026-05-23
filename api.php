<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

include_once "admin/config.php";

try {
    $conn = new PDO("mysql:host=" . $host . ";dbname=" . $db_name, $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo json_encode(["error" => "Database connection failed: " . $e->getMessage()]);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];

// ---- CUSTOMER VIEW: Fetch tracking details ----
if ($method === 'GET') {
    if (!isset($_GET['tracking_id'])) {
        echo json_encode(["error" => "Missing tracking_id parameter"]);
        exit();
    }

    $tracking_id = filter_var($_GET['tracking_id'], FILTER_SANITIZE_STRING);
    
    $query = "SELECT tracking_id, sender_name, recipient_name, delivery_address, status, current_lat, current_lng, updated_at 
              FROM tracking_orders WHERE tracking_id = :tracking_id LIMIT 1";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':tracking_id', $tracking_id);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode($row);
    } else {
        echo json_encode(["error" => "Tracking ID not found"]);
    }
}

// ---- RIDER VIEW: Update status & GPS coordinates ----
if ($method === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);

    if (!isset($data['tracking_id']) || !isset($data['status'])) {
        echo json_encode(["error" => "Incomplete data. tracking_id and status required."]);
        exit();
    }

    $tracking_id = filter_var($data['tracking_id'], FILTER_SANITIZE_STRING);
    $status = filter_var($data['status'], FILTER_SANITIZE_STRING);
    $lat = isset($data['lat']) ? filter_var($data['lat'], FILTER_VALIDATE_FLOAT) : null;
    $lng = isset($data['lng']) ? filter_var($data['lng'], FILTER_VALIDATE_FLOAT) : null;

    $query = "UPDATE tracking_orders 
              SET status = :status, current_lat = :lat, current_lng = :lng 
              WHERE tracking_id = :tracking_id";
              
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':status', $status);
    $stmt->bindParam(':lat', $lat);
    $stmt->bindParam(':lng', $lng);
    $stmt->bindParam(':tracking_id', $tracking_id);

    if ($stmt->execute()) {
        echo json_encode(["success" => "Tracking details updated successfully"]);
    } else {
        echo json_encode(["error" => "Failed to update tracking details"]);
    }
}
?>