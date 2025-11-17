<?php
require_once 'config/config.php';
requireLogin();

$pageTitle = 'My Transport';
$currentUser = getCurrentUser();
$user_id = $_SESSION['user_id'];
$conn = getDBConnection();


$listings_query = "SELECT * FROM transport_listings WHERE driver_id = ? ORDER BY departure_date DESC, departure_time DESC";
$stmt = $conn->prepare($listings_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$listings_result = $stmt->get_result();


$bookings_query = "SELECT tb.*, tl.origin_location, tl.destination_location, tl.departure_date, tl.departure_time, u.full_name, u.username 
                   FROM transport_bookings tb 
                   JOIN transport_listings tl ON tb.listing_id = tl.listing_id 
                   JOIN users u ON tb.passenger_id = u.user_id 
                   WHERE tb.driver_id = ? 
                   ORDER BY tb.created_at DESC";
$stmt2 = $conn->prepare($bookings_query);
$stmt2->bind_param("i", $user_id);
$stmt2->execute();
$bookings_result = $stmt2->get_result();

include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h2><i class="bi bi-car-front"></i> My Transport Listings</h2>
    </div>
</div>


<?php if ($bookings_result && $bookings_result->num_rows > 0): ?>
<div class="card mb-4 shadow-sm">
    <div class="card-header bg-warning text-dark">
        <h5 class="mb-0"><i class="bi bi-exclamation-triangle"></i> Pending Bookings (<?php echo $bookings_result->num_rows; ?>)</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Route</th>
                        <th>Passenger</th>
                        <th>Departure</th>
                        <th>Seats</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($booking = $bookings_result->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($booking['origin_location']); ?></strong><br>
                                <small>→ <?php echo htmlspecialchars($booking['destination_location']); ?></small>
                            </td>
                            <td>
                                <a href="profile.php?id=<?php echo $booking['passenger_id']; ?>">
                                    <?php echo htmlspecialchars($booking['full_name']); ?>
                                </a>
                            </td>
                            <td>
                                <?php echo date('M d, Y', strtotime($booking['departure_date'])); ?><br>
                                <small><?php echo date('g:i A', strtotime($booking['departure_time'])); ?></small>
                            </td>
                            <td><?php echo $booking['seats_booked']; ?></td>
                            <td>$<?php echo number_format($booking['total_amount'], 2); ?></td>
                            <td>
                                <?php
                                $badge_class = [
                                    'pending' => 'warning',
                                    'confirmed' => 'success',
                                    'cancelled' => 'danger',
                                    'completed' => 'secondary'
                                ];
                                $status = $booking['status'];
                                ?>
                                <span class="badge bg-<?php echo $badge_class[$status] ?? 'secondary'; ?>">
                                    <?php echo ucfirst($status); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($booking['status'] == 'pending'): ?>
                                    <a href="process_booking.php?action=confirm&id=<?php echo $booking['booking_id']; ?>" 
                                       class="btn btn-sm btn-success" onclick="return confirm('Confirm this booking?')">Confirm</a>
                                    <a href="process_booking.php?action=cancel&id=<?php echo $booking['booking_id']; ?>" 
                                       class="btn btn-sm btn-danger" onclick="return confirm('Cancel this booking?')">Cancel</a>
                                <?php endif; ?>
                                <a href="booking_details.php?id=<?php echo $booking['booking_id']; ?>" class="btn btn-sm btn-primary">View</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>


<div class="card shadow-sm">
    <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-list"></i> My Ride Listings</h5>
        <a href="add_transport.php" class="btn btn-light btn-sm"><i class="bi bi-plus-circle"></i> Post New Listing</a>
    </div>
    <div class="card-body">
        <?php if ($listings_result && $listings_result->num_rows > 0): ?>
            <div class="row">
                <?php while ($listing = $listings_result->fetch_assoc()): ?>
                    <div class="col-md-6 mb-4">
                        <div class="card h-100 shadow-sm">
                            <div class="card-header bg-success text-white">
                                <h6 class="mb-0">
                                    <i class="bi bi-car-front"></i> <?php echo htmlspecialchars($listing['vehicle_type']); ?>
                                    <?php if ($listing['vehicle_model']): ?>
                                        - <?php echo htmlspecialchars($listing['vehicle_model']); ?>
                                    <?php endif; ?>
                                </h6>
                            </div>
                            <div class="card-body">
                                <p class="mb-2">
                                    <strong><i class="bi bi-geo-alt-fill text-danger"></i> From:</strong> <?php echo htmlspecialchars($listing['origin_location']); ?><br>
                                    <strong><i class="bi bi-geo-alt-fill text-success"></i> To:</strong> <?php echo htmlspecialchars($listing['destination_location']); ?>
                                </p>
                                <hr>
                                <p class="mb-1">
                                    <strong><i class="bi bi-calendar"></i> Date:</strong> <?php echo date('M d, Y', strtotime($listing['departure_date'])); ?><br>
                                    <strong><i class="bi bi-clock"></i> Time:</strong> <?php echo date('g:i A', strtotime($listing['departure_time'])); ?><br>
                                    <strong><i class="bi bi-people"></i> Seats:</strong> <?php echo $listing['available_seats']; ?> / <?php echo $listing['vehicle_capacity']; ?> available<br>
                                    <strong><i class="bi bi-currency-dollar"></i> Price:</strong> $<?php echo number_format($listing['price_per_seat'], 2); ?>/seat
                                </p>
                                <div class="mt-2">
                                    <span class="badge bg-<?php echo $listing['status'] == 'scheduled' ? 'success' : ($listing['status'] == 'in_progress' ? 'info' : 'secondary'); ?>">
                                        <?php echo ucfirst($listing['status']); ?>
                                    </span>
                                    <?php if ($listing['smoking_allowed']): ?>
                                        <span class="badge bg-warning">Smoking OK</span>
                                    <?php endif; ?>
                                    <?php if ($listing['pets_allowed']): ?>
                                        <span class="badge bg-info">Pets OK</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="card-footer">
                                <div class="btn-group w-100" role="group">
                                    <a href="transport_details.php?id=<?php echo $listing['listing_id']; ?>" class="btn btn-sm btn-success">View</a>
                                    <a href="edit_transport.php?id=<?php echo $listing['listing_id']; ?>" class="btn btn-sm btn-secondary">Edit</a>
                                    <a href="process_transport.php?action=delete&id=<?php echo $listing['listing_id']; ?>" 
                                       class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this listing?')">Delete</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> You haven't posted any transport listings yet. 
                <a href="add_transport.php" class="alert-link">Post your first listing!</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php 
closeDBConnection($conn);
include 'includes/footer.php'; 
?>

