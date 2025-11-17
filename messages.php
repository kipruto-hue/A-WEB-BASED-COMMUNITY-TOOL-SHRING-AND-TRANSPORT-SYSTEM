<?php
require_once 'config/config.php';
requireLogin();

$pageTitle = 'Messages';
$conn = getDBConnection();
$user_id = $_SESSION['user_id'];


$conversation_id = isset($_GET['conversation']) ? intval($_GET['conversation']) : 0;
$recipient_id = isset($_GET['to']) ? intval($_GET['to']) : 0;
$subject = isset($_GET['subject']) ? sanitizeInput($_GET['subject']) : '';


if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_message'])) {
    $receiver_id = intval($_POST['receiver_id'] ?? 0);
    $message_subject = sanitizeInput($_POST['subject'] ?? '');
    $message_body = sanitizeInput($_POST['message_body'] ?? '');
    $related_type = sanitizeInput($_POST['related_type'] ?? 'general');
    $related_id = isset($_POST['related_id']) ? intval($_POST['related_id']) : null;
    
    if (empty($message_body) || $receiver_id <= 0) {
        $_SESSION['error'] = 'Please fill in all required fields.';
    } else {
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, subject, message_body, related_type, related_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iisssi", $user_id, $receiver_id, $message_subject, $message_body, $related_type, $related_id);
        
        if ($stmt->execute()) {
           
            $notification_stmt = $conn->prepare("INSERT INTO notifications (user_id, notification_type, title, message, related_type, related_id) VALUES (?, 'message', 'New Message', ?, 'message', ?)");
            $message_title = "New message from " . getCurrentUser()['full_name'];
            $notification_stmt->bind_param("isi", $receiver_id, $message_title, $stmt->insert_id);
            $notification_stmt->execute();
            
            
            $_SESSION['success'] = 'Message sent successfully!';
            redirect('messages.php?conversation=' . $receiver_id);
        } else {
            $_SESSION['error'] = 'Failed to send message.';
        }
    }
}


if (isset($_GET['read']) && $conversation_id > 0) {
    $read_stmt = $conn->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ? AND is_read = 0");
    $read_stmt->bind_param("ii", $user_id, $conversation_id);
    $read_stmt->execute();
}


$conversations_query = "SELECT DISTINCT 
    CASE 
        WHEN sender_id = ? THEN receiver_id 
        ELSE sender_id 
    END as other_user_id,
    u.username, u.full_name, u.profile_image,
    (SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND sender_id = other_user_id AND is_read = 0) as unread_count,
    (SELECT message_body FROM messages WHERE (sender_id = ? AND receiver_id = other_user_id) OR (sender_id = other_user_id AND receiver_id = ?) ORDER BY created_at DESC LIMIT 1) as last_message,
    (SELECT created_at FROM messages WHERE (sender_id = ? AND receiver_id = other_user_id) OR (sender_id = other_user_id AND receiver_id = ?) ORDER BY created_at DESC LIMIT 1) as last_message_time
    FROM messages m
    JOIN users u ON (CASE WHEN m.sender_id = ? THEN m.receiver_id ELSE m.sender_id END) = u.user_id
    WHERE sender_id = ? OR receiver_id = ?
    ORDER BY last_message_time DESC";
    
$conversations_stmt = $conn->prepare($conversations_query);
$conversations_stmt->bind_param("iiiiiiii", $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id);
$conversations_stmt->execute();
$conversations_result = $conversations_stmt->get_result();


$messages_result = null;
$recipient_info = null;
if ($conversation_id > 0 || $recipient_id > 0) {
    $other_id = $conversation_id > 0 ? $conversation_id : $recipient_id;
    
    
    $recipient_query = "SELECT * FROM users WHERE user_id = ?";
    $recipient_stmt = $conn->prepare($recipient_query);
    $recipient_stmt->bind_param("i", $other_id);
    $recipient_stmt->execute();
    $recipient_result = $recipient_stmt->get_result();
    $recipient_info = $recipient_result->fetch_assoc();
    
    if ($recipient_info) {
       
        $messages_query = "SELECT m.*, 
            sender.username as sender_username, sender.full_name as sender_name,
            receiver.username as receiver_username, receiver.full_name as receiver_name
            FROM messages m
            JOIN users sender ON m.sender_id = sender.user_id
            JOIN users receiver ON m.receiver_id = receiver.user_id
            WHERE (m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?)
            ORDER BY m.created_at ASC";
        $messages_stmt = $conn->prepare($messages_query);
        $messages_stmt->bind_param("iiii", $user_id, $other_id, $other_id, $user_id);
        $messages_stmt->execute();
        $messages_result = $messages_stmt->get_result();
        
        
        $read_stmt = $conn->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ? AND is_read = 0");
        $read_stmt->bind_param("ii", $user_id, $other_id);
        $read_stmt->execute();
    }
}

