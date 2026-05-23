<?php
// admin/dashboard.php
session_start();

// If the session flag isn't active, kick them back to the login wall immediately
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: index.php");
    exit();
}

include_once "config.php"; 

$message = "";
$message_type = "";

try {
    $conn = new PDO("mysql:host=" . $host . ";dbname=" . $db_name, $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// ---- ACTION: Handle Logout ----
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

// ---- ACTION: Handle Delete Shipment ----
if (isset($_GET['delete_id'])) {
    $delete_id = filter_var($_GET['delete_id'], FILTER_SANITIZE_STRING);
    
    try {
        $delete_query = "DELETE FROM tracking_orders WHERE tracking_id = :tracking_id";
        $delete_stmt = $conn->prepare($delete_query);
        $delete_stmt->bindParam(':tracking_id', $delete_id);
        
        if ($delete_stmt->execute()) {
            $message = "Manifest <strong>" . htmlspecialchars($delete_id) . "</strong> deleted successfully.";
            $message_type = "success";
        }
    } catch(PDOException $e) {
        $message = "Error deleting manifest: " . $e->getMessage();
        $message_type = "error";
    }
}

// ---- ACTION: Handle Create Shipment Form ----
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $sender = filter_var($_POST['sender_name'], FILTER_SANITIZE_STRING);
    $recipient = filter_var($_POST['recipient_name'], FILTER_SANITIZE_STRING);
    $address = filter_var($_POST['delivery_address'], FILTER_SANITIZE_STRING);
    
    // Automatically generate a clean, unique Tracking ID
    $tracking_id = "TRK-" . date("Y") . "-" . rand(10000, 99999);

    if (!empty($sender) && !empty($recipient) && !empty($address)) {
        try {
            $query = "INSERT INTO tracking_orders (tracking_id, sender_name, recipient_name, delivery_address, status) 
                      VALUES (:tracking_id, :sender_name, :recipient_name, :delivery_address, 'Order Created')";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':tracking_id', $tracking_id);
            $stmt->bindParam(':sender_name', $sender);
            $stmt->bindParam(':recipient_name', $recipient);
            $stmt->bindParam(':delivery_address', $address);
            
            if ($stmt->execute()) {
                $message = "<strong>Success!</strong> Shipment created. Tracking ID: <span class='trk-code'>$tracking_id</span>";
                $message_type = "success";
            }
        } catch(PDOException $e) {
            $message = "Error creating shipment: " . $e->getMessage();
            $message_type = "error";
        }
    } else {
        $message = "Please fill out all fields.";
        $message_type = "error";
    }
}

// Fetch all active shipments to display in our manifest table
$shipments = [];
try {
    $stmt = $conn->query("SELECT tracking_id, recipient_name, status, current_lat, current_lng, updated_at FROM tracking_orders ORDER BY id DESC");
    $shipments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Fail silently
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dispatcher Admin Dashboard</title>
    <link rel="stylesheet" href="style.css">
    
    <!-- Leaflet CSS for Map Styling -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    
    <style>
        /* Extra styles layout for the admin live map box and delete action elements */
        .map-card { margin-top: 25px; grid-column: span 2; }
        @media (max-width: 768px) { .map-card { grid-column: span 1; } }
        #adminMap { height: 400px; width: 100%; border-radius: 6px; border: 1px solid #e3e8ee; }
        .btn-delete { color: #ff5252; text-decoration: none; font-weight: bold; font-size: 13px; padding: 4px 8px; border: 1px solid #ff5252; border-radius: 4px; transition: 0.2s; }
        .btn-delete:hover { background: #ff5252; color: #fff; }
        .btn-view { color: #007bff; text-decoration: none; font-weight: bold; font-size: 13px; padding: 4px 8px; border: 1px solid #007bff; border-radius: 4px; margin-right: 5px; cursor: pointer; display: inline-block; }
        .btn-view:hover { background: #007bff; color: #fff; }
        .actions-cell { white-space: nowrap; }
    </style>
</head>
<body>

<div class="dashboard-container">
    <header style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 15px;">
        <div>
            <h1>SUJE PADI GLOBAL LOGISTICS </h1>
            <p>Create new waybills, view live positions, and manage manifest listings.</p>
        </div>
        <div style="background: #fff; padding: 10px 20px; border-radius: 6px; border: 1px solid #e3e8ee; font-size: 14px;">
            User: <strong><?php echo htmlspecialchars($_SESSION['admin_user']); ?></strong> | 
            <a href="?logout=true" style="color: #dc3545; font-weight: bold; text-decoration: none;">Sign Out</a>
        </div>
    </header>

    <!-- Notification Alerts -->
    <?php if (!empty($message)): ?>
        <div class="alert <?php echo $message_type; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <div class="grid">
        <!-- Section 1: Book New Delivery Form -->
        <div class="card">
            <h2>Book New Delivery</h2>
            <form action="dashboard.php" method="POST">
                <div class="form-group">
                    <label for="sender_name">Sender Name / Company</label>
                    <input type="text" id="sender_name" name="sender_name" required placeholder="e.g., Aliko Warehouses">
                </div>

                <div class="form-group">
                    <label for="recipient_name">Recipient Name</label>
                    <input type="text" id="recipient_name" name="recipient_name" required placeholder="e.g., Tunde Mensah">
                </div>

                <div class="form-group">
                    <label for="delivery_address">Delivery Drop-off Address</label>
                    <textarea id="delivery_address" name="delivery_address" rows="3" required placeholder="Enter full physical address details..."></textarea>
                </div>

                <button type="submit" class="btn-submit">Generate Waybill & ID</button>
            </form>
        </div>

        <!-- Section 2: Manifest Logs Control Center -->
        <div class="card">
            <h2>Manifest Logs Center</h2>
            <table class="shipment-table">
                <thead>
                    <tr>
                        <th>Tracking ID</th>
                        <th>Recipient</th>
                        <th>Status</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($shipments) > 0): ?>
                        <?php foreach ($shipments as $shipment): ?>
                            <tr>
                                <td><code><?php echo htmlspecialchars($shipment['tracking_id']); ?></code></td>
                                <td><?php echo htmlspecialchars($shipment['recipient_name']); ?></td>
                                <td><span class="badge"><?php echo htmlspecialchars($shipment['status']); ?></span></td>
                                <td class="actions-cell" style="text-align: right;">
                                    <?php if ($shipment['current_lat'] && $shipment['current_lng']): ?>
                                        <span class="btn-view" onclick="focusRider(<?php echo $shipment['current_lat']; ?>, <?php echo $shipment['current_lng']; ?>, '<?php echo htmlspecialchars($shipment['tracking_id']); ?>', '<?php echo htmlspecialchars($shipment['status']); ?>')">Map</span>
                                    <?php else: ?>
                                        <span class="btn-view" style="opacity: 0.4; cursor: not-allowed;" title="No live location broadcasted yet">Map</span>
                                    <?php endif; ?>
                                    
                                    <a href="?delete_id=<?php echo urlencode($shipment['tracking_id']); ?>" class="btn-delete" onclick="return confirm('Are you sure you want to completely clear manifest <?php echo htmlspecialchars($shipment['tracking_id']); ?>?');">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center; color: #888;">No shipments logged yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Section 3: Shared Admin Live Fleet Tracking Map View -->
        <div class="card map-card">
            <h2>Live Fleet Tracking Control View</h2>
            <p style="font-size: 13px; color: #666; margin-top: -10px; margin-bottom: 15px;">Click the "Map" button next to any running delivery row to instantly point the control camera onto that rider.</p>
            <div id="adminMap"></div>
        </div>
    </div>
</div>

<!-- Leaflet JavaScript Library -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

<script>
// Load base map framework defaulting coordinates over a broad viewport
let adminMap = L.map('adminMap').setView([6.335, 5.603], 6); // Defaults over regional view
let activeMarker = null;

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '© OpenStreetMap contributors'
}).addTo(adminMap);

function focusRider(lat, lng, trackingId, status) {
    // If a tracking coordinate point pin is already up, clear it before rendering the selected one
    if (activeMarker) {
        adminMap.removeLayer(activeMarker);
    }
    
    // Position camera view on selected load coordinates
    adminMap.setView([lat, lng], 15);
    
    // Drop the pinning marker down
    activeMarker = L.marker([lat, lng]).addTo(adminMap)
        .bindPopup(`<b>ID:</b> ${trackingId}<br><b>Status:</b> ${status}`)
        .openPopup();
}
</script>

</body>
</html>