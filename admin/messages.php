
<?php

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/*
|--------------------------------------------------------------------------
| CSRF SECURITY
|--------------------------------------------------------------------------
*/

if (
    empty($_SESSION['messages_csrf']) ||
    !is_string($_SESSION['messages_csrf'])
) {
    $_SESSION['messages_csrf'] = bin2hex(random_bytes(32));
}

/*
|--------------------------------------------------------------------------
| HELPER FUNCTIONS
|--------------------------------------------------------------------------
*/

function messageEscape($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function messageStatusClass($status): string
{
    return match (strtolower(trim((string)$status))) {
        'read' => 'read',
        'replied' => 'replied',
        default => 'unread',
    };
}

/*
|--------------------------------------------------------------------------
| VARIABLES
|--------------------------------------------------------------------------
*/

$message = '';
$error = '';

$allowedStatuses = ['Unread', 'Read', 'Replied'];

/*
|--------------------------------------------------------------------------
| HANDLE MESSAGE ACTIONS
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['messages_csrf'], $token)
    ) {

        $error = 'Your security session expired. Refresh the page and try again.';

    } else {

        $action = $_POST['action'] ?? '';

        $messageId = filter_var(
            $_POST['message_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$messageId || $messageId < 1) {

            $error = 'Invalid message selected.';

        } else {

            try {

                if ($action === 'update_status') {

                    $newStatus = $_POST['status'] ?? '';

                    if (!in_array($newStatus, $allowedStatuses, true)) {

                        $error = 'Please select a valid message status.';

                    } else {

                        $stmt = $pdo->prepare(
                            "UPDATE contact_messages
                             SET status = ?
                             WHERE id = ?"
                        );

                        $stmt->execute([
                            $newStatus,
                            $messageId
                        ]);

                        $check = $pdo->prepare(
                            "SELECT id
                             FROM contact_messages
                             WHERE id = ?
                             LIMIT 1"
                        );

                        $check->execute([$messageId]);

                        if ($check->fetch()) {
                            header('Location: messages.php?updated=1');
                            exit;
                        }

                        $error = 'Message not found.';
                    }

                } elseif ($action === 'delete') {

                    $stmt = $pdo->prepare(
                        "DELETE FROM contact_messages
                         WHERE id = ?"
                    );

                    $stmt->execute([$messageId]);

                    if ($stmt->rowCount() > 0) {
                        header('Location: messages.php?deleted=1');
                        exit;
                    }

                    $error = 'Message not found.';

                } else {

                    $error = 'Invalid action.';
                }

            } catch (PDOException $e) {

                error_log(
                    'Admin messages action error: ' . $e->getMessage()
                );

                $error = 'The action could not be completed. Please try again.';
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| SUCCESS MESSAGES
|--------------------------------------------------------------------------
*/

if (isset($_GET['updated'])) {

    $message = 'Message status updated successfully.';

} elseif (isset($_GET['deleted'])) {

    $message = 'Message deleted successfully.';
}

/*
|--------------------------------------------------------------------------
| SEARCH AND FILTERING
|--------------------------------------------------------------------------
*/

$search = trim((string)($_GET['search'] ?? ''));

$statusFilter = trim((string)($_GET['status'] ?? ''));

if (!in_array(
    $statusFilter,
    ['', 'Unread', 'Read', 'Replied'],
    true
)) {
    $statusFilter = '';
}

/*
|--------------------------------------------------------------------------
| LOAD MESSAGE STATISTICS AND RECORDS
|--------------------------------------------------------------------------
*/

$messages = [];

$totalMessages = 0;
$unreadMessages = 0;
$readMessages = 0;
$repliedMessages = 0;

try {

    $totalMessages = (int)$pdo->query(
        "SELECT COUNT(*)
         FROM contact_messages"
    )->fetchColumn();

    $unreadMessages = (int)$pdo->query(
        "SELECT COUNT(*)
         FROM contact_messages
         WHERE status = 'Unread'"
    )->fetchColumn();

    $readMessages = (int)$pdo->query(
        "SELECT COUNT(*)
         FROM contact_messages
         WHERE status = 'Read'"
    )->fetchColumn();

    $repliedMessages = (int)$pdo->query(
        "SELECT COUNT(*)
         FROM contact_messages
         WHERE status = 'Replied'"
    )->fetchColumn();

    $sql = "
        SELECT
            id,
            name,
            email,
            phone,
            subject,
            message,
            status,
            created_at
        FROM contact_messages
        WHERE 1 = 1
    ";

    $params = [];

    if ($search !== '') {

        $sql .= "
            AND (
                name LIKE :search_name
                OR email LIKE :search_email
                OR phone LIKE :search_phone
                OR subject LIKE :search_subject
                OR message LIKE :search_message
            )
        ";

        $searchTerm = '%' . $search . '%';

        $params[':search_name'] = $searchTerm;
        $params[':search_email'] = $searchTerm;
        $params[':search_phone'] = $searchTerm;
        $params[':search_subject'] = $searchTerm;
        $params[':search_message'] = $searchTerm;
    }

    if ($statusFilter !== '') {

        $sql .= " AND status = :status";

        $params[':status'] = $statusFilter;
    }

    $sql .= " ORDER BY created_at DESC, id DESC";

    $stmt = $pdo->prepare($sql);

    $stmt->execute($params);

    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log(
        'Admin messages loading error: ' . $e->getMessage()
    );

    $error = 'Unable to load contact messages. Please check the database connection.';
}

$pageTitle = 'Contact Messages | DenoFix Admin';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= messageEscape($pageTitle) ?></title>

    <link rel="stylesheet" href="../assets/css/admin.css">

    <style>

        :root {
            --navy: #101c35;
            --navy-light: #1b2c4d;
            --gold: #d5a64a;
            --background: #f4f6fa;
            --text: #263247;
            --muted: #718096;
            --border: #dce2ec;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--background);
            color: var(--text);
            font-family: Arial, Helvetica, sans-serif;
        }

        .messages-page {
            width: min(1450px, 100%);
            margin: 0 auto;
            padding: 30px 24px 50px;
        }

        /* HEADER */

        .page-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 28px;
        }

        .heading-label {
            display: inline-block;
            margin-bottom: 9px;
            color: #a77920;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1.8px;
            text-transform: uppercase;
        }

        .page-heading h1 {
            margin: 0 0 8px;
            color: var(--navy);
            font-size: clamp(26px, 3vw, 34px);
            font-weight: 800;
        }

        .page-heading p {
            margin: 0;
            color: var(--muted);
            font-size: 14px;
        }

        .top-links {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .top-links a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 17px;
            border-radius: 8px;
            background: var(--navy);
            color: #fff;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            transition: .2s;
        }

        .top-links a:hover {
            background: var(--navy-light);
            transform: translateY(-2px);
        }

        .top-links a.gold {
            background: var(--gold);
            color: var(--navy);
        }

        /* ALERTS */

        .alert {
            padding: 15px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert.success {
            background: #ecfdf3;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .alert.error {
            background: #fff1f2;
            color: #991b1b;
            border: 1px solid #fecdd3;
        }

        /* STATISTICS */

        .stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 17px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: #fff;
            border: 1px solid var(--border);
            border-left: 4px solid var(--gold);
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 5px 22px rgba(16, 28, 53, .035);
        }

        .stat-card span {
            display: block;
            color: var(--muted);
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 12px;
        }

        .stat-card strong {
            display: block;
            color: var(--navy);
            font-size: 31px;
            font-weight: 800;
        }

        .stat-card.unread {
            border-left-color: #d5a64a;
        }

        .stat-card.unread strong {
            color: #b7791f;
        }

        .stat-card.read {
            border-left-color: #3b82f6;
        }

        .stat-card.read strong {
            color: #2563eb;
        }

        .stat-card.replied {
            border-left-color: #16a36a;
        }

        .stat-card.replied strong {
            color: #16845c;
        }

        .stat-description {
            margin-top: 8px;
            color: #94a3b8;
            font-size: 12px;
        }

        /* FILTER PANEL */

        .filter-panel {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 22px;
            margin-bottom: 25px;
            box-shadow: 0 4px 18px rgba(20, 35, 62, .035);
        }

        .filter-heading {
            margin: 0 0 15px;
            color: var(--navy);
            font-size: 16px;
            font-weight: 800;
        }

        .filter-form {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .filter-form input,
        .filter-form select {
            min-height: 45px;
            min-width: 180px;
            flex: 1;
            padding: 11px 14px;
            border: 1px solid #dce2eb;
            border-radius: 9px;
            background: #fff;
            color: var(--text);
            font-size: 13px;
            outline: none;
        }

        .filter-form input:focus,
        .filter-form select:focus {
            border-color: var(--gold);
        }

        .filter-form button,
        .clear-filter {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 45px;
            padding: 11px 19px;
            border: 0;
            border-radius: 9px;
            background: var(--gold);
            color: var(--navy);
            font-weight: 800;
            text-decoration: none;
            cursor: pointer;
            font-size: 13px;
        }

        .clear-filter {
            background: #edf0f5;
            color: #344054;
        }

        /* RESULTS HEADER */

        .results-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin: 28px 0 16px;
        }

        .results-heading h2 {
            margin: 0;
            font-size: 20px;
            color: var(--navy);
        }

        .results-heading span {
            color: var(--muted);
            font-size: 13px;
        }

        /* MESSAGE CARDS */

        .message-card {
            background: #fff;
            border: 1px solid #dce2ec;
            border-radius: 14px;
            padding: 23px;
            margin-bottom: 16px;
            box-shadow: 0 4px 18px rgba(20, 35, 62, .035);
            transition: background .2s, border-color .2s;
        }

        .message-card:nth-of-type(even) {
            background: #fbfcfe;
        }

        .message-card:hover {
            border-color: #c5a15b;
        }

        .message-card.unread-card {
            border-left: 5px solid var(--gold);
        }

        .message-card.read-card {
            border-left: 5px solid #3b82f6;
        }

        .message-card.replied-card {
            border-left: 5px solid #16a36a;
        }

        .message-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 18px;
        }

        .sender h3 {
            margin: 0 0 8px;
            font-size: 17px;
            color: var(--navy);
        }

        .sender p {
            margin: 5px 0;
            color: var(--muted);
            font-size: 13px;
            overflow-wrap: anywhere;
        }

        .sender a {
            color: #31578a;
            text-decoration: none;
        }

        .sender a:hover {
            text-decoration: underline;
        }

        /* STATUS */

        .status {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .status.unread {
            background: #fff3d6;
            color: #986500;
        }

        .status.read {
            background: #e8eef8;
            color: #31578a;
        }

        .status.replied {
            background: #e3f6ec;
            color: #16734c;
        }

        /* MESSAGE CONTENT */

        .message-subject {
            margin: 0 0 11px;
            padding-bottom: 11px;
            border-bottom: 1px solid #e5eaf1;
            color: var(--navy);
            font-size: 15px;
            font-weight: 800;
        }

        .message-body {
            padding: 17px;
            border: 1px solid #e4e9f0;
            border-radius: 9px;
            background: #f7f9fc;
            color: #465267;
            font-size: 14px;
            line-height: 1.8;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .message-date {
            margin-top: 13px;
            color: #8a94a6;
            font-size: 12px;
        }

        /* ACTIONS */

        .message-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 18px;
            padding-top: 17px;
            border-top: 1px solid #e5eaf1;
        }

        .message-actions form {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            margin: 0;
        }

        .message-actions select {
            min-height: 37px;
            padding: 8px 10px;
            border: 1px solid #dce2eb;
            border-radius: 7px;
            background: #fff;
            color: var(--text);
            font-size: 12px;
        }

        .action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 37px;
            padding: 9px 13px;
            border: 0;
            border-radius: 7px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 800;
            text-decoration: none;
            transition: opacity .2s, transform .2s;
        }

        .action-btn:hover {
            opacity: .82;
            transform: translateY(-1px);
        }

        .update-btn {
            background: var(--navy);
            color: #fff;
        }

        .delete-btn {
            background: #fee2e2;
            color: #b42323;
        }

        .reply-link {
            background: #dcfce7;
            color: #166534;
        }

        .email-link {
            background: #e8eef8;
            color: #31578a;
        }

        /* EMPTY STATE */

        .empty-state {
            text-align: center;
            background: #fff;
            padding: 65px 20px;
            border: 1px solid var(--border);
            border-radius: 14px;
        }

        .empty-state h3 {
            color: var(--navy);
            margin: 0 0 10px;
            font-size: 20px;
        }

        .empty-state p {
            color: var(--muted);
            font-size: 14px;
            margin: 0;
            line-height: 1.7;
        }

        /* RESPONSIVE */

        @media (max-width: 950px) {

            .stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 600px) {

            .messages-page {
                padding: 20px 12px 35px;
            }

            .page-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .page-heading h1 {
                font-size: 26px;
            }

            .stats {
                gap: 10px;
            }

            .stat-card {
                padding: 16px;
            }

            .stat-card strong {
                font-size: 25px;
            }

            .filter-panel {
                padding: 16px;
            }

            .filter-form {
                flex-direction: column;
            }

            .filter-form input,
            .filter-form select,
            .filter-form button,
            .filter-form a {
                width: 100%;
            }

            .message-card {
                padding: 16px;
            }

            .message-actions {
                align-items: stretch;
                flex-direction: column;
            }

            .message-actions form {
                width: 100%;
            }

            .message-actions select {
                flex: 1;
            }

            .message-actions .action-btn {
                flex: 1;
            }
        }

    </style>

