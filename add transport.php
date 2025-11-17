<?php
require_once 'config/config.php';
requireLogin();

$pageTitle = 'Post Transport Listing';
$error = '';
$success = '';
$conn = getDBConnection();


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $vehicle_type = sanitizeInput($_POST['vehicle_type'] ?? '');
    $vehicle_model = sanitizeInput($_POST['vehicle_model'] ?? '');
    $vehicle_capacity = intval($_POST['vehicle_capacity'] ?? 0);
    $origin_location = sanitizeInput($_POST['origin_location'] ?? '');
    $destination_location = sanitizeInput($_POST['destination_location'] ?? '');
    $route_details = sanitizeInput($_POST['route_details'] ?? '');
    $departure_date = sanitizeInput($_POST['departure_date'] ?? '');
    $departure_time = sanitizeInput($_POST['departure_time'] ?? '');
    $price_per_seat = floatval($_POST['price_per_seat'] ?? 0);
    $available_seats = intval($_POST['available_seats'] ?? 0);
    $luggage_space = sanitizeInput($_POST['luggage_space'] ?? 'small');
    $smoking_allowed = isset($_POST['smoking_allowed']) ? 1 : 0;
    $pets_allowed = isset($_POST['pets_allowed']) ? 1 : 0;
    $driver_id = $_SESSION['user_id'];
    
    
    if (empty($vehicle_type) || empty($origin_location) || empty($destination_location) || 
        empty($departure_date) || empty($departure_time) || $vehicle_capacity <= 0 || 
        $available_seats <= 0 || $available_seats > $vehicle_capacity) {
        $error = 'Please fill in all required fields correctly. Available seats cannot exceed vehicle capacity.';
    } else {
        
        $stmt = $conn->prepare("INSERT INTO transport_listings (driver_id, vehicle_type, vehicle_model, vehicle_capacity, origin_location, destination_location, route_details, departure_date, departure_time, price_per_seat, available_seats, luggage_space, smoking_allowed, pets_allowed) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ississsssdissi", $driver_id, $vehicle_type, $vehicle_model, $vehicle_capacity, $origin_location, $destination_location, $route_details, $departure_date, $departure_time, $price_per_seat, $available_seats, $luggage_space, $smoking_allowed, $pets_allowed);
        
        if ($stmt->execute()) {
            $success = 'Transport listing posted successfully!';
            header("refresh:2;url=my_transport.php");
        } else {
            $error = 'Failed to post transport listing. Please try again.';
        }
    }
}

closeDBConnection($conn);
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow">
            <div class="card-header bg-success text-white">
                <h3 class="mb-0"><i class="bi bi-plus-circle"></i> Post Transport Listing</h3>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="vehicle_type" class="form-label">Vehicle Type *</label>
                            <select class="form-select" id="vehicle_type" name="vehicle_type" required>
                                <option value="">Select Vehicle Type</option>
                                <option value="Car">Car</option>
                                <option value="SUV">SUV</option>
                                <option value="Van">Van</option>
                                <option value="Truck">Truck</option>
                                <option value="Motorcycle">Motorcycle</option>
                                <option value="Bus">Bus</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="vehicle_model" class="form-label">Vehicle Model</label>
                            <input type="text" class="form-control" id="vehicle_model" name="vehicle_model" placeholder="e.g., Toyota Camry 2020">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="vehicle_capacity" class="form-label">Vehicle Capacity (Total Seats) *</label>
                            <input type="number" class="form-control" id="vehicle_capacity" name="vehicle_capacity" min="1" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="available_seats" class="form-label">Available Seats *</label>
                            <input type="number" class="form-control" id="available_seats" name="available_seats" min="1" required>
                            <small class="text-muted">Must be less than or equal to vehicle capacity</small>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="mb-3">
                        <label for="origin_location" class="form-label">Origin Location *</label>
                        <input type="text" class="form-control" id="origin_location" name="origin_location" placeholder="City or address" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="destination_location" class="form-label">Destination Location *</label>
                        <input type="text" class="form-control" id="destination_location" name="destination_location" placeholder="City or address" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="route_details" class="form-label">Route Details</label>
                        <textarea class="form-control" id="route_details" name="route_details" rows="2" placeholder="Optional: Describe the route or any stops along the way..."></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="departure_date" class="form-label">Departure Date *</label>
                            <input type="date" class="form-control" id="departure_date" name="departure_date" min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="departure_time" class="form-label">Departure Time *</label>
                            <input type="time" class="form-control" id="departure_time" name="departure_time" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="price_per_seat" class="form-label">Price Per Seat ($) *</label>
                        <input type="number" class="form-control" id="price_per_seat" name="price_per_seat" min="0" step="0.01" required>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="luggage_space" class="form-label">Luggage Space</label>
                            <select class="form-select" id="luggage_space" name="luggage_space">
                                <option value="none">None</option>
                                <option value="small" selected>Small</option>
                                <option value="medium">Medium</option>
                                <option value="large">Large</option>
                            </select>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" id="smoking_allowed" name="smoking_allowed" value="1">
                                <label class="form-check-label" for="smoking_allowed">
                                    Smoking Allowed
                                </label>
                            </div>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" id="pets_allowed" name="pets_allowed" value="1">
                                <label class="form-check-label" for="pets_allowed">
                                    Pets Allowed
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                        <a href="transport.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-success">Post Listing</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>

document.getElementById('vehicle_capacity').addEventListener('input', function() {
    const capacity = parseInt(this.value) || 0;
    const availableSeats = document.getElementById('available_seats');
    availableSeats.setAttribute('max', capacity);
    if (parseInt(availableSeats.value) > capacity) {
        availableSeats.value = capacity;
    }
});
</script>

<?php include 'includes/footer.php'; ?>

