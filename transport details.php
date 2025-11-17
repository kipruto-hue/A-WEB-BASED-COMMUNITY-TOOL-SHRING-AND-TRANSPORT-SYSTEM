<?php
require_once 'config/config.php';

$pageTitle = 'Transport Details';
$conn = getDBConnection();


$listing_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($listing_id <= 0) {
    redirect('transport.php');
}


$listing_query = "SELECT tl.*, u.user_id as driver_user_id, u.username, u.full_name, u.city, u.phone 
                  FROM transport_listings tl 
                  JOIN users u ON tl.driver_id = u.user_id 
                  WHERE tl.listing_id = ?";
$stmt = $conn->prepare($listing_query);
$stmt->bind_param("i", $listing_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    closeDBConnection($conn);
    redirect('transport.php');
}

$listing = $result->fetch_assoc();


$can_book = isLoggedIn() && $_SESSION['user_id'] != $listing['driver_id'];
$is_driver = isLoggedIn() && $_SESSION['user_id'] == $listing['driver_id'];


$today = date('Y-m-d');
$departure_date = $listing['departure_date'];
$is_past = strtotime($departure_date) < strtotime($today);


$reviews_query = "SELECT r.*, u.username, u.full_name 
                  FROM reviews r 
                  JOIN users u ON r.reviewer_id = u.user_id 
                  WHERE r.review_type = 'transport' AND r.item_id = ? 
                  ORDER BY r.created_at DESC";
$stmt2 = $conn->prepare($reviews_query);
$stmt2->bind_param("i", $listing_id);
$stmt2->execute();
$reviews_result = $stmt2->get_result();