</head>

<body>

<div class="messages-page">

    <!-- PAGE HEADER -->

    <header class="page-heading">

        <div>

            <span class="heading-label">
                Customer Communication
            </span>

            <h1>Contact Messages</h1>

            <p>
                View and manage enquiries sent to DenoFix Waterproof.
            </p>

        </div>

        <div class="top-links">

            <a href="index.php">
                Admin Dashboard
            </a>

            <a href="../contact.php" class="gold">
                View Contact Page
            </a>

        </div>

    </header>

    <!-- ALERTS -->

    <?php if ($message !== ''): ?>

        <div class="alert success">
            ✓ <?= messageEscape($message) ?>
        </div>

    <?php endif; ?>

    <?php if ($error !== ''): ?>

        <div class="alert error">
            <?= messageEscape($error) ?>
        </div>

    <?php endif; ?>

    <!-- STATISTICS -->

    <section class="stats">

        <div class="stat-card">

            <span>Total Messages</span>

            <strong>
                <?= number_format($totalMessages) ?>
            </strong>

            <div class="stat-description">
                All customer enquiries
            </div>

        </div>

        <div class="stat-card unread">

            <span>Unread Messages</span>

            <strong>
                <?= number_format($unreadMessages) ?>
            </strong>

            <div class="stat-description">
                Messages awaiting attention
            </div>

        </div>

        <div class="stat-card read">

            <span>Read Messages</span>

            <strong>
                <?= number_format($readMessages) ?>
            </strong>

            <div class="stat-description">
                Messages already viewed
            </div>

        </div>

        <div class="stat-card replied">

            <span>Replied Messages</span>

            <strong>
                <?= number_format($repliedMessages) ?>
            </strong>

            <div class="stat-description">
                Enquiries marked as replied
            </div>

        </div>

    </section>

    <!-- SEARCH AND FILTER -->

    <section class="filter-panel">

        <h2 class="filter-heading">
            Search and Filter Messages
        </h2>

        <form
            method="GET"
            action="messages.php"
            class="filter-form"
        >

            <input
                type="search"
                name="search"
                placeholder="Search name, email, phone or message..."
                value="<?= messageEscape($search) ?>"
            >

            <select name="status">

                <option value="">
                    All statuses
                </option>

                <option
                    value="Unread"
                    <?= $statusFilter === 'Unread' ? 'selected' : '' ?>
                >
                    Unread
                </option>

                <option
                    value="Read"
                    <?= $statusFilter === 'Read' ? 'selected' : '' ?>
                >
                    Read
                </option>

                <option
                    value="Replied"
                    <?= $statusFilter === 'Replied' ? 'selected' : '' ?>
                >
                    Replied
                </option>

            </select>

            <button type="submit">
                Search Messages
            </button>

            <a href="messages.php" class="clear-filter">
                Clear Filters
            </a>

        </form>

    </section>

    <!-- RESULTS -->

    <div class="results-heading">

        <h2>Customer Enquiries</h2>

        <span>
            <?= number_format(count($messages)) ?> message(s) found
        </span>

    </div>

    <?php if (empty($messages)): ?>

        <div class="empty-state">

            <h3>No Messages Found</h3>

            <p>
                There are currently no messages matching your search.
                New customer enquiries submitted through the website
                will appear here.
            </p>

        </div>

    <?php else: ?>

        <?php foreach ($messages as $item): ?>

            <?php

            $currentStatus = trim(
                (string)($item['status'] ?? '')
            );

            if (!in_array($currentStatus, $allowedStatuses, true)) {
                $currentStatus = 'Unread';
            }

            $statusClass = messageStatusClass($currentStatus);

            $email = trim(
                (string)($item['email'] ?? '')
            );

            $phone = trim(
                (string)($item['phone'] ?? '')
            );

            $whatsappNumber = preg_replace(
                '/\D+/',
                '',
                $phone
            );

            if (str_starts_with($whatsappNumber, '0')) {

                $whatsappNumber = '254' . substr(
                    $whatsappNumber,
                    1
                );

            } elseif (
                str_starts_with($whatsappNumber, '7') ||
                str_starts_with($whatsappNumber, '1')
            ) {

                $whatsappNumber = '254' . $whatsappNumber;
            }

            $date = 'Date unavailable';

            if (!empty($item['created_at'])) {

                $timestamp = strtotime($item['created_at']);

                if ($timestamp !== false) {

                    $date = date(
                        'd M Y, h:i A',
                        $timestamp
                    );
                }
            }

            ?>

            <article class="message-card <?= messageEscape($statusClass) ?>-card">

                <!-- CUSTOMER INFORMATION -->

                <div class="message-top">

                    <div class="sender">

                        <h3>
                            <?= messageEscape($item['name']) ?>
                        </h3>

                        <?php if ($email !== ''): ?>

                            <p>
                                Email:

                                <a href="mailto:<?= messageEscape($email) ?>">
                                    <?= messageEscape($email) ?>
                                </a>
                            </p>

                        <?php endif; ?>

                        <?php if ($phone !== ''): ?>

                            <p>
                                Phone:
                                <?= messageEscape($phone) ?>
                            </p>

                        <?php endif; ?>

                    </div>

                    <span class="status <?= messageEscape($statusClass) ?>">
                        <?= messageEscape($currentStatus) ?>
                    </span>

                </div>

                <!-- SUBJECT -->

                <h4 class="message-subject">

                    <?= messageEscape(
                        $item['subject'] ?: 'No subject provided'
                    ) ?>

                </h4>

                <!-- MESSAGE -->

                <div class="message-body">

                    <?= messageEscape($item['message']) ?>

                </div>

                <!-- DATE -->

                <div class="message-date">

                    Received: <?= messageEscape($date) ?>

                </div>

                <!-- ACTIONS -->

                <div class="message-actions">

                    <!-- UPDATE STATUS -->

                    <form
                        method="POST"
                        action="messages.php"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= messageEscape($_SESSION['messages_csrf']) ?>"
                        >

                        <input
                            type="hidden"
                            name="action"
                            value="update_status"
                        >

                        <input
                            type="hidden"
                            name="message_id"
                            value="<?= (int)$item['id'] ?>"
                        >

                        <select
                            name="status"
                            aria-label="Message status"
                        >

                            <?php foreach ($allowedStatuses as $status): ?>

                                <option
                                    value="<?= messageEscape($status) ?>"
                                    <?= $currentStatus === $status ? 'selected' : '' ?>
                                >

                                    <?= messageEscape($status) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                        <button
                            type="submit"
                            class="action-btn update-btn"
                        >
                            Update Status
                        </button>

                    </form>

                    <!-- WHATSAPP REPLY -->

                    <?php if ($whatsappNumber !== ''): ?>

                        <a
                            class="action-btn reply-link"
                            href="https://wa.me/<?= messageEscape($whatsappNumber) ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            Reply on WhatsApp
                        </a>

                    <?php endif; ?>

                    <!-- EMAIL REPLY -->

                    <?php if ($email !== ''): ?>

                        <a
                            class="action-btn email-link"
                            href="mailto:<?= messageEscape($email) ?>"
                        >
                            Reply by Email
                        </a>

                    <?php endif; ?>

                    <!-- DELETE -->

                    <form
                        method="POST"
                        action="messages.php"
                        onsubmit="return confirm('Are you sure you want to permanently delete this message?');"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= messageEscape($_SESSION['messages_csrf']) ?>"
                        >

                        <input
                            type="hidden"
                            name="action"
                            value="delete"
                        >

                        <input
                            type="hidden"
                            name="message_id"
                            value="<?= (int)$item['id'] ?>"
                        >

                        <button
                            type="submit"
                            class="action-btn delete-btn"
                        >
                            Delete Message
                        </button>

                    </form>

                </div>

            </article>

        <?php endforeach; ?>

    <?php endif; ?>

</div>

</body>

</html>
