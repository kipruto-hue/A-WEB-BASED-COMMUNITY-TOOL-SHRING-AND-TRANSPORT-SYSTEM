<?php
require_once 'config/config.php';

$pageTitle = 'Tool Details';
$conn = getDBConnection();


$tool_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($tool_id <= 0) {
    redirect('tools.php');
}


$tool_query = "SELECT t.*, u.user_id as owner_user_id, u.username, u.full_name, u.city, u.phone 
               FROM tools t 
               JOIN users u ON t.owner_id = u.user_id 
               WHERE t.tool_id = ?";
$stmt = $conn->prepare($tool_query);
$stmt->bind_param("i", $tool_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    closeDBConnection($conn);
    redirect('tools.php');
}

$tool = $result->fetch_assoc();


$can_borrow = isLoggedIn() && $_SESSION['user_id'] != $tool['owner_id'];
$is_owner = isLoggedIn() && $_SESSION['user_id'] == $tool['owner_id'];


$reviews_query = "SELECT r.*, u.username, u.full_name 
                  FROM reviews r 
                  JOIN users u ON r.reviewer_id = u.user_id 
                  WHERE r.review_type = 'tool' AND r.item_id = ? 
                  ORDER BY r.created_at DESC";
$stmt2 = $conn->prepare($reviews_query);
$stmt2->bind_param("i", $tool_id);
$stmt2->execute();
$reviews_result = $stmt2->get_result();

