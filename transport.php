<?php
require_once 'config/config.php';
$pageTitle = 'Find Transport';
include 'includes/header.php';

$conn = getDBConnection();


$origin = isset($_GET['origin']) ? sanitizeInput($_GET['origin']) : '';
$destination = isset($_GET['destination']) ? sanitizeInput($_GET['destination']) : '';
$date = isset($_GET['date']) ? sanitizeInput($_GET['date']) : '';


$query = "SELECT tl.*, u.full_name, u.city 
          FROM transport_listings tl 
          JOIN users u ON tl.driver_id = u.user_id 
          WHERE tl.status = 'scheduled' AND tl.departure_date >= CURDATE()";

$params = [];
$types = '';

if (!empty($origin)) {
    $query .= " AND tl.origin_location LIKE ?";
    $origin_param = "%$origin%";
    $params[] = $origin_param;
    $types .= 's';
}

if (!empty($destination)) {
    $query .= " AND tl.destination_location LIKE ?";
    $destination_param = "%$destination%";
    $params[] = $destination_param;
    $types .= 's';
}

if (!empty($date)) {
    $query .= " AND tl.departure_date = ?";
    $params[] = $date;
    $types .= 's';
}

$query .= " ORDER BY tl.departure_date ASC, tl.departure_time ASC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h2><i class="bi bi-car-front"></i> Find Transport</h2>
    </div>
</div>


<div class="card mb-4 shadow-sm">
    <div class="card-body">
        <form method="GET" action="">
            <div class="row g-3">
                <div class="col-md-3">
                    <label for="origin" class="form-label">From</label>
                    <input type="text" class="form-control" id="origin" name="origin" 
                           placeholder="Origin location" value="<?php echo htmlspecialchars($origin); ?>">
                </div>
                <div class="col-md-3">
                    <label for="destination" class="form-label">To</label>
                    <input type="text" class="form-control" id="destination" name="destination" 
                           placeholder="Destination location" value="<?php echo htmlspecialchars($destination); ?>">
                </div>
                <div class="col-md-3">
                    <label for="date" class="form-label">Departure Date</label>
                    <input type="date" class="form-control" id="date" name="date" 
                           value="<?php echo htmlspecialchars($date); ?>">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-success w-100">Search Rides</button>
                </div>
            </div>
        </form>
    </div>
</div>


<?php if ($result && $result->num_rows > 0): ?>
    <div class="row">
        <?php while ($listing = $result->fetch_assoc()): ?>
            <div class="col-md-6 mb-4">
                <div class="card h-100 shadow-sm">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-car-front"></i> <?php echo htmlspecialchars($listing['vehicle_type']); ?>
                            <?php if ($listing['vehicle_model']): ?>
                                - <?php echo htmlspecialchars($listing['vehicle_model']); ?>
                            <?php endif; ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row mb-2">
                            <div class="col-md-6">
                                <strong><i class="bi bi-geo-alt-fill text-danger"></i> From:</strong><br>
                                <?php echo htmlspecialchars($listing['origin_location']); ?>
                            </div>
                            <div class="col-md-6">
                                <strong><i class="bi bi-geo-alt-fill text-success"></i> To:</strong><br>
                                <?php echo htmlspecialchars($listing['destination_location']); ?>
                            </div>
                        </div>
                        <hr>
                        <p class="mb-1">
                            <strong><i class="bi bi-calendar"></i> Date:</strong> 
                            <?php echo date('F d, Y', strtotime($listing['departure_date'])); ?>
                        </p>
                        <p class="mb-1">
                            <strong><i class="bi bi-clock"></i> Time:</strong> 
                            <?php echo date('g:i A', strtotime($listing['departure_time'])); ?>
                        </p>
                        <p class="mb-1">
                            <strong><i class="bi bi-people"></i> Seats Available:</strong> 
                            <?php echo $listing['available_seats']; ?> / <?php echo $listing['vehicle_capacity']; ?>
                        </p>
                        <p class="mb-1">
                            <strong><i class="bi bi-person"></i> Driver:</strong> 
                            <?php echo htmlspecialchars($listing['full_name']); ?>
                        </p>
                        <?php if ($listing['route_details']): ?>
                            <p class="mb-1">
                                <strong><i class="bi bi-map"></i> Route:</strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars($listing['route_details']); ?></small>
                            </p>
                        <?php endif; ?>
                        <div class="mt-3">
                            <span class="badge bg-success fs-5">$<?php echo number_format($listing['price_per_seat'], 2); ?>/seat</span>
                        </div>
                        <?php if ($listing['luggage_space'] != 'none'): ?>
                            <small class="text-muted">
                                <i class="bi bi-bag"></i> Luggage: <?php echo ucfirst($listing['luggage_space']); ?>
                            </small>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer">
                        <a href="transport_details.php?id=<?php echo $listing['listing_id']; ?>" class="btn btn-success w-100">View Details & Book</a>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i> No transport listings found matching your criteria.
        <?php if (isLoggedIn()): ?>
            <a href="add_transport.php" class="alert-link">Post a ride listing!</a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if (isLoggedIn()): ?>
    <div class="text-center mt-4">
        <a href="add_transport.php" class="btn btn-success btn-lg">
            <i class="bi bi-plus-circle"></i> Post Transport Listing
        </a>
    </div>
<?php endif; ?>

<?php 
closeDBConnection($conn);
include 'includes/footer.php'; 
?>

