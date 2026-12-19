
<?php

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (
    empty($_SESSION['quotes_csrf']) ||
    !is_string($_SESSION['quotes_csrf'])
) {
    $_SESSION['quotes_csrf'] = bin2hex(random_bytes(32));
}

/*
|--------------------------------------------------------------------------
| HELPERS
|--------------------------------------------------------------------------
*/

function quoteEscape($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function quoteStatusClass($status): string
{
    $status = strtolower(trim((string)$status));

    $classes = [
        'new' => 'status-pending',
        'pending' => 'status-pending',
        'contacted' => 'status-contacted',
        'quoted' => 'status-quoted',
        'approved' => 'status-approved',
        'completed' => 'status-completed',
        'cancelled' => 'status-cancelled'
    ];

    return $classes[$status] ?? 'status-default';
}

function quoteStatusLabel($status): string
{
    $status = trim((string)$status);

    return $status === '' ? 'New' : ucfirst(strtolower($status));
}

/*
|--------------------------------------------------------------------------
| EXTRACT PROJECT LOCATION AND DETAILS
|--------------------------------------------------------------------------
*/

function quoteExtractDetails($message): array
{
    $message = trim((string)$message);

    $result = [
        'location' => 'Not provided',
        'details' => $message !== ''
            ? $message
            : 'No additional details provided'
    ];

    if (preg_match(
        '/PROJECT LOCATION:\s*(.*?)\s*PROJECT DETAILS:\s*(.*)/is',
        $message,
        $matches
    )) {
        $result['location'] = trim($matches[1])
            ?: 'Not provided';

        $result['details'] = trim($matches[2])
            ?: 'No additional details provided';
    }

    return $result;
}

/*
|--------------------------------------------------------------------------
| SETTINGS
|--------------------------------------------------------------------------
*/

$message = '';
$error = '';

$allowedStatuses = [
    'New',
    'Contacted',
    'Quoted',
    'Approved',
    'Completed',
    'Cancelled'
];

/*
|--------------------------------------------------------------------------
| PROCESS ADMIN ACTIONS
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['quotes_csrf'], $token)
    ) {
        $error = 'Your security session expired. Refresh the page and try again.';

    } else {

        $quoteId = filter_input(
            INPUT_POST,
            'quote_id',
            FILTER_VALIDATE_INT
        );

        $action = $_POST['action'] ?? '';

        if (!$quoteId || $quoteId < 1) {

            $error = 'Invalid quotation request.';

        } elseif ($action === 'update_status') {

            $newStatus = $_POST['status'] ?? '';

            if (
                !is_string($newStatus) ||
                !in_array($newStatus, $allowedStatuses, true)
            ) {
                $error = 'Please select a valid quotation status.';

            } else {

                try {

                    $stmt = $pdo->prepare(
                        "UPDATE quotes SET status = ? WHERE id = ?"
                    );

                    $stmt->execute([
                        $newStatus,
                        $quoteId
                    ]);

                    $check = $pdo->prepare(
                        "SELECT id FROM quotes WHERE id = ? LIMIT 1"
                    );

                    $check->execute([$quoteId]);

                    if ($check->fetch()) {
                        header('Location: quotes.php?updated=1');
                        exit;
                    }

                    $error = 'Quotation request not found.';

                } catch (PDOException $e) {

                    error_log(
                        'Quote status update error: ' . $e->getMessage()
                    );

                    $error = 'Could not update the quotation status.';
                }
            }

        } elseif ($action === 'delete') {

            try {

                $stmt = $pdo->prepare(
                    "DELETE FROM quotes WHERE id = ?"
                );

                $stmt->execute([$quoteId]);

                if ($stmt->rowCount() > 0) {
                    header('Location: quotes.php?deleted=1');
                    exit;
                }

                $error = 'Quotation request was not found.';

            } catch (PDOException $e) {

                error_log(
                    'Quote deletion error: ' . $e->getMessage()
                );

                $error = 'Could not delete this quotation request.';
            }

        } else {

            $error = 'Invalid action.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| SUCCESS NOTICES
|--------------------------------------------------------------------------
*/

if (isset($_GET['updated'])) {
    $message = 'Quotation status updated successfully.';
}

if (isset($_GET['deleted'])) {
    $message = 'Quotation request deleted successfully.';
}

/*
|--------------------------------------------------------------------------
| LOAD QUOTATIONS
|--------------------------------------------------------------------------
*/

$quotes = [];

try {

    $stmt = $pdo->query("
        SELECT
            id,
            name,
            phone,
            email,
            service,
            message,
            status,
            created_at
        FROM quotes
        ORDER BY id DESC
    ");

    $quotes = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log(
        'Quotes loading error: ' . $e->getMessage()
    );

    $error = 'Unable to load quotation requests. Please check your database.';
}

/*
|--------------------------------------------------------------------------
| STATISTICS
|--------------------------------------------------------------------------
*/

$totalQuotes = count($quotes);
$pendingQuotes = 0;
$contactedQuotes = 0;
$approvedQuotes = 0;
$completedQuotes = 0;

foreach ($quotes as $quote) {

    $status = strtolower(trim($quote['status'] ?? 'new'));

    if ($status === 'new' || $status === 'pending') {
        $pendingQuotes++;
    }

    if ($status === 'contacted') {
        $contactedQuotes++;
    }

    if ($status === 'approved') {
        $approvedQuotes++;
    }

    if ($status === 'completed') {
        $completedQuotes++;
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Quotation Requests | DenoFix Admin</title>

    <link rel="stylesheet" href="../assets/css/admin.css">

    <style>

        :root {
            --navy: #10243a;
            --navy-light: #1d3855;
            --gold: #d4aa58;
            --background: #f4f6fa;
            --border: #cbd5e1;
            --muted: #718096;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--background);
            color: #263449;
            font-family: Arial, sans-serif;
        }

        .quotes-page {
            width: min(1550px, 100%);
            margin: auto;
            padding: 30px 22px 50px;
        }

        .quotes-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 28px;
        }

        .quotes-heading {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .heading-icon {
            width: 55px;
            height: 55px;
            display: grid;
            place-items: center;
            background: var(--navy);
            color: var(--gold);
            border-radius: 13px;
            font-size: 27px;
        }

        .quotes-heading h1 {
            margin: 0 0 7px;
            color: var(--navy);
            font-size: 29px;
        }

        .quotes-heading p {
            margin: 0;
            color: var(--muted);
            font-size: 13px;
        }

        .admin-label {
            padding: 10px 16px;
            background: #f8f0df;
            color: #8a6827;
            border: 1px solid #ead9b5;
            border-radius: 30px;
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        .notice {
            padding: 15px 18px;
            margin-bottom: 20px;
            border-radius: 9px;
            font-size: 14px;
        }

        .notice.success {
            background: #e8f7ee;
            color: #17683c;
        }

        .notice.error {
            background: #fff0ef;
            color: #a52a24;
        }

        /* STATISTICS */

        .stats {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-card {
            padding: 21px;
            background: white;
            border: 1px solid #dce3ec;
            border-left: 4px solid var(--gold);
            border-radius: 12px;
            box-shadow: 0 5px 18px rgba(16,29,53,.035);
        }

        .stat-card span {
            display: block;
            color: var(--muted);
            font-size: 12px;
            font-weight: bold;
        }

        .stat-card strong {
            display: block;
            margin-top: 12px;
            color: var(--navy);
            font-size: 30px;
        }

        /* MAIN CARD */

        .quotes-card {
            overflow: hidden;
            background: white;
            border: 1px solid #cbd5e1;
            border-radius: 14px;
            box-shadow: 0 8px 28px rgba(16,29,53,.04);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            padding: 23px 25px;
            border-bottom: 1px solid var(--border);
        }

        .card-header h2 {
            margin: 0 0 6px;
            color: var(--navy);
            font-size: 20px;
        }

        .card-header p {
            margin: 0;
            color: var(--muted);
            font-size: 12px;
        }

        .record-count {
            padding: 9px 14px;
            background: #f1f4f9;
            color: var(--navy);
            border-radius: 25px;
            font-size: 11px;
            font-weight: bold;
            white-space: nowrap;
        }

        /* SEARCH AND FILTER */

        .toolbar {
            display: flex;
            gap: 12px;
            padding: 17px 24px;
            background: #fbfcfe;
            border-bottom: 1px solid var(--border);
        }

        .toolbar input,
        .toolbar select {
            height: 44px;
            padding: 0 13px;
            border: 1px solid #dce3ed;
            border-radius: 7px;
            background: white;
            outline: none;
            font-size: 13px;
        }

        .toolbar input {
            flex: 1;
            min-width: 150px;
        }

        .toolbar select {
            min-width: 160px;
        }

        .toolbar input:focus,
        .toolbar select:focus {
            border-color: var(--gold);
        }

        /* TABLE WITH VERTICAL AND HORIZONTAL LINES */

        .table-wrap {
            width: 100%;
            overflow-x: auto;
            border-top: 1px solid #cbd5e1;
        }

        #quotesTable {
            width: 100%;
            min-width: 1400px;
            border-collapse: collapse;
            border: 1px solid #cbd5e1;
        }

        #quotesTable thead th {
            padding: 15px 13px;
            background: #edf1f6;
            color: #34445a;
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: .6px;
            white-space: nowrap;
            border: 1px solid #cbd5e1;
        }

        #quotesTable tbody td {
            padding: 17px 13px;
            vertical-align: top;
            font-size: 12px;
            color: #475569;
            border: 1px solid #d5dce6;
        }

        #quotesTable tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        #quotesTable tbody tr:hover {
            background: #edf4fc;
        }

        .quote-id {
            color: #b28a3f;
            font-weight: bold;
        }

        .customer-name {
            display: block;
            margin-bottom: 5px;
            color: var(--navy);
            font-size: 13px;
            font-weight: bold;
        }

        .contact-link {
            display: inline-block;
            margin-bottom: 5px;
            color: #52647d;
            text-decoration: none;
            overflow-wrap: anywhere;
        }

        .contact-link:hover {
            color: #a17b35;
            text-decoration: underline;
        }

        .whatsapp-link {
            display: inline-block;
            margin-top: 5px;
            color: #168653;
            font-weight: bold;
            text-decoration: none;
        }

        .service-label {
            display: inline-block;
            padding: 7px 9px;
            background: #f2f5fa;
            color: var(--navy);
            border-radius: 6px;
            font-weight: bold;
            font-size: 11px;
        }

        .location-text,
        .details-text {
            max-width: 210px;
            overflow-wrap: anywhere;
            white-space: pre-wrap;
            line-height: 1.7;
        }

        .location-text {
            color: #34445a;
            font-weight: 600;
        }

        .details-text {
            color: #718096;
        }

        .quote-date {
            white-space: nowrap;
            color: #7b8798;
            font-size: 11px;
        }

        /* STATUS BADGES */

        .status-badge {
            display: inline-block;
            padding: 7px 10px;
            border-radius: 25px;
            font-size: 10px;
            font-weight: bold;
            white-space: nowrap;
        }

        .status-pending {
            background: #fff4dc;
            color: #a66a08;
        }

        .status-contacted {
            background: #e9f2ff;
            color: #2865b2;
        }

        .status-quoted {
            background: #f0eaff;
            color: #7650b5;
        }

        .status-approved {
            background: #e5f7ec;
            color: #16804a;
        }

        .status-completed {
            background: #e4f5f4;
            color: #167d78;
        }

        .status-cancelled {
            background: #ffebeb;
            color: #b83b3b;
        }

        .status-default {
            background: #edf0f5;
            color: #64748b;
        }

        /* ACTIONS */

        .actions {
            min-width: 145px;
        }

        .status-form {
            display: flex;
            flex-direction: column;
            gap: 7px;
            margin-bottom: 9px;
        }

        .status-form select {
            width: 100%;
            padding: 9px;
            border: 1px solid #dce3ed;
            border-radius: 7px;
            background: white;
            font-size: 11px;
        }

        .action-btn {
            width: 100%;
            padding: 10px;
            border: 0;
            border-radius: 7px;
            cursor: pointer;
            font-size: 11px;
            font-weight: bold;
        }

        .update-btn {
            background: var(--navy);
            color: white;
        }

        .update-btn:hover {
            background: var(--navy-light);
        }

        .delete-btn {
            background: #fff0ef;
            color: #b8322a;
            border: 1px solid #f4d0cd;
        }

        .delete-btn:hover {
            background: #ffe1df;
        }

        /* EMPTY STATES */

        .empty-state {
            padding: 55px 20px;
            text-align: center;
        }

        .empty-state h3 {
            color: var(--navy);
            margin-bottom: 9px;
        }

        .empty-state p {
            color: var(--muted);
            font-size: 13px;
        }

        .no-results {
            display: none;
            padding: 25px;
            text-align: center;
            color: var(--muted);
            font-size: 13px;
        }

        .table-footer {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 17px 24px;
            background: #fbfcfe;
            border-top: 1px solid var(--border);
            color: #8a96a7;
            font-size: 11px;
        }

        /* RESPONSIVE */

        @media(max-width: 1100px) {
            .stats {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media(max-width: 650px) {

            .quotes-page {
                padding: 20px 12px 35px;
            }

            .quotes-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .quotes-heading h1 {
                font-size: 23px;
            }

            .heading-icon {
                width: 47px;
                height: 47px;
            }

            .stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px;
            }

            .stat-card {
                padding: 15px;
            }

            .stat-card strong {
                font-size: 26px;
            }

            .toolbar {
                flex-direction: column;
                padding: 14px;
            }

            .toolbar input,
            .toolbar select {
                width: 100%;
            }

            .card-header,
            .table-footer {
                align-items: flex-start;
                flex-direction: column;
            }
        }

    </style>

</head>

<body>

<div class="quotes-page">

    <header class="quotes-header">

        <div class="quotes-heading">

            <div class="heading-icon">▤</div>

            <div>
                <h1>Quotation Requests</h1>
                <p>Manage customer enquiries and project quotations.</p>
            </div>

        </div>

        <div class="admin-label">
            DenoFix · ADMIN
        </div>

    </header>

    <?php if ($message !== ''): ?>

        <div class="notice success">
            ✓ <?= quoteEscape($message) ?>
        </div>

    <?php endif; ?>

    <?php if ($error !== ''): ?>

        <div class="notice error">
            <?= quoteEscape($error) ?>
        </div>

    <?php endif; ?>

    <!-- STATISTICS -->

    <section class="stats">

        <div class="stat-card">
            <span>Total Requests</span>
            <strong><?= $totalQuotes ?></strong>
        </div>

        <div class="stat-card">
            <span>New / Pending</span>
            <strong><?= $pendingQuotes ?></strong>
        </div>

        <div class="stat-card">
            <span>Contacted</span>
            <strong><?= $contactedQuotes ?></strong>
        </div>

        <div class="stat-card">
            <span>Approved</span>
            <strong><?= $approvedQuotes ?></strong>
        </div>

        <div class="stat-card">
            <span>Completed</span>
            <strong><?= $completedQuotes ?></strong>
        </div>

    </section>

    <!-- QUOTATION MANAGEMENT -->

    <section class="quotes-card">

        <div class="card-header">

            <div>
                <h2>All Quotation Requests</h2>
                <p>Review customer information and manage quotation progress.</p>
            </div>

            <div class="record-count">
                <?= $totalQuotes ?> RECORDS
            </div>

        </div>

        <!-- SEARCH AND FILTER -->

        <div class="toolbar">

            <input
                type="search"
                id="quoteSearch"
                placeholder="Search customer, phone, location or service..."
                aria-label="Search quotation requests"
            >

            <select
                id="quoteStatusFilter"
                aria-label="Filter quotation status"
            >

                <option value="">All Statuses</option>

                <?php foreach ($allowedStatuses as $statusOption): ?>

                    <option value="<?= quoteEscape(strtolower($statusOption)) ?>">
                        <?= quoteEscape($statusOption) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <?php if (empty($quotes)): ?>

            <div class="empty-state">
                <h3>No quotation requests yet</h3>
                <p>Customer enquiries submitted through your website will appear here.</p>
            </div>

        <?php else: ?>

            <div class="table-wrap">

                <table id="quotesTable">

                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Customer</th>
                            <th>Contact</th>
                            <th>Service</th>
                            <th>Project Location</th>
                            <th>Project Details</th>
                            <th>Status</th>
                            <th>Date Received</th>
                            <th>Manage</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($quotes as $quote): ?>

                        <?php

                        $quoteId = (int)$quote['id'];

                        $customerName = $quote['name'] ?? 'Customer';
                        $phone = $quote['phone'] ?? '';
                        $email = $quote['email'] ?? '';
                        $service = $quote['service'] ?: 'General Enquiry';
                        $status = $quote['status'] ?: 'New';

                        $statusKey = strtolower(trim($status));

                        $project = quoteExtractDetails($quote['message'] ?? '');

                        $location = $project['location'];
                        $details = $project['details'];

                        $searchText = strtolower(
                            $quoteId . ' ' .
                            $customerName . ' ' .
                            $phone . ' ' .
                            $email . ' ' .
                            $service . ' ' .
                            $location . ' ' .
                            $details . ' ' .
                            $status
                        );

                        $date = '—';

                        if (!empty($quote['created_at'])) {

                            $timestamp = strtotime($quote['created_at']);

                            if ($timestamp !== false) {
                                $date = date('d M Y, H:i', $timestamp);
                            }
                        }

                        $whatsappPhone = preg_replace('/\D+/', '', $phone);

                        if (
                            strlen($whatsappPhone) === 10 &&
                            substr($whatsappPhone, 0, 1) === '0'
                        ) {
                            $whatsappPhone = '254' . substr($whatsappPhone, 1);
                        }

                        ?>

                        <tr
                            data-search="<?= quoteEscape($searchText) ?>"
                            data-status="<?= quoteEscape($statusKey) ?>"
                        >

                            <td>
                                <span class="quote-id">
                                    #<?= $quoteId ?>
                                </span>
                            </td>

                            <td>
                                <span class="customer-name">
                                    <?= quoteEscape($customerName) ?>
                                </span>
                                Customer enquiry
                            </td>

                            <td>

                                <?php if ($phone !== ''): ?>

                                    <a
                                        class="contact-link"
                                        href="tel:<?= quoteEscape($phone) ?>"
                                    >
                                        <?= quoteEscape($phone) ?>
                                    </a>

                                    <br>

                                    <?php if ($whatsappPhone !== ''): ?>

                                        <a
                                            class="whatsapp-link"
                                            href="https://wa.me/<?= quoteEscape($whatsappPhone) ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            WhatsApp Customer
                                        </a>

                                    <?php endif; ?>

                                    <br>

                                <?php endif; ?>

                                <?php if ($email !== ''): ?>

                                    <a
                                        class="contact-link"
                                        href="mailto:<?= quoteEscape($email) ?>"
                                    >
                                        <?= quoteEscape($email) ?>
                                    </a>

                                <?php endif; ?>

                                <?php if ($phone === '' && $email === ''): ?>
                                    —
                                <?php endif; ?>

                            </td>

                            <td>
                                <span class="service-label">
                                    <?= quoteEscape($service) ?>
                                </span>
                            </td>

                            <td>
                                <div class="location-text">
                                    <?= quoteEscape($location) ?>
                                </div>
                            </td>

                            <td>
                                <div class="details-text">
                                    <?= quoteEscape($details) ?>
                                </div>
                            </td>

                            <td>
                                <span class="status-badge <?= quoteStatusClass($status) ?>">
                                    <?= quoteEscape(quoteStatusLabel($status)) ?>
                                </span>
                            </td>

                            <td>
                                <span class="quote-date">
                                    <?= quoteEscape($date) ?>
                                </span>
                            </td>

                            <td class="actions">

                                <!-- UPDATE STATUS -->

                                <form method="POST" class="status-form">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= quoteEscape($_SESSION['quotes_csrf']) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="quote_id"
                                        value="<?= $quoteId ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="update_status"
                                    >

                                    <select name="status" required>

                                        <?php foreach ($allowedStatuses as $statusOption): ?>

                                            <option
                                                value="<?= quoteEscape($statusOption) ?>"
                                                <?= strtolower($statusOption) === $statusKey ? 'selected' : '' ?>
                                            >
                                                <?= quoteEscape($statusOption) ?>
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

                                <!-- DELETE -->

                                <form
                                    method="POST"
                                    onsubmit="return confirm('Are you sure you want to permanently delete this quotation request?');"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= quoteEscape($_SESSION['quotes_csrf']) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="quote_id"
                                        value="<?= $quoteId ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="delete"
                                    >

                                    <button
                                        type="submit"
                                        class="action-btn delete-btn"
                                    >
                                        Delete Request
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <div class="no-results" id="quoteNoResults">
                No quotation requests match your search.
            </div>

            <div class="table-footer">

                <span>
                    Showing <strong id="quoteVisibleCount"><?= $totalQuotes ?></strong>
                    of <?= $totalQuotes ?> requests
                </span>

                <span>
                    DenoFix Waterproof · Quotation Management
                </span>

            </div>

        <?php endif; ?>

    </section>

</div>

<script>

(function () {

    const searchInput = document.getElementById('quoteSearch');
    const statusFilter = document.getElementById('quoteStatusFilter');
    const table = document.getElementById('quotesTable');
    const noResults = document.getElementById('quoteNoResults');
    const visibleCount = document.getElementById('quoteVisibleCount');

    if (!searchInput || !statusFilter || !table) {
        return;
    }

    const rows = Array.from(
        table.querySelectorAll('tbody tr')
    );

    function filterQuotes() {

        const search = searchInput.value.trim().toLowerCase();
        const selectedStatus = statusFilter.value.toLowerCase();

        let visible = 0;

        rows.forEach(function (row) {

            const matchesSearch =
                (row.dataset.search || '').includes(search);

            const matchesStatus =
                selectedStatus === '' ||
                row.dataset.status === selectedStatus;

            const show = matchesSearch && matchesStatus;

            row.style.display = show ? '' : 'none';

            if (show) {
                visible++;
            }

        });

        if (visibleCount) {
            visibleCount.textContent = visible;
        }

        if (noResults) {
            noResults.style.display =
                visible === 0 ? 'block' : 'none';
        }

    }

    searchInput.addEventListener('input', filterQuotes);
    statusFilter.addEventListener('change', filterQuotes);

})();

</script>

<script src="../assets/js/admin.js"></script>

</body>
</html>
