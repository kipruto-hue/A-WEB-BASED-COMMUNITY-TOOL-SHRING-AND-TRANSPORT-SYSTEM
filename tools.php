<?php
require_once 'config/config.php';
$pageTitle = 'Browse Tools';
include 'includes/header.php';

$conn = getDBConnection();


$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$category = isset($_GET['category']) ? sanitizeInput($_GET['category']) : '';
$location = isset($_GET['location']) ? sanitizeInput($_GET['location']) : '';


$query = "SELECT t.*, u.full_name, u.city 
          FROM tools t 
          JOIN users u ON t.owner_id = u.user_id 
          WHERE t.availability_status = 'available'";

$params = [];
$types = '';

if (!empty($search)) {
    $query .= " AND (t.tool_name LIKE ? OR t.description LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'ss';
}

if (!empty($category)) {
    $query .= " AND t.category = ?";
    $params[] = $category;
    $types .= 's';
}

if (!empty($location)) {
    $query .= " AND (t.location LIKE ? OR u.city LIKE ?)";
    $location_param = "%$location%";
    $params[] = $location_param;
    $params[] = $location_param;
    $types .= 'ss';
}

$query .= " ORDER BY t.created_at DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();


$categories_query = "SELECT DISTINCT category FROM tools ORDER BY category";
$categories_result = $conn->query($categories_query);
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h2><i class="bi bi-tools"></i> Browse Tools</h2>
    </div>
</div>


<div class="card mb-4 shadow-sm">
    <div class="card-body">
        <form method="GET" action="">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="search" class="form-label">Search Tools</label>
                    <input type="text" class="form-control" id="search" name="search" 
                           placeholder="Search by name or description" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-3">
                    <label for="category" class="form-label">Category</label>
                    <select class="form-select" id="category" name="category">
                        <option value="">All Categories</option>
                        <?php if ($categories_result): ?>
                            <?php while ($cat = $categories_result->fetch_assoc()): ?>
                                <option value="<?php echo htmlspecialchars($cat['category']); ?>" 
                                        <?php echo $category == $cat['category'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['category']); ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="location" class="form-label">Location</label>
                    <input type="text" class="form-control" id="location" name="location" 
                           placeholder="City or location" value="<?php echo htmlspecialchars($location); ?>">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                </div>
            </div>
        </form>
    </div>
</div>


<?php if ($result && $result->num_rows > 0): ?>
    <div class="row">
        <?php while ($tool = $result->fetch_assoc()): ?>
            <div class="col-md-4 mb-4">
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
                                <i class="bi bi-person"></i> <?php echo htmlspecialchars($tool['full_name']); ?><br>
                                <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($tool['city'] ?: $tool['location']); ?><br>
                                <i class="bi bi-info-circle"></i> Condition: <?php echo ucfirst(str_replace('_', ' ', $tool['condition_status'])); ?>
                            </small>
                        </p>
                        <?php if (!empty($tool['description'])): ?>
                            <p class="card-text small"><?php echo htmlspecialchars(substr($tool['description'], 0, 100)); ?>...</p>
                        <?php endif; ?>
                        <div class="mt-2">
                            <?php if ($tool['daily_rate'] > 0): ?>
                                <span class="badge bg-primary fs-6">$<?php echo number_format($tool['daily_rate'], 2); ?>/day</span>
                            <?php else: ?>
                                <span class="badge bg-success fs-6">Free</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="card-footer">
                        <a href="tool_details.php?id=<?php echo $tool['tool_id']; ?>" class="btn btn-primary w-100">View Details</a>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i> No tools found matching your criteria. 
        <?php if (isLoggedIn()): ?>
            <a href="add_tool.php" class="alert-link">Be the first to add a tool!</a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if (isLoggedIn()): ?>
    <div class="text-center mt-4">
        <a href="add_tool.php" class="btn btn-success btn-lg">
            <i class="bi bi-plus-circle"></i> Add New Tool
        </a>
    </div>
<?php endif; ?>

<?php 
closeDBConnection($conn);
include 'includes/footer.php'; 
?>

