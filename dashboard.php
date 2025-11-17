<?php
require_once 'config/config.php';
requireLogin();

$pageTitle = 'Dashboard';
$currentUser = getCurrentUser();
$conn = getDBConnection();


$user_id = $_SESSION['user_id'];

$tools_owned = $conn->query("SELECT COUNT(*) as count FROM tools WHERE owner_id = $user_id")->fetch_assoc()['count'];

$tool_requests = $conn->query("SELECT COUNT(*) as count FROM tool_borrowings WHERE owner_id = $user_id AND status IN ('pending', 'approved', 'active')")->fetch_assoc()['count'];

$my_tool_borrowings = $conn->query("SELECT COUNT(*) as count FROM tool_borrowings WHERE borrower_id = $user_id AND status IN ('pending', 'approved', 'active')")->fetch_assoc()['count'];

$transport_listings = $conn->query("SELECT COUNT(*) as count FROM transport_listings WHERE driver_id = $user_id AND status IN ('scheduled', 'in_progress')")->fetch_assoc()['count'];

$transport_bookings = $conn->query("SELECT COUNT(*) as count FROM transport_bookings WHERE passenger_id = $user_id AND status IN ('pending', 'confirmed')")->fetch_assoc()['count'];

$unread_messages = $conn->query("SELECT COUNT(*) as count FROM messages WHERE receiver_id = $user_id AND is_read = 0")->fetch_assoc()['count'];

$notifications = $conn->query("SELECT * FROM notifications WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 5");

closeDBConnection($conn);

include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <h2 class="mb-4">Welcome, <?php echo htmlspecialchars($currentUser['full_name']); ?>!</h2>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card text-center shadow-sm">
            <div class="card-body">
                <i class="bi bi-tools display-4 text-primary mb-2"></i>
                <h3><?php echo $tools_owned; ?></h3>
                <p class="text-muted">Tools Listed</p>
                <a href="my_tools.php" class="btn btn-sm btn-primary">Manage</a>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card text-center shadow-sm">
            <div class="card-body">
                <i class="bi bi-inbox display-4 text-warning mb-2"></i>
                <h3><?php echo $tool_requests; ?></h3>
                <p class="text-muted">Tool Requests</p>
                <a href="my_tools.php" class="btn btn-sm btn-warning">View</a>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card text-center shadow-sm">
            <div class="card-body">
                <i class="bi bi-car-front display-4 text-success mb-2"></i>
                <h3><?php echo $transport_listings; ?></h3>
                <p class="text-muted">Active Rides</p>
                <a href="my_transport.php" class="btn btn-sm btn-success">Manage</a>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card text-center shadow-sm">
            <div class="card-body">
                <i class="bi bi-envelope display-4 text-info mb-2"></i>
                <h3><?php echo $unread_messages; ?></h3>
                <p class="text-muted">Unread Messages</p>
                <a href="messages.php" class="btn btn-sm btn-info">View</a>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-bell"></i> Recent Notifications</h5>
            </div>
            <div class="card-body">
                <?php if ($notifications && $notifications->num_rows > 0): ?>
                    <ul class="list-group list-group-flush">
                        <?php while ($notif = $notifications->fetch_assoc()): ?>
                            <li class="list-group-item <?php echo $notif['is_read'] ? '' : 'bg-light'; ?>">
                                <strong><?php echo htmlspecialchars($notif['title']); ?></strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars($notif['message']); ?></small><br>
                                <small class="text-muted"><?php echo date('M d, Y H:i', strtotime($notif['created_at'])); ?></small>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                <?php else: ?>
                    <p class="text-muted">No notifications</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="bi bi-lightning-charge"></i> Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="add_tool.php" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Add New Tool</a>
                    <a href="add_transport.php" class="btn btn-success"><i class="bi bi-plus-circle"></i> Post Transport Listing</a>
                    <a href="tools.php" class="btn btn-outline-primary"><i class="bi bi-search"></i> Browse Tools</a>
                    <a href="transport.php" class="btn btn-outline-success"><i class="bi bi-search"></i> Find Rides</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

