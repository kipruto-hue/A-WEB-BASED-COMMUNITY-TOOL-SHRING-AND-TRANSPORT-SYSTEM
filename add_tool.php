<?php
require_once 'config/config.php';
requireLogin();

$pageTitle = 'Add Tool';
$error = '';
$success = '';
$conn = getDBConnection();


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tool_name = sanitizeInput($_POST['tool_name'] ?? '');
    $category = sanitizeInput($_POST['category'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $condition_status = sanitizeInput($_POST['condition_status'] ?? 'good');
    $daily_rate = floatval($_POST['daily_rate'] ?? 0);
    $deposit_amount = floatval($_POST['deposit_amount'] ?? 0);
    $location = sanitizeInput($_POST['location'] ?? '');
    $pickup_preference = sanitizeInput($_POST['pickup_preference'] ?? 'both');
    $owner_id = $_SESSION['user_id'];
    
    
    if (empty($tool_name) || empty($category)) {
        $error = 'Tool name and category are required.';
    } else {
        $tool_image = '';
        
    
        if (isset($_FILES['tool_image']) && $_FILES['tool_image']['error'] === UPLOAD_ERR_OK) {
            $upload_result = uploadImage($_FILES['tool_image'], 'tool');
            if ($upload_result['success']) {
                $tool_image = $upload_result['filename'];
            } else {
                $error = $upload_result['error'];
            }
        }
        
        if (empty($error)) {
            
            $stmt = $conn->prepare("INSERT INTO tools (owner_id, tool_name, category, description, tool_image, condition_status, daily_rate, deposit_amount, location, pickup_preference) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssssddss", $owner_id, $tool_name, $category, $description, $tool_image, $condition_status, $daily_rate, $deposit_amount, $location, $pickup_preference);
            
            if ($stmt->execute()) {
                $success = 'Tool added successfully!';
                
                header("refresh:2;url=my_tools.php");
            } else {
                $error = 'Failed to add tool. Please try again.';
            }
        }
    }
}


$categories_query = "SELECT DISTINCT category FROM tools ORDER BY category";
$categories_result = $conn->query($categories_query);
$categories = [];
if ($categories_result) {
    while ($row = $categories_result->fetch_assoc()) {
        $categories[] = $row['category'];
    }
}

closeDBConnection($conn);
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h3 class="mb-0"><i class="bi bi-plus-circle"></i> Add New Tool</h3>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="tool_name" class="form-label">Tool Name *</label>
                            <input type="text" class="form-control" id="tool_name" name="tool_name" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="category" class="form-label">Category *</label>
                            <input type="text" class="form-control" id="category" name="category" list="categories" required>
                            <datalist id="categories">
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat); ?>">
                                <?php endforeach; ?>
                                <option value="Power Tools">
                                <option value="Hand Tools">
                                <option value="Garden Tools">
                                <option value="Construction">
                                <option value="Automotive">
                                <option value="Electronics">
                                <option value="Kitchen">
                                <option value="Sports Equipment">
                                <option value="Other">
                            </datalist>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4" placeholder="Describe the tool, its condition, and any special notes..."></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="condition_status" class="form-label">Condition *</label>
                            <select class="form-select" id="condition_status" name="condition_status" required>
                                <option value="excellent">Excellent</option>
                                <option value="good" selected>Good</option>
                                <option value="fair">Fair</option>
                                <option value="needs_repair">Needs Repair</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="location" class="form-label">Location</label>
                            <input type="text" class="form-control" id="location" name="location" placeholder="City or area">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="daily_rate" class="form-label">Daily Rate ($)</label>
                            <input type="number" class="form-control" id="daily_rate" name="daily_rate" min="0" step="0.01" value="0" placeholder="0 = Free">
                            <small class="text-muted">Enter 0 for free sharing</small>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="deposit_amount" class="form-label">Security Deposit ($)</label>
                            <input type="number" class="form-control" id="deposit_amount" name="deposit_amount" min="0" step="0.01" value="0">
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="pickup_preference" class="form-label">Pickup Method</label>
                            <select class="form-select" id="pickup_preference" name="pickup_preference">
                                <option value="both" selected>Both (Pickup & Delivery)</option>
                                <option value="pickup">Pickup Only</option>
                                <option value="delivery">Delivery Only</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="tool_image" class="form-label">Tool Image</label>
                        <input type="file" class="form-control" id="tool_image" name="tool_image" accept="image/*">
                        <small class="text-muted">Max file size: 5MB. Supported formats: JPG, PNG, GIF</small>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="tools.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">Add Tool</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