include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-8 mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-success text-white">
                <h3 class="mb-0">
                    <i class="bi bi-car-front"></i> <?php echo htmlspecialchars($listing['vehicle_type']); ?>
                    <?php if ($listing['vehicle_model']): ?>
                        - <?php echo htmlspecialchars($listing['vehicle_model']); ?>
                    <?php endif; ?>
                </h3>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <h5><i class="bi bi-geo-alt-fill text-danger"></i> From</h5>
                        <p class="fs-5"><strong><?php echo htmlspecialchars($listing['origin_location']); ?></strong></p>
                    </div>
                    <div class="col-md-6">
                        <h5><i class="bi bi-geo-alt-fill text-success"></i> To</h5>
                        <p class="fs-5"><strong><?php echo htmlspecialchars($listing['destination_location']); ?></strong></p>
                    </div>
                </div>
                
                <hr>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p>
                            <strong><i class="bi bi-calendar"></i> Departure Date:</strong><br>
                            <?php echo date('l, F d, Y', strtotime($listing['departure_date'])); ?>
                        </p>
                    </div>
                    <div class="col-md-6">
                        <p>
                            <strong><i class="bi bi-clock"></i> Departure Time:</strong><br>
                            <?php echo date('g:i A', strtotime($listing['departure_time'])); ?>
                        </p>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-4">
                        <strong><i class="bi bi-people"></i> Seats Available:</strong><br>
                        <span class="text-success fs-5 fw-bold"><?php echo $listing['available_seats']; ?> / <?php echo $listing['vehicle_capacity']; ?></span>
                    </div>
                    <div class="col-md-4">
                        <strong><i class="bi bi-currency-dollar"></i> Price Per Seat:</strong><br>
                        <span class="text-primary fs-5 fw-bold">$<?php echo number_format($listing['price_per_seat'], 2); ?></span>
                    </div>
                    <div class="col-md-4">
                        <strong><i class="bi bi-bag"></i> Luggage Space:</strong><br>
                        <span class="badge bg-info fs-6"><?php echo ucfirst($listing['luggage_space']); ?></span>
                    </div>
                </div>
                
                <?php if (!empty($listing['route_details'])): ?>
                    <div class="mb-3">
                        <h5>Route Details</h5>
                        <p><?php echo nl2br(htmlspecialchars($listing['route_details'])); ?></p>
                    </div>
                <?php endif; ?>
                
                <div class="mb-3">
                    <?php if ($listing['smoking_allowed']): ?>
                        <span class="badge bg-warning"><i class="bi bi-check-circle"></i> Smoking Allowed</span>
                    <?php endif; ?>
                    <?php if ($listing['pets_allowed']): ?>
                        <span class="badge bg-info"><i class="bi bi-check-circle"></i> Pets Allowed</span>
                    <?php endif; ?>
                    <span class="badge bg-<?php echo $listing['status'] == 'scheduled' ? 'success' : ($listing['status'] == 'in_progress' ? 'info' : 'secondary'); ?>">
                        Status: <?php echo ucfirst($listing['status']); ?>
                    </span>
                </div>
                
                <hr>
                
                <div class="mb-3">
                    <h5>Driver Information</h5>
                    <p>
                        <strong>Name:</strong> <?php echo htmlspecialchars($listing['full_name']); ?><br>
                        <strong>Username:</strong> <a href="profile.php?id=<?php echo $listing['driver_user_id']; ?>">@<?php echo htmlspecialchars($listing['username']); ?></a><br>
                        <?php if ($listing['city']): ?>
                            <strong>City:</strong> <?php echo htmlspecialchars($listing['city']); ?><br>
                        <?php endif; ?>
                    </p>
                    <?php if ($can_book): ?>
                        <a href="messages.php?to=<?php echo $listing['driver_user_id']; ?>&subject=Ride: <?php echo urlencode($listing['origin_location'] . ' to ' . $listing['destination_location']); ?>" 
                           class="btn btn-outline-success btn-sm">
                            <i class="bi bi-envelope"></i> Contact Driver
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
       
        <div class="card shadow-sm mt-4">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="bi bi-star"></i> Reviews</h5>
            </div>
            <div class="card-body">
                <?php if ($reviews_result && $reviews_result->num_rows > 0): ?>
                    <?php while ($review = $reviews_result->fetch_assoc()): ?>
                        <div class="border-bottom pb-3 mb-3">
                            <div class="d-flex justify-content-between">
                                <strong><?php echo htmlspecialchars($review['full_name']); ?></strong>
                                <div>
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="bi bi-star<?php echo $i <= $review['rating'] ? '-fill text-warning' : ''; ?>"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <p class="text-muted small mb-1"><?php echo date('M d, Y', strtotime($review['created_at'])); ?></p>
                            <?php if (!empty($review['review_text'])): ?>
                                <p class="mb-0"><?php echo nl2br(htmlspecialchars($review['review_text'])); ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-muted">No reviews yet. Be the first to review this ride!</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <?php if ($is_driver): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-gear"></i> Driver Actions</h5>
                </div>
                <div class="card-body">
                    <a href="edit_transport.php?id=<?php echo $listing['listing_id']; ?>" class="btn btn-success w-100 mb-2">
                        <i class="bi bi-pencil"></i> Edit Listing
                    </a>
                    <a href="my_transport.php" class="btn btn-secondary w-100">
                        <i class="bi bi-list"></i> Back to My Listings
                    </a>
                </div>
            </div>
        <?php elseif ($can_book && $listing['status'] == 'scheduled' && $listing['available_seats'] > 0 && !$is_past): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-calendar-check"></i> Book Seat</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="process_booking.php">
                        <input type="hidden" name="listing_id" value="<?php echo $listing['listing_id']; ?>">
                        <input type="hidden" name="driver_id" value="<?php echo $listing['driver_user_id']; ?>">
                        
                        <div class="mb-3">
                            <label for="seats_booked" class="form-label">Number of Seats *</label>
                            <input type="number" class="form-control" id="seats_booked" name="seats_booked" 
                                   min="1" max="<?php echo $listing['available_seats']; ?>" value="1" required>
                            <small class="text-muted">Available: <?php echo $listing['available_seats']; ?> seats</small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="pickup_location" class="form-label">Pickup Location</label>
                            <input type="text" class="form-control" id="pickup_location" name="pickup_location" 
                                   placeholder="Your pickup address">
                        </div>
                        
                        <div class="mb-3">
                            <label for="dropoff_location" class="form-label">Dropoff Location</label>
                            <input type="text" class="form-control" id="dropoff_location" name="dropoff_location" 
                                   placeholder="Your dropoff address">
                        </div>
                        
                        <div class="mb-3">
                            <label for="special_requests" class="form-label">Special Requests</label>
                            <textarea class="form-control" id="special_requests" name="special_requests" rows="3" 
                                      placeholder="Any special requests or notes..."></textarea>
                        </div>
                        
                        <div class="alert alert-info">
                            <small>
                                <strong>Estimated Cost:</strong><br>
                                Seats: <span id="seat_count">1</span> × $<?php echo number_format($listing['price_per_seat'], 2); ?><br>
                                <strong>Total: $<span id="total_cost"><?php echo number_format($listing['price_per_seat'], 2); ?></span></strong>
                            </small>
                        </div>
                        
                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-check-circle"></i> Book Seat(s)
                        </button>
                    </form>
                </div>
            </div>
        <?php elseif (!isLoggedIn()): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0"><i class="bi bi-exclamation-triangle"></i> Login Required</h5>
                </div>
                <div class="card-body text-center">
                    <p>Please login to book this ride.</p>
                    <a href="auth/login.php" class="btn btn-success">Login</a>
                </div>
            </div>
        <?php elseif ($is_past): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0"><i class="bi bi-info-circle"></i> Past Ride</h5>
                </div>
                <div class="card-body text-center">
                    <p class="text-muted">This ride has already departed.</p>
                </div>
            </div>
        <?php elseif ($listing['available_seats'] <= 0): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-danger text-white">
                    <h5 class="mb-0"><i class="bi bi-x-circle"></i> Fully Booked</h5>
                </div>
                <div class="card-body text-center">
                    <p>Sorry, this ride is fully booked.</p>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h6 class="mb-0"><i class="bi bi-info-circle"></i> Quick Info</h6>
            </div>
            <div class="card-body">
                <small class="text-muted">
                    <strong>Posted:</strong> <?php echo date('M d, Y', strtotime($listing['created_at'])); ?><br>
                    <strong>Vehicle Capacity:</strong> <?php echo $listing['vehicle_capacity']; ?> seats
                </small>
            </div>
        </div>
    </div>
</div>

<script>

document.getElementById('seats_booked').addEventListener('input', function() {
    const seats = parseInt(this.value) || 1;
    const pricePerSeat = <?php echo $listing['price_per_seat']; ?>;
    const total = seats * pricePerSeat;
    
    document.getElementById('seat_count').textContent = seats;
    document.getElementById('total_cost').textContent = total.toFixed(2);
});
</script>

<?php 
closeDBConnection($conn);
include 'includes/footer.php'; 
?>

