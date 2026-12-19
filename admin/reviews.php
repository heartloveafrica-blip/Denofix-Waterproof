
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

if (empty($_SESSION['reviews_csrf']) || !is_string($_SESSION['reviews_csrf'])) {
    $_SESSION['reviews_csrf'] = bin2hex(random_bytes(32));
}

/*
|--------------------------------------------------------------------------
| HELPER FUNCTIONS
|--------------------------------------------------------------------------
*/

function reviewEscape($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function reviewStars($rating): string
{
    $rating = is_numeric($rating) ? (int)$rating : 0;
    $rating = max(0, min(5, $rating));

    return str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);
}

function reviewIsApproved($review): bool
{
    return (int)$review['approved'] === 1
        && in_array(
            strtolower(trim((string)($review['status'] ?? ''))),
            ['approved', 'published', 'active'],
            true
        );
}

function reviewIsHidden($review): bool
{
    return in_array(
        strtolower(trim((string)($review['status'] ?? ''))),
        ['hidden', 'inactive'],
        true
    );
}

/*
|--------------------------------------------------------------------------
| ACTION MESSAGES
|--------------------------------------------------------------------------
*/

$message = '';
$error = '';

/*
|--------------------------------------------------------------------------
| HANDLE REVIEW ACTIONS
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';
    $reviewId = filter_input(INPUT_POST, 'review_id', FILTER_VALIDATE_INT);
    $action = $_POST['action'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['reviews_csrf'], $token)
    ) {
        $error = 'Your security session expired. Refresh the page and try again.';

    } elseif (!$reviewId || $reviewId < 1) {
        $error = 'Invalid review request.';

    } elseif (!in_array($action, ['approve', 'hide', 'delete'], true)) {
        $error = 'Invalid review action.';

    } else {

        try {

            $check = $pdo->prepare(
                "SELECT id FROM reviews WHERE id = ? LIMIT 1"
            );

            $check->execute([$reviewId]);

            if (!$check->fetch(PDO::FETCH_ASSOC)) {

                $error = 'Review not found.';

            } else {

                if ($action === 'approve') {

                    $stmt = $pdo->prepare(
                        "UPDATE reviews
                         SET approved = 1,
                             status = 'approved'
                         WHERE id = ?"
                    );

                    $stmt->execute([$reviewId]);

                    header('Location: reviews.php?approved=1');
                    exit;

                } elseif ($action === 'hide') {

                    $stmt = $pdo->prepare(
                        "UPDATE reviews
                         SET approved = 0,
                             status = 'hidden'
                         WHERE id = ?"
                    );

                    $stmt->execute([$reviewId]);

                    header('Location: reviews.php?hidden=1');
                    exit;

                } else {

                    $stmt = $pdo->prepare(
                        "DELETE FROM reviews WHERE id = ?"
                    );

                    $stmt->execute([$reviewId]);

                    header('Location: reviews.php?deleted=1');
                    exit;
                }
            }

        } catch (PDOException $e) {

            error_log('Review management error: ' . $e->getMessage());

            $error = 'The requested action could not be completed.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| SUCCESS MESSAGES
|--------------------------------------------------------------------------
*/

if (isset($_GET['approved'])) {
    $message = 'Customer review approved successfully.';
} elseif (isset($_GET['hidden'])) {
    $message = 'Customer review hidden successfully.';
} elseif (isset($_GET['deleted'])) {
    $message = 'Customer review deleted successfully.';
}

/*
|--------------------------------------------------------------------------
| LOAD REVIEWS
|--------------------------------------------------------------------------
*/

$reviews = [];

try {

    $stmt = $pdo->query(
        "SELECT
            id,
            customer_name,
            rating,
            comment,
            approved,
            created_at,
            status
         FROM reviews
         ORDER BY id DESC"
    );

    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log('Reviews loading error: ' . $e->getMessage());

    $error = 'Unable to load customer reviews. Please check your database.';
}

/*
|--------------------------------------------------------------------------
| REVIEW STATISTICS
|--------------------------------------------------------------------------
*/

$totalReviews = count($reviews);
$approvedCount = 0;
$pendingCount = 0;
$hiddenCount = 0;
$ratingTotal = 0;
$ratingCount = 0;

