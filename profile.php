<?php
require_once 'config/config.php';
requireLogin();

$pageTitle = 'Profile';
$conn = getDBConnection();


$profile_id = isset($_GET['id']) ? intval($_GET['id']) : $_SESSION['user_id'];
$is_own_profile = $profile_id == $_SESSION['user_id'];


$user_query = "SELECT * FROM users WHERE user_id = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $profile_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    closeDBConnection($conn);
    redirect('dashboard.php');
}

$user = $result->fetch_assoc();


$tools_count = $conn->query("SELECT COUNT(*) as count FROM tools WHERE owner_id = $profile_id")->fetch_assoc()['count'];
$transport_count = $conn->query("SELECT COUNT(*) as count FROM transport_listings WHERE driver_id = $profile_id")->fetch_assoc()['count'];


$rating_query = "SELECT AVG(rating) as avg_rating, COUNT(*) as review_count FROM reviews WHERE reviewee_id = $profile_id";
$rating_result = $conn->query($rating_query);
$rating_data = $rating_result->fetch_assoc();
$avg_rating = round($rating_data['avg_rating'] ?? 0, 1);
$review_count = $rating_data['review_count'] ?? 0;


$reviews_query = "SELECT r.*, u.username, u.full_name FROM reviews r JOIN users u ON r.reviewer_id = u.user_id WHERE r.reviewee_id = $profile_id ORDER BY r.created_at DESC LIMIT 5";
$reviews_result = $conn->query($reviews_query);

closeDBConnection($conn);
include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card shadow-sm">
            <div class="card-body text-center">
                <?php if ($user['profile_image']): ?>
                    <img src="uploads/<?php echo htmlspecialchars($user['profile_image']); ?>" 
                         class="rounded-circle mb-3" style="width: 150px; height: 150px; object-fit: cover;" 
                         alt="Profile Picture">
                <?php else: ?>
                    <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center mx-auto mb-3" 
                         style="width: 150px; height: 150px;">
                        <i class="bi bi-person-circle text-white display-1"></i>
                    </div>
                <?php endif; ?>
                
                <h4><?php echo htmlspecialchars($user['full_name']); ?></h4>
                <p class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></p>
                
                <?php if ($avg_rating > 0): ?>
                    <div class="mb-3">
                        <div class="fs-4">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="bi bi-star<?php echo $i <= round($avg_rating) ? '-fill text-warning' : ''; ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <strong><?php echo $avg_rating; ?></strong> (<?php echo $review_count; ?> reviews)
                    </div>
                <?php else: ?>
                    <p class="text-muted">No reviews yet</p>
                <?php endif; ?>
                
                <?php if ($is_own_profile): ?>
                    <hr>
                    <div class="row text-center">
                        <div class="col-6">
                            <h5><?php echo $tools_count; ?></h5>
                            <small class="text-muted">Tools</small>
                        </div>
                        <div class="col-6">
                            <h5><?php echo $transport_count; ?></h5>
                            <small class="text-muted">Rides</small>
                        </div>
                    </div>
                    <hr>
                    <a href="edit_profile.php" class="btn btn-primary w-100">
                        <i class="bi bi-pencil"></i> Edit Profile
                    </a>
                <?php else: ?>
                    <hr>
                    <a href="messages.php?to=<?php echo $profile_id; ?>" class="btn btn-primary w-100">
                        <i class="bi bi-envelope"></i> Send Message
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-person"></i> Profile Information</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong><i class="bi bi-envelope"></i> Email:</strong><br>
                        <?php echo htmlspecialchars($user['email']); ?>
                    </div>
                    <?php if ($user['phone']): ?>
                        <div class="col-md-6">
                            <strong><i class="bi bi-telephone"></i> Phone:</strong><br>
                            <?php echo htmlspecialchars($user['phone']); ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <?php if ($user['city']): ?>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong><i class="bi bi-geo-alt"></i> City:</strong><br>
                            <?php echo htmlspecialchars($user['city']); ?>
                        </div>
                        <?php if ($user['postal_code']): ?>
                            <div class="col-md-6">
                                <strong><i class="bi bi-mailbox"></i> Postal Code:</strong><br>
                                <?php echo htmlspecialchars($user['postal_code']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($user['address']): ?>
                    <div class="mb-3">
                        <strong><i class="bi bi-house"></i> Address:</strong><br>
                        <?php echo nl2br(htmlspecialchars($user['address'])); ?>
                    </div>
                <?php endif; ?>
                
                <hr>
                
                <div class="row">
                    <div class="col-md-6">
                        <small class="text-muted">
                            <strong>Member Since:</strong> <?php echo date('F Y', strtotime($user['created_at'])); ?><br>
                            <strong>Status:</strong> 
                            <span class="badge bg-<?php echo $user['account_status'] == 'active' ? 'success' : ($user['account_status'] == 'suspended' ? 'warning' : 'danger'); ?>">
                                <?php echo ucfirst($user['account_status']); ?>
                            </span>
                        </small>
                    </div>
                    <div class="col-md-6">
                        <small class="text-muted">
                            <strong>Verification:</strong> 
                            <span class="badge bg-<?php echo $user['verification_status'] == 'verified' ? 'success' : 'warning'; ?>">
                                <?php echo ucfirst($user['verification_status']); ?>
                            </span>
                        </small>
                    </div>
                </div>
            </div>
        </div>
        
        
        <?php if ($reviews_result && $reviews_result->num_rows > 0): ?>
            <div class="card shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="bi bi-star"></i> Recent Reviews</h5>
                </div>
                <div class="card-body">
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
                    <?php if ($review_count > 5): ?>
                        <div class="text-center mt-3">
                            <a href="reviews.php?user_id=<?php echo $profile_id; ?>" class="btn btn-sm btn-outline-primary">View All Reviews</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