include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-8 mb-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <?php if ($tool['tool_image']): ?>
                    <img src="uploads/<?php echo htmlspecialchars($tool['tool_image']); ?>" 
                         class="img-fluid rounded mb-3" alt="<?php echo htmlspecialchars($tool['tool_name']); ?>">
                <?php else: ?>
                    <div class="bg-light d-flex align-items-center justify-content-center rounded mb-3" style="height: 400px;">
                        <i class="bi bi-tools display-1 text-muted"></i>
                    </div>
                <?php endif; ?>
                
                <h2><?php echo htmlspecialchars($tool['tool_name']); ?></h2>
                
                <div class="mb-3">
                    <span class="badge bg-primary fs-6"><?php echo htmlspecialchars($tool['category']); ?></span>
                    <span class="badge bg-<?php echo $tool['availability_status'] == 'available' ? 'success' : 'warning'; ?>">
                        <?php echo ucfirst($tool['availability_status']); ?>
                    </span>
                    <span class="badge bg-info">Condition: <?php echo ucfirst(str_replace('_', ' ', $tool['condition_status'])); ?></span>
                </div>
                
                <?php if (!empty($tool['description'])): ?>
                    <div class="mb-3">
                        <h5>Description</h5>
                        <p><?php echo nl2br(htmlspecialchars($tool['description'])); ?></p>
                    </div>
                <?php endif; ?>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong><i class="bi bi-geo-alt"></i> Location:</strong><br>
                        <?php echo htmlspecialchars($tool['location'] ?: $tool['city'] ?: 'Not specified'); ?>
                    </div>
                    <div class="col-md-6">
                        <strong><i class="bi bi-truck"></i> Pickup Method:</strong><br>
                        <?php echo ucfirst($tool['pickup_preference']); ?>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-4">
                        <strong><i class="bi bi-currency-dollar"></i> Daily Rate:</strong><br>
                        <?php if ($tool['daily_rate'] > 0): ?>
                            <span class="text-primary fs-5 fw-bold">$<?php echo number_format($tool['daily_rate'], 2); ?>/day</span>
                        <?php else: ?>
                            <span class="text-success fs-5 fw-bold">Free</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($tool['deposit_amount'] > 0): ?>
                    <div class="col-md-4">
                        <strong><i class="bi bi-shield-check"></i> Security Deposit:</strong><br>
                        <span class="text-warning fs-5">$<?php echo number_format($tool['deposit_amount'], 2); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <hr>
                
                <div class="mb-3">
                    <h5>Owner Information</h5>
                    <p>
                        <strong>Name:</strong> <?php echo htmlspecialchars($tool['full_name']); ?><br>
                        <strong>Username:</strong> <a href="profile.php?id=<?php echo $tool['owner_user_id']; ?>">@<?php echo htmlspecialchars($tool['username']); ?></a><br>
                        <?php if ($tool['city']): ?>
                            <strong>City:</strong> <?php echo htmlspecialchars($tool['city']); ?><br>
                        <?php endif; ?>
                    </p>
                    <?php if ($can_borrow): ?>
                        <a href="messages.php?to=<?php echo $tool['owner_user_id']; ?>&subject=Tool: <?php echo urlencode($tool['tool_name']); ?>" 
                           class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-envelope"></i> Contact Owner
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
                    <p class="text-muted">No reviews yet. Be the first to review this tool!</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <?php if ($is_owner): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-gear"></i> Owner Actions</h5>
                </div>
                <div class="card-body">
                    <a href="edit_tool.php?id=<?php echo $tool['tool_id']; ?>" class="btn btn-primary w-100 mb-2">
                        <i class="bi bi-pencil"></i> Edit Tool
                    </a>
                    <a href="my_tools.php" class="btn btn-secondary w-100">
                        <i class="bi bi-list"></i> Back to My Tools
                    </a>
                </div>
            </div>
        <?php elseif ($can_borrow && $tool['availability_status'] == 'available'): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-calendar-check"></i> Request to Borrow</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="process_borrowing.php">
                        <input type="hidden" name="tool_id" value="<?php echo $tool['tool_id']; ?>">
                        <input type="hidden" name="owner_id" value="<?php echo $tool['owner_user_id']; ?>">
                        
                        <div class="mb-3">
                            <label for="start_date" class="form-label">Start Date *</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" required min="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="end_date" class="form-label">End Date *</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" required min="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="pickup_method" class="form-label">Pickup Method *</label>
                            <select class="form-select" id="pickup_method" name="pickup_method" required>
                                <?php if ($tool['pickup_preference'] == 'both' || $tool['pickup_preference'] == 'pickup'): ?>
                                    <option value="pickup">Pickup</option>
                                <?php endif; ?>
                                <?php if ($tool['pickup_preference'] == 'both' || $tool['pickup_preference'] == 'delivery'): ?>
                                    <option value="delivery">Delivery</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="special_notes" class="form-label">Special Notes</label>
                            <textarea class="form-control" id="special_notes" name="special_notes" rows="3" placeholder="Any special requests or notes..."></textarea>
                        </div>
                        
                        <?php
                        
                        $days = 1; 
                        $estimated = $tool['daily_rate'] * $days + $tool['deposit_amount'];
                        ?>
                        <div class="alert alert-info">
                            <small>
                                <strong>Estimated Cost:</strong><br>
                                Rental: $<?php echo number_format($tool['daily_rate'] * $days, 2); ?><br>
                                <?php if ($tool['deposit_amount'] > 0): ?>
                                    Deposit: $<?php echo number_format($tool['deposit_amount'], 2); ?><br>
                                <?php endif; ?>
                                <strong>Total: $<?php echo number_format($estimated, 2); ?></strong>
                            </small>
                        </div>
                        
                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-check-circle"></i> Request to Borrow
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
                    <p>Please login to request borrowing this tool.</p>
                    <a href="auth/login.php" class="btn btn-primary">Login</a>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h6 class="mb-0"><i class="bi bi-info-circle"></i> Quick Info</h6>
            </div>
            <div class="card-body">
                <small class="text-muted">
                    <strong>Added:</strong> <?php echo date('M d, Y', strtotime($tool['created_at'])); ?><br>
                    <strong>Last Updated:</strong> <?php echo date('M d, Y', strtotime($tool['updated_at'])); ?>
                </small>
            </div>
        </div>
    </div>
</div>

<?php 
closeDBConnection($conn);
include 'includes/footer.php'; 
?>