foreach ($reviews as $review) {

    if (reviewIsApproved($review)) {
        $approvedCount++;
    } elseif (reviewIsHidden($review)) {
        $hiddenCount++;
    } else {
        $pendingCount++;
    }

    $rating = (int)$review['rating'];

    if ($rating >= 1 && $rating <= 5) {
        $ratingTotal += $rating;
        $ratingCount++;
    }
}

$averageRating = $ratingCount > 0
    ? number_format($ratingTotal / $ratingCount, 1)
    : '0.0';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Reviews | DenoFix Admin</title>

    <link rel="stylesheet" href="../assets/css/admin.css">

    <style>

        :root {
            --navy: #101c35;
            --navy-light: #1b2c4d;
            --gold: #d5a64a;
            --background: #f4f6fa;
            --text: #263247;
            --muted: #718096;
            --border: #cbd5e1;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--background);
            color: var(--text);
            font-family: Arial, sans-serif;
        }

        .reviews-page {
            width: min(1450px, 100%);
            margin: 0 auto;
            padding: 30px 24px 50px;
        }

        .reviews-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 28px;
        }

        .heading-label {
            display: inline-block;
            margin-bottom: 10px;
            color: #a77920;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1.8px;
            text-transform: uppercase;
        }

        .reviews-heading h1 {
            margin: 0 0 8px;
            color: var(--navy);
            font-size: clamp(26px, 3vw, 34px);
            font-weight: 800;
        }

        .reviews-heading p {
            margin: 0;
            color: var(--muted);
            font-size: 14px;
        }

        .admin-label {
            padding: 10px 16px;
            background: #f8f1e3;
            color: #8a6827;
            border: 1px solid #ead9b5;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 1px;
        }

        /* ALERTS */

        .reviews-alert {
            padding: 15px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .reviews-alert.success {
            color: #166534;
            background: #ecfdf3;
            border: 1px solid #bbf7d0;
        }

        .reviews-alert.error {
            color: #991b1b;
            background: #fff1f2;
            border: 1px solid #fecdd3;
        }

        /* STATISTICS */

        .review-summary {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 25px;
        }

        .review-stat {
            background: #fff;
            border: 1px solid var(--border);
            border-left: 4px solid var(--gold);
            border-radius: 13px;
            padding: 22px;
            box-shadow: 0 5px 22px rgba(16, 28, 53, .035);
        }

        .stat-title {
            color: var(--muted);
            font-size: 13px;
            font-weight: 700;
        }

        .stat-number {
            display: block;
            margin-top: 13px;
            color: var(--navy);
            font-size: 32px;
            font-weight: 800;
        }

        .stat-description {
            margin-top: 8px;
            color: var(--muted);
            font-size: 12px;
        }

        /* MAIN PANEL */

        .reviews-panel {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 6px 25px rgba(16, 28, 53, .04);
        }

        .reviews-panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 24px;
            border-bottom: 1px solid var(--border);
        }

        .reviews-panel-header h2 {
            margin: 0 0 6px;
            color: var(--navy);
            font-size: 19px;
        }

        .reviews-panel-header p {
            margin: 0;
            color: var(--muted);
            font-size: 13px;
        }

        /* SEARCH */

        .reviews-toolbar {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            padding: 18px 24px;
            background: #fbfcfe;
            border-bottom: 1px solid var(--border);
        }

        .reviews-toolbar input,
        .reviews-toolbar select {
            min-height: 44px;
            padding: 10px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            background: #fff;
            color: var(--text);
            font-size: 13px;
            outline: none;
        }

        .reviews-toolbar input {
            flex: 1;
            min-width: 220px;
        }

        .reviews-toolbar input:focus,
        .reviews-toolbar select:focus {
            border-color: var(--gold);
        }

        /* TABLE */

        .review-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .review-table {
            width: 100%;
            min-width: 1050px;
            border-collapse: collapse;
            border: 1px solid #cbd5e1;
        }

        .review-table th {
            padding: 16px;
            background: #edf1f7;
            color: #526078;
            border: 1px solid #cbd5e1;
            text-align: left;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .7px;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .review-table td {
            padding: 17px 15px;
            border: 1px solid #d5dce7;
            vertical-align: middle;
            font-size: 13px;
        }

        .review-table tbody tr:nth-child(even) {
            background: #f5f7fb;
        }

        .review-table tbody tr:nth-child(odd) {
            background: #fff;
        }

        .review-table tbody tr:hover {
            background: #fff8e9;
        }

        .review-id {
            color: #64748b;
            font-weight: 800;
            white-space: nowrap;
        }

        .customer-name {
            color: var(--navy);
            font-weight: 800;
        }

        .customer-avatar {
            display: inline-grid;
            place-items: center;
            width: 38px;
            height: 38px;
            margin-right: 8px;
            border-radius: 10px;
            background: var(--navy);
            color: #fff;
            font-size: 14px;
            font-weight: 800;
            vertical-align: middle;
        }

        .rating-number {
            color: var(--navy);
            font-weight: 800;
            white-space: nowrap;
        }

        .rating-stars {
            display: block;
            margin-top: 5px;
            color: var(--gold);
            font-size: 15px;
            letter-spacing: 1px;
            white-space: nowrap;
        }

        .review-text {
            max-width: 350px;
            min-width: 220px;
            color: #526078;
            line-height: 1.7;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        /* STATUS */

        .review-status {
            display: inline-block;
            padding: 7px 11px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 800;
            white-space: nowrap;
        }

        .status-approved {
            color: #15803d;
            background: #dcfce7;
        }

        .status-pending {
            color: #a16207;
            background: #fef3c7;
        }

        .status-hidden {
            color: #64748b;
            background: #e2e8f0;
        }

        .status-rejected {
            color: #b91c1c;
            background: #fee2e2;
        }

        .review-date {
            color: #64748b;
            font-size: 12px;
            white-space: nowrap;
        }

        /* ACTIONS */

        .review-actions {
            display: flex;
            align-items: center;
            gap: 7px;
            flex-wrap: wrap;
            min-width: 190px;
        }

        .review-actions form {
            margin: 0;
        }

        .review-action {
            min-height: 34px;
            padding: 8px 11px;
            border: 0;
            border-radius: 7px;
            cursor: pointer;
            font-size: 11px;
            font-weight: 800;
            transition: opacity .2s ease;
        }

        .review-action:hover {
            opacity: .75;
        }

        .action-approve {
            color: #166534;
            background: #dcfce7;
        }

        .action-hide {
            color: #92400e;
            background: #fef3c7;
        }

        .action-delete {
            color: #b91c1c;
            background: #fee2e2;
        }

        /* EMPTY STATE */

        .reviews-empty {
            padding: 65px 25px;
            text-align: center;
        }

        .reviews-empty h3 {
            margin: 0 0 10px;
            color: var(--navy);
            font-size: 20px;
        }

        .reviews-empty p {
            max-width: 420px;
            margin: 0 auto;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.7;
        }

        .reviews-no-results {
            display: none;
            padding: 30px;
            color: var(--muted);
            text-align: center;
            font-size: 13px;
        }

        /* FOOTER */

        .reviews-footer {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
            padding: 17px 24px;
            background: #fbfcfe;
            border-top: 1px solid var(--border);
            color: #64748b;
            font-size: 12px;
        }

        /* RESPONSIVE */

        @media (max-width: 950px) {
            .review-summary {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 600px) {
            .reviews-page {
                padding: 20px 12px 35px;
            }

            .reviews-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .review-summary {
                gap: 10px;
            }

            .review-stat {
                padding: 16px;
            }

            .stat-number {
                font-size: 27px;
            }

            .reviews-panel-header,
            .reviews-toolbar {
                padding: 16px;
            }

            .reviews-toolbar input,
            .reviews-toolbar select {
                width: 100%;
            }

            .reviews-footer {
                padding: 15px;
            }
        }

    </style>

</head>

<body>

<div class="reviews-page">

    <header class="reviews-heading">

        <div>
            <span class="heading-label">Customer Experience</span>

            <h1>Customer Reviews</h1>

            <p>
                Monitor customer feedback and maintain the DenoFix reputation.
            </p>
        </div>

        <div class="admin-label">
            DenoFix · ADMIN
        </div>

    </header>

    <?php if ($message): ?>
        <div class="reviews-alert success">
            ✓ <?= reviewEscape($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="reviews-alert error">
            <?= reviewEscape($error) ?>
        </div>
    <?php endif; ?>

    <!-- STATISTICS -->

    <section class="review-summary">

        <div class="review-stat">
            <span class="stat-title">Total Reviews</span>
            <strong class="stat-number"><?= number_format($totalReviews) ?></strong>
            <div class="stat-description">All customer feedback received</div>
        </div>

        <div class="review-stat">
            <span class="stat-title">Average Rating</span>
            <strong class="stat-number"><?= reviewEscape($averageRating) ?> / 5</strong>
            <div class="stat-description"><?= number_format($ratingCount) ?> rated reviews</div>
        </div>

        <div class="review-stat">
            <span class="stat-title">Approved Reviews</span>
            <strong class="stat-number"><?= number_format($approvedCount) ?></strong>
            <div class="stat-description">Approved customer feedback</div>
        </div>

        <div class="review-stat">
            <span class="stat-title">Pending / Hidden</span>
            <strong class="stat-number"><?= number_format($pendingCount + $hiddenCount) ?></strong>
            <div class="stat-description">
                <?= number_format($pendingCount) ?> pending ·
                <?= number_format($hiddenCount) ?> hidden
            </div>
        </div>

    </section>

    <!-- REVIEW MANAGEMENT -->

    <section class="reviews-panel">

        <div class="reviews-panel-header">

            <div>
                <h2>Review Management</h2>
                <p>Approve, hide or permanently delete customer reviews.</p>
            </div>

        </div>

        <?php if (!empty($reviews)): ?>

            <div class="reviews-toolbar">

                <input
                    type="search"
                    id="reviewSearch"
                    placeholder="Search by customer, review or ID..."
                    aria-label="Search reviews"
                >

                <select id="reviewStatusFilter" aria-label="Filter reviews">
                    <option value="all">All statuses</option>
                    <option value="approved">Approved</option>
                    <option value="pending">Pending</option>
                    <option value="hidden">Hidden</option>
                </select>

            </div>

        <?php endif; ?>

        <div class="review-table-wrap">

            <?php if (empty($reviews)): ?>

                <div class="reviews-empty">
                    <h3>No customer reviews yet</h3>
                    <p>
                        Customer feedback submitted through your website
                        will appear here for management.
                    </p>
                </div>

            <?php else: ?>

                <table class="review-table" id="reviewsTable">

                    <thead>
                        <tr>
                            <th>Review ID</th>
                            <th>Customer</th>
                            <th>Rating</th>
                            <th>Customer Feedback</th>
                            <th>Status</th>
                            <th>Date Submitted</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($reviews as $review): ?>

                        <?php

                        $id = (int)$review['id'];
                        $name = (string)$review['customer_name'];
                        $rating = max(0, min(5, (int)$review['rating']));
                        $comment = (string)$review['comment'];

                        if (reviewIsApproved($review)) {
                            $statusLabel = 'Approved';
                            $statusClass = 'status-approved';
                            $filterStatus = 'approved';

                        } elseif (reviewIsHidden($review)) {
                            $statusLabel = 'Hidden';
                            $statusClass = 'status-hidden';
                            $filterStatus = 'hidden';

                        } elseif (
                            strtolower(trim((string)$review['status'])) === 'rejected'
                        ) {
                            $statusLabel = 'Rejected';
                            $statusClass = 'status-rejected';
                            $filterStatus = 'pending';

                        } else {
                            $statusLabel = 'Pending';
                            $statusClass = 'status-pending';
                            $filterStatus = 'pending';
                        }

                        $initial = strtoupper(substr(trim($name), 0, 1));

                        $date = '—';

                        if (!empty($review['created_at'])) {
                            $timestamp = strtotime($review['created_at']);

                            if ($timestamp !== false) {
                                $date = date('d M Y, H:i', $timestamp);
                            }
                        }

                        $searchText = strtolower(
                            $id . ' ' . $name . ' ' . $comment . ' ' . $statusLabel
                        );

                        ?>

                        <tr
                            data-search="<?= reviewEscape($searchText) ?>"
                            data-status="<?= reviewEscape($filterStatus) ?>"
                        >

                            <td class="review-id">
                                #<?= $id ?>
                            </td>

                            <td>
                                <span class="customer-avatar">
                                    <?= reviewEscape($initial ?: 'C') ?>
                                </span>

                                <span class="customer-name">
                                    <?= reviewEscape($name) ?>
                                </span>
                            </td>

                            <td>
                                <span class="rating-number">
                                    <?= $rating ?> / 5
                                </span>

                                <span class="rating-stars">
                                    <?= reviewEscape(reviewStars($rating)) ?>
                                </span>
                            </td>

                            <td>
                                <div class="review-text">
                                    <?= reviewEscape($comment) ?>
                                </div>
                            </td>

                            <td>
                                <span class="review-status <?= $statusClass ?>">
                                    <?= reviewEscape($statusLabel) ?>
                                </span>
                            </td>

                            <td>
                                <span class="review-date">
                                    <?= reviewEscape($date) ?>
                                </span>
                            </td>

                            <td>

                                <div class="review-actions">

                                    <?php if ($filterStatus !== 'approved'): ?>

                                        <form method="POST">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= reviewEscape($_SESSION['reviews_csrf']) ?>"
                                            >

                                            <input type="hidden" name="review_id" value="<?= $id ?>">
                                            <input type="hidden" name="action" value="approve">

                                            <button
                                                type="submit"
                                                class="review-action action-approve"
                                            >
                                                Approve
                                            </button>

                                        </form>

                                    <?php endif; ?>

                                    <?php if ($filterStatus !== 'hidden'): ?>

                                        <form method="POST">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= reviewEscape($_SESSION['reviews_csrf']) ?>"
                                            >

                                            <input type="hidden" name="review_id" value="<?= $id ?>">
                                            <input type="hidden" name="action" value="hide">

                                            <button
                                                type="submit"
                                                class="review-action action-hide"
                                            >
                                                Hide
                                            </button>

                                        </form>

                                    <?php endif; ?>

                                    <form
                                        method="POST"
                                        onsubmit="return confirm('Permanently delete this review? This cannot be undone.');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= reviewEscape($_SESSION['reviews_csrf']) ?>"
                                        >

                                        <input type="hidden" name="review_id" value="<?= $id ?>">
                                        <input type="hidden" name="action" value="delete">

                                        <button
                                            type="submit"
                                            class="review-action action-delete"
                                        >
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

                <div class="reviews-no-results" id="reviewsNoResults">
                    No reviews match your search.
                </div>

                <div class="reviews-footer">

                    <span id="reviewsVisibleCount">
                        Showing <?= count($reviews) ?> reviews
                    </span>

                    <span>
                        DenoFix Waterproof · Review Management
                    </span>

                </div>

            <?php endif; ?>

        </div>

    </section>

</div>

<script>

document.addEventListener('DOMContentLoaded', function () {

    const searchInput = document.getElementById('reviewSearch');
    const statusFilter = document.getElementById('reviewStatusFilter');
    const table = document.getElementById('reviewsTable');
    const noResults = document.getElementById('reviewsNoResults');
    const visibleCount = document.getElementById('reviewsVisibleCount');

    if (!table) {
        return;
    }

    const rows = Array.from(table.querySelectorAll('tbody tr'));

    function filterReviews() {

        const search = searchInput
            ? searchInput.value.trim().toLowerCase()
            : '';

        const selectedStatus = statusFilter
            ? statusFilter.value
            : 'all';

        let visible = 0;

        rows.forEach(function (row) {

            const matchesSearch =
                (row.dataset.search || '').includes(search);

            const matchesStatus =
                selectedStatus === 'all' ||
                row.dataset.status === selectedStatus;

            const show = matchesSearch && matchesStatus;

            row.style.display = show ? '' : 'none';

            if (show) {
                visible++;
            }

        });

        if (noResults) {
            noResults.style.display = visible === 0 ? 'block' : 'none';
        }

        if (visibleCount) {
            visibleCount.textContent =
                'Showing ' + visible + ' of ' + rows.length + ' reviews';
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', filterReviews);
    }

    if (statusFilter) {
        statusFilter.addEventListener('change', filterReviews);
    }

});

</script>

<script src="../assets/js/admin.js"></script>

</body>
</html>