closeDBConnection($conn);
include 'includes/header.php';
?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
<?php endif; ?>
<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-envelope"></i> Conversations</h5>
                <a href="messages.php" class="btn btn-light btn-sm">New</a>
            </div>
            <div class="card-body p-0" style="max-height: 600px; overflow-y: auto;">
                <?php if ($conversations_result && $conversations_result->num_rows > 0): ?>
                    <?php while ($conv = $conversations_result->fetch_assoc()): ?>
                        <a href="messages.php?conversation=<?php echo $conv['other_user_id']; ?>" 
                           class="list-group-item list-group-item-action <?php echo ($conversation_id == $conv['other_user_id'] || $recipient_id == $conv['other_user_id']) ? 'active' : ''; ?>">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1"><?php echo htmlspecialchars($conv['full_name']); ?></h6>
                                <?php if ($conv['unread_count'] > 0): ?>
                                    <span class="badge bg-danger rounded-pill"><?php echo $conv['unread_count']; ?></span>
                                <?php endif; ?>
                            </div>
                            <p class="mb-1 small text-muted"><?php echo htmlspecialchars(substr($conv['last_message'] ?? '', 0, 50)); ?>...</p>
                            <small><?php echo $conv['last_message_time'] ? date('M d, g:i A', strtotime($conv['last_message_time'])) : ''; ?></small>
                        </a>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="p-3 text-center text-muted">
                        <i class="bi bi-inbox display-4"></i>
                        <p class="mt-2">No conversations yet</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <?php if ($recipient_info): ?>
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="bi bi-person"></i> Conversation with <?php echo htmlspecialchars($recipient_info['full_name']); ?>
                    </h5>
                </div>
                <div class="card-body p-0" style="height: 400px; overflow-y: auto;">
                    <?php if ($messages_result && $messages_result->num_rows > 0): ?>
                        <div class="p-3">
                            <?php while ($msg = $messages_result->fetch_assoc()): ?>
                                <div class="mb-3 <?php echo $msg['sender_id'] == $user_id ? 'text-end' : ''; ?>">
                                    <div class="d-inline-block bg-<?php echo $msg['sender_id'] == $user_id ? 'primary' : 'light'; ?> text-<?php echo $msg['sender_id'] == $user_id ? 'white' : 'dark'; ?> rounded p-3" style="max-width: 70%;">
                                        <div class="small mb-1">
                                            <strong><?php echo htmlspecialchars($msg['sender_name']); ?></strong>
                                            <?php if ($msg['subject']): ?>
                                                - <em><?php echo htmlspecialchars($msg['subject']); ?></em>
                                            <?php endif; ?>
                                        </div>
                                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($msg['message_body'])); ?></p>
                                        <small class="d-block mt-2 opacity-75"><?php echo date('M d, g:i A', strtotime($msg['created_at'])); ?></small>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="p-3 text-center text-muted">
                            <p>No messages yet. Start the conversation!</p>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="card-footer">
                    <form method="POST" action="">
                        <input type="hidden" name="receiver_id" value="<?php echo $recipient_info['user_id']; ?>">
                        <input type="hidden" name="related_type" value="general">
                        <div class="mb-2">
                            <input type="text" class="form-control" name="subject" placeholder="Subject (optional)" value="<?php echo htmlspecialchars($subject); ?>">
                        </div>
                        <div class="input-group">
                            <textarea class="form-control" name="message_body" rows="2" placeholder="Type your message..." required></textarea>
                            <button type="submit" name="send_message" class="btn btn-primary"><i class="bi bi-send"></i> Send</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="card shadow-sm">
                <div class="card-body text-center">
                    <i class="bi bi-envelope display-1 text-muted"></i>
                    <h5 class="mt-3">Select a conversation or start a new one</h5>
                    <p class="text-muted">Choose a conversation from the list to view messages</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

