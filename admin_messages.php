<?php
session_start();
include_once __DIR__ . '/includes/header.php';
include_once __DIR__ . '/config/database.php';

// Debugging: Log session data (remove in production)
if (defined('DEBUG') && DEBUG) {
    error_log('Session Data: ' . print_r($_SESSION, true));
}

// Traitement de la suppression si demandée
if (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['message_id'])) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        $query = "DELETE FROM contact_messages WHERE id = :id";
        $stmt = $db->prepare($query);
        $messageId = intval($_POST['message_id']);
        $stmt->bindParam(':id', $messageId, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $deleteSuccess = __('message_deleted_successfully');
        } else {
            $deleteError = __('error_deleting_message');
        }
    } catch (PDOException $e) {
        $deleteError = __('contact_error') . ': ' . $e->getMessage();
    }
}

// Check if user is admin using the correct session variable
if (!isLoggedIn() || !isAdmin()) {
    ?>
    <div class="container">
        <h1><?php echo __('admin_messages_title'); ?></h1>
        <section class="admin-content">
            <p class="error-message"><?php echo __('admin_access_denied'); ?></p>
            <p><?php echo __('please_login_as_admin'); ?> <a href="/projet_web/auth/login.php"><?php echo __('login'); ?></a></p>
        </section>
    </div>
    <?php
    include_once __DIR__ . '/includes/footer.php';
    exit;
}

// Fetch messages
$messages = [];
try {
    $database = new Database();
    $db = $database->getConnection();
    $query = "SELECT id, name, email, message, created_at FROM contact_messages ORDER BY created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = __('contact_error') . ': ' . $e->getMessage();
}
?>

<div class="container">
    <h1><?php echo __('admin_messages_title'); ?></h1>
    <section class="admin-content">
        <?php if (isset($deleteSuccess)): ?>
            <div class="success-message"><?php echo htmlspecialchars($deleteSuccess); ?></div>
        <?php endif; ?>
        
        <?php if (isset($deleteError)): ?>
            <div class="error-message"><?php echo htmlspecialchars($deleteError); ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <p class="error-message"><?php echo htmlspecialchars($error); ?></p>
        <?php elseif (empty($messages)): ?>
            <p class="info-message"><?php echo __('admin_no_messages'); ?></p>
        <?php else: ?>
            <table class="messages-table">
                <thead>
                    <tr>
                        <th><?php echo __('admin_id'); ?></th>
                        <th><?php echo __('admin_name'); ?></th>
                        <th><?php echo __('admin_email'); ?></th>
                        <th><?php echo __('admin_message'); ?></th>
                        <th><?php echo __('admin_created_at'); ?></th>
                        <th><?php echo __('admin_actions'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($messages as $message): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($message['id']); ?></td>
                            <td><?php echo htmlspecialchars($message['name']); ?></td>
                            <td><?php echo htmlspecialchars($message['email']); ?></td>
                            <td><?php echo htmlspecialchars($message['message']); ?></td>
                            <td><?php echo htmlspecialchars($message['created_at']); ?></td>
                            <td>
                                <form method="POST" onsubmit="return confirm('<?php echo __('confirm_delete_message'); ?>');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="message_id" value="<?php echo $message['id']; ?>">
                                    <button type="submit" class="delete-btn"><?php echo __('delete'); ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>

<style>
    .admin-content {
        max-width: 1000px;
        margin: 0 auto;
        padding: 20px;
    }

    .admin-content h1 {
        font-size: 28px;
        color:rgb(9, 54, 38);
        margin-bottom: 20px;
        text-align: center;
    }

    .error-message {
        font-size: 16px;
        color: #c0392b;
        margin-bottom: 20px;
        padding: 15px;
        background-color: #fdecea;
        border-radius: 4px;
        text-align: center;
    }

    .success-message {
        font-size: 16px;
        color: #27ae60;
        margin-bottom: 20px;
        padding: 15px;
        background-color: #e8f8e9;
        border-radius: 4px;
        text-align: center;
    }

    .info-message {
        font-size: 16px;
        color: #7f8c8d;
        margin-bottom: 20px;
        padding: 15px;
        background-color: #ecf0f1;
        border-radius: 4px;
        text-align: center;
    }

    .messages-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
        background-color: #fff;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .messages-table th,
    .messages-table td {
        padding: 12px;
        text-align: left;
        border-bottom: 1px solid #ddd;
    }

    .messages-table th {
        background-color:rgb(44, 80, 64);
        color: #ecf0f1;
        font-weight: 500;
    }

    .messages-table tr:nth-child(even) {
        background-color: #f9f9f9;
    }

    .messages-table tr:hover {
        background-color: #e8f8e9;
    }

    .delete-btn {
        background-color: #e74c3c;
        color: white;
        border: none;
        padding: 6px 12px;
        border-radius: 4px;
        cursor: pointer;
        transition: background-color 0.3s;
    }

    .delete-btn:hover {
        background-color: #c0392b;
    }

    [dir="rtl"] .admin-content {
        text-align: right;
    }

    [dir="rtl"] .messages-table th,
    [dir="rtl"] .messages-table td {
        text-align: right;
    }

    @media (max-width: 600px) {
        .admin-content {
            padding: 15px;
        }

        .admin-content h1 {
            font-size: 24px;
        }

        .messages-table th,
        .messages-table td {
            font-size: 14px;
            padding: 8px;
        }
        
        .delete-btn {
            padding: 4px 8px;
            font-size: 12px;
        }
    }
</style>

<?php include_once __DIR__ . '/includes/footer.php'; ?>