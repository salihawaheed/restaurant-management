<?php
declare(strict_types=1);

$pageTitle = 'Manage Contact Messages | Admin Panel';
require_once __DIR__ . '/../includes/header.php';

$msgNotice = '';
$msgError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['msg_action'] ?? '') === 'delete_message') {
    $msgId = (int) ($_POST['message_id'] ?? 0);
    if ($msgId > 0) {
        try {
            $stmt = $pdo->prepare('DELETE FROM contact_messages WHERE id = :id');
            $stmt->execute([':id' => $msgId]);
            $msgNotice = 'Contact message #' . $msgId . ' deleted.';
        } catch (PDOException $e) {
            error_log('Delete Message Error: ' . $e->getMessage());
            $msgError = 'Failed to delete contact message.';
        }
    }
}

$messages = $pdo->query(
    'SELECT id, customer_name, email, phone, subject, message, created_at
     FROM contact_messages
     ORDER BY id DESC'
)->fetchAll();
?>

<div class="admin-shell">
    <?php require_once __DIR__ . '/_admin_nav.php'; ?>

    <main class="admin-main">
        <div class="admin-top-bar">
            <div>
                <span class="section-eyebrow" style="margin-bottom: 2px;">Guest Inquiries</span>
                <h1 style="font-size: 2.2rem; margin: 0;">Contact Messages (<?= count($messages) ?>)</h1>
            </div>
            <a href="../contact.php" class="btn btn-outline-emerald btn-sm">Open Contact Form</a>
        </div>

        <?php if ($msgNotice !== ''): ?>
            <div class="alert alert-success"><?= e($msgNotice) ?></div>
        <?php endif; ?>
        <?php if ($msgError !== ''): ?>
            <div class="alert alert-error"><?= e($msgError) ?></div>
        <?php endif; ?>

        <div class="form-panel">
            <div class="data-table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Sender</th>
                            <th>Contact</th>
                            <th>Subject</th>
                            <th>Message</th>
                            <th>Received</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($messages)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: var(--ink-muted); padding: 28px;">
                                    No contact messages received yet.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($messages as $msg): ?>
                                <tr>
                                    <td><strong><?= e($msg['customer_name']) ?></strong></td>
                                    <td>
                                        <?= e($msg['email']) ?><br>
                                        <span style="font-size: 0.82rem; color: var(--ink-muted);"><?= e($msg['phone'] ?: '—') ?></span>
                                    </td>
                                    <td><strong><?= e($msg['subject']) ?></strong></td>
                                    <td style="max-width: 340px;"><?= e($msg['message']) ?></td>
                                    <td style="font-size: 0.82rem; color: var(--ink-muted);"><?= e($msg['created_at']) ?></td>
                                    <td>
                                        <form method="POST" action="messages.php" onsubmit="return confirm('Delete this message?');">
                                            <input type="hidden" name="msg_action" value="delete_message">
                                            <input type="hidden" name="message_id" value="<?= (int) $msg['id'] ?>">
                                            <button type="submit" class="btn btn-sm" style="background: var(--terracotta-soft); color: var(--terracotta-hover); border: 1px solid #DDA594;">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>