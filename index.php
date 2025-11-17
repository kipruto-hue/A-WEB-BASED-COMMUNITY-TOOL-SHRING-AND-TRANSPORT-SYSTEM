<?php
require_once 'config/config.php';
$pageTitle = 'Home';
include 'includes/header.php';
?>

<div class="hero-section bg-primary text-white text-center py-5 mb-5 rounded">
    <div class="container">
        <h1 class="display-4 mb-3">Welcome to Community Sharing Platform</h1>
        <p class="lead mb-4">Share tools and transportation with your neighbors. Build a stronger community together.</p>
        <?php if (!isLoggedIn()): ?>
            <a href="auth/register.php" class="btn btn-light btn-lg me-2">Get Started</a>
            <a href="auth/login.php" class="btn btn-outline-light btn-lg">Login</a>
        <?php endif; ?>
    </div>
</div>

<div class="row mb-5">
    <div class="col-md-6 mb-4">
        <div class="card h-100 shadow-sm">
            <div class="card-body text-center">
                <i class="bi bi-tools display-1 text-primary mb-3"></i>
                <h3 class="card-title">Tool Sharing</h3>
                <p class="card-text">Borrow or lend tools with your community members. Save money and reduce waste by sharing resources.</p>
                <a href="tools.php" class="btn btn-primary">Browse Tools</a>
            </div>
        </div>
    </div>
    <div class="col-md-6 mb-4">
        <div class="card h-100 shadow-sm">
            <div class="card-body text-center">
                <i class="bi bi-car-front display-1 text-success mb-3"></i>
                <h3 class="card-title">Transport Sharing</h3>
                <p class="card-text">Share rides and reduce carbon footprint. Connect with drivers going your way or offer a ride to others.</p>
                <a href="transport.php" class="btn btn-success">Find Rides</a>
            </div>
        </div>
    </div>
</div>

<?php
$conn = getDBConnection();


$tools_query = "SELECT t.*, u.full_name, u.city 
                FROM tools t 
                JOIN users u ON t.owner_id = u.user_id 
                WHERE t.availability_status = 'available' 
                ORDER BY t.created_at DESC 
                LIMIT 6";
$tools_result = $conn->query($tools_query);


$transport_query = "SELECT tl.*, u.full_name 
                    FROM transport_listings tl 
                    JOIN users u ON tl.driver_id = u.user_id 
                    WHERE tl.status = 'scheduled' 
                    AND tl.departure_date >= CURDATE() 
                    ORDER BY tl.departure_date ASC 
                    LIMIT 6";
$transport_result = $conn->query($transport_query);

closeDBConnection($conn);
?>

<?php if ($tools_result && $tools_result->num_rows > 0): ?>
<div class="mb-5">
    <h2 class="mb-4"><i class="bi bi-tools"></i> Featured Tools</h2>
    <div class="row">
        <?php while ($tool = $tools_result->fetch_assoc()): ?>
        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <?php if ($tool['tool_image']): ?>
                    <img src="uploads/<?php echo htmlspecialchars($tool['tool_image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($tool['tool_name']); ?>" style="height: 200px; object-fit: cover;">
                <?php else: ?>
                    <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                        <i class="bi bi-tools display-4 text-muted"></i>
                    </div>
                <?php endif; ?>
                <div class="card-body">
                    <h5 class="card-title"><?php echo htmlspecialchars($tool['tool_name']); ?></h5>
                    <p class="card-text text-muted small">
                        <i class="bi bi-person"></i> <?php echo htmlspecialchars($tool['full_name']); ?><br>
                        <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($tool['city'] ?: $tool['location']); ?><br>
                        <i class="bi bi-tag"></i> <?php echo htmlspecialchars($tool['category']); ?>
                    </p>
                    <?php if ($tool['daily_rate'] > 0): ?>
                        <p class="text-primary fw-bold">$<?php echo number_format($tool['daily_rate'], 2); ?>/day</p>
                    <?php else: ?>
                        <p class="text-success fw-bold">Free</p>
                    <?php endif; ?>
                </div>
                <div class="card-footer">
                    <a href="tool_details.php?id=<?php echo $tool['tool_id']; ?>" class="btn btn-sm btn-primary w-100">View Details</a>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</div>
<?php endif; ?>

<?php if ($transport_result && $transport_result->num_rows > 0): ?>
<div class="mb-5">
    <h2 class="mb-4"><i class="bi bi-car-front"></i> Upcoming Rides</h2>
    <div class="row">
        <?php while ($ride = $transport_result->fetch_assoc()): ?>
        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="card-title">
                        <i class="bi bi-car-front"></i> <?php echo htmlspecialchars($ride['vehicle_type']); ?>
                    </h5>
                    <p class="card-text">
                        <strong>From:</strong> <?php echo htmlspecialchars($ride['origin_location']); ?><br>
                        <strong>To:</strong> <?php echo htmlspecialchars($ride['destination_location']); ?><br>
                        <strong>Date:</strong> <?php echo date('M d, Y', strtotime($ride['departure_date'])); ?><br>
                        <strong>Time:</strong> <?php echo date('g:i A', strtotime($ride['departure_time'])); ?><br>
                        <strong>Seats Available:</strong> <?php echo $ride['available_seats']; ?><br>
                        <strong>Driver:</strong> <?php echo htmlspecialchars($ride['full_name']); ?>
                    </p>
                    <p class="text-success fw-bold">$<?php echo number_format($ride['price_per_seat'], 2); ?>/seat</p>
                </div>
                <div class="card-footer">
                    <a href="transport_details.php?id=<?php echo $ride['listing_id']; ?>" class="btn btn-sm btn-success w-100">View Details</a>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

