<?php
require_once 'config/config.php';
requireLogin();

$pageTitle = 'My Tools';
$currentUser = getCurrentUser();
$user_id = $_SESSION['user_id'];
$conn = getDBConnection();


$tools_query = "SELECT * FROM tools WHERE owner_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($tools_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$tools_result = $stmt->get_result();

$requests_query = "SELECT tb.*, t.tool_name, u.full_name, u.username 
                   FROM tool_borrowings tb 
                   JOIN tools t ON tb.tool_id = t.tool_id 
                   JOIN users u ON tb.borrower_id = u.user_id 
                   WHERE tb.owner_id = ? 
                   ORDER BY tb.created_at DESC";
$stmt2 = $conn->prepare($requests_query);
$stmt2->bind_param("i", $user_id);
$stmt2->execute();
$requests_result = $stmt2->get_result();

include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h2><i class="bi bi-tools"></i> My Tools</h2>
    </div>
</div>


<?php if ($requests_result && $requests_result->num_rows > 0): ?>
<div class="card mb-4 shadow-sm">
    <div class="card-header bg-warning text-dark">
        <h5 class="mb-0"><i class="bi bi-exclamation-triangle"></i> Pending Borrowing Requests (<?php echo $requests_result->num_rows; ?>)</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Tool</th>
                        <th>Requested By</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($request = $requests_result->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($request['tool_name']); ?></strong></td>
                            <td>
                                <a href="profile.php?id=<?php echo $request['borrower_id']; ?>">
                                    <?php echo htmlspecialchars($request['full_name']); ?>
                                </a>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($request['start_date'])); ?></td>
                            <td><?php echo date('M d, Y', strtotime($request['end_date'])); ?></td>
                            <td>$<?php echo number_format($request['total_amount'], 2); ?></td>
                            <td>
                                <?php
                                $badge_class = [
                                    'pending' => 'warning',
                                    'approved' => 'success',
                                    'rejected' => 'danger',
                                    'active' => 'info',
                                    'completed' => 'secondary',
                                    'cancelled' => 'dark'
                                ];
                                $status = $request['status'];
                                ?>
                                <span class="badge bg-<?php echo $badge_class[$status] ?? 'secondary'; ?>">
                                    <?php echo ucfirst($status); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($request['status'] == 'pending'): ?>
                                    <a href="process_borrowing.php?action=approve&id=<?php echo $request['borrowing_id']; ?>" 
                                       class="btn btn-sm btn-success" onclick="return confirm('Approve this request?')">Approve</a>
                                    <a href="process_borrowing.php?action=reject&id=<?php echo $request['borrowing_id']; ?>" 
                                       class="btn btn-sm btn-danger" onclick="return confirm('Reject this request?')">Reject</a>
                                <?php endif; ?>
                                <a href="borrowing_details.php?id=<?php echo $request['borrowing_id']; ?>" class="btn btn-sm btn-primary">View</a>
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
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-list"></i> My Tool Listings</h5>
        <a href="add_tool.php" class="btn btn-light btn-sm"><i class="bi bi-plus-circle"></i> Add New Tool</a>
    </div>
    <div class="card-body">
        <?php if ($tools_result && $tools_result->num_rows > 0): ?>
            <div class="row">
                <?php while ($tool = $tools_result->fetch_assoc()): ?>
                    <div class="col-md-6 mb-4">
                        <div class="card h-100 shadow-sm">
                            <?php if ($tool['tool_image']): ?>
                                <img src="uploads/<?php echo htmlspecialchars($tool['tool_image']); ?>" 
                                     class="card-img-top" alt="<?php echo htmlspecialchars($tool['tool_name']); ?>" 
                                     style="height: 200px; object-fit: cover;">
                            <?php else: ?>
                                <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                                    <i class="bi bi-tools display-4 text-muted"></i>
                                </div>
                            <?php endif; ?>
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($tool['tool_name']); ?></h5>
                                <p class="card-text">
                                    <small class="text-muted">
                                        <i class="bi bi-tag"></i> <?php echo htmlspecialchars($tool['category']); ?><br>
                                        <i class="bi bi-info-circle"></i> Condition: <?php echo ucfirst(str_replace('_', ' ', $tool['condition_status'])); ?><br>
                                        <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($tool['location'] ?: 'Not specified'); ?><br>
                                        Status: 
                                        <span class="badge bg-<?php echo $tool['availability_status'] == 'available' ? 'success' : ($tool['availability_status'] == 'borrowed' ? 'warning' : 'secondary'); ?>">
                                            <?php echo ucfirst($tool['availability_status']); ?>
                                        </span>
                                    </small>
                                </p>
                                <?php if ($tool['daily_rate'] > 0): ?>
                                    <p class="text-primary fw-bold">$<?php echo number_format($tool['daily_rate'], 2); ?>/day</p>
                                <?php else: ?>
                                    <p class="text-success fw-bold">Free</p>
                                <?php endif; ?>
                            </div>
                            <div class="card-footer">
                                <div class="btn-group w-100" role="group">
                                    <a href="tool_details.php?id=<?php echo $tool['tool_id']; ?>" class="btn btn-sm btn-primary">View</a>
                                    <a href="edit_tool.php?id=<?php echo $tool['tool_id']; ?>" class="btn btn-sm btn-secondary">Edit</a>
                                    <a href="process_tool.php?action=delete&id=<?php echo $tool['tool_id']; ?>" 
                                       class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this tool?')">Delete</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> You haven't added any tools yet. 
                <a href="add_tool.php" class="alert-link">Add your first tool!</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php 
closeDBConnection($conn);
include 'includes/footer.php'; 
?>

