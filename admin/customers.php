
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
    empty($_SESSION['customers_csrf']) ||
    !is_string($_SESSION['customers_csrf'])
) {
    $_SESSION['customers_csrf'] = bin2hex(random_bytes(32));
}

/*
|--------------------------------------------------------------------------
| HELPER FUNCTIONS
|--------------------------------------------------------------------------
*/

function customerEscape($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

/*
|--------------------------------------------------------------------------
| MESSAGES
|--------------------------------------------------------------------------
*/

$errorMessage = '';
$successMessage = '';

/*
|--------------------------------------------------------------------------
| DELETE CUSTOMER
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';
    $action = $_POST['action'] ?? '';

    $customerId = filter_var(
        $_POST['customer_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['customers_csrf'], $token)
    ) {

        $errorMessage = 'Your security session expired. Refresh the page and try again.';

    } elseif ($action !== 'delete' || !$customerId || $customerId < 1) {

        $errorMessage = 'Invalid customer request.';

    } else {

        try {

            $check = $pdo->prepare(
                "SELECT id
                 FROM customer_accounts
                 WHERE id = ?
                 LIMIT 1"
            );

            $check->execute([$customerId]);

            if (!$check->fetch(PDO::FETCH_ASSOC)) {

                $errorMessage = 'Customer account not found.';

            } else {

                $delete = $pdo->prepare(
                    "DELETE FROM customer_accounts
                     WHERE id = ?"
                );

                $delete->execute([$customerId]);

                if ($delete->rowCount() > 0) {
                    header('Location: customers.php?deleted=1');
                    exit;
                }

                $errorMessage = 'Customer account could not be deleted.';
            }

        } catch (PDOException $e) {

            error_log(
                'Customer deletion error: ' . $e->getMessage()
            );

            $errorMessage = 'This customer account could not be deleted. '
                . 'The account may have related orders or other records.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| SUCCESS MESSAGE
|--------------------------------------------------------------------------
*/

if (isset($_GET['deleted'])) {
    $successMessage = 'Customer account deleted successfully.';
}

/*
|--------------------------------------------------------------------------
| SEARCH CUSTOMERS
|--------------------------------------------------------------------------
*/

$search = trim((string)($_GET['search'] ?? ''));

$customers = [];

$totalCustomers = 0;
$displayedCustomers = 0;

try {

    /*
    |--------------------------------------------------------------------------
    | TOTAL CUSTOMER COUNT
    |--------------------------------------------------------------------------
    */

    $totalCustomers = (int)$pdo->query(
        "SELECT COUNT(*) FROM customer_accounts"
    )->fetchColumn();

    /*
    |--------------------------------------------------------------------------
    | SEARCH QUERY
    |--------------------------------------------------------------------------
    */

    $sql = "
        SELECT
            id,
            full_name,
            email,
            phone,
            created_at
        FROM customer_accounts
    ";

    $params = [];

    if ($search !== '') {

        $sql .= "
            WHERE full_name LIKE ?
               OR email LIKE ?
               OR phone LIKE ?
        ";

        $term = '%' . $search . '%';

        $params = [
            $term,
            $term,
            $term
        ];
    }

    $sql .= " ORDER BY id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $displayedCustomers = count($customers);

} catch (PDOException $e) {

    error_log(
        'Customer loading error: ' . $e->getMessage()
    );

    $errorMessage = 'Unable to load customer accounts. Please check the database.';
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Management | DenoFix Admin</title>

    <style>

        :root {
            --navy: #101c35;
            --navy-light: #1b2c4d;
            --gold: #d5a64a;
            --background: #f4f6fa;
            --text: #263247;
            --muted: #718096;
            --border: #d5dce7;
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

        .customers-page {
            width: min(1450px, 100%);
            margin: 0 auto;
            padding: 30px 24px 50px;
        }

        /* HEADER */

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 28px;
        }

        .heading-label {
            display: inline-block;
            margin-bottom: 10px;
            color: #a77920;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1.7px;
            text-transform: uppercase;
        }

        .page-header h1 {
            color: var(--navy);
            font-size: clamp(26px, 3vw, 34px);
            margin: 0 0 8px;
        }

        .page-header p {
            color: var(--muted);
            margin: 0;
            font-size: 14px;
        }

        .header-links {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .header-links a {
            text-decoration: none;
            background: var(--navy);
            color: white;
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: bold;
            transition: .2s;
        }

        .header-links a:hover {
            background: var(--navy-light);
        }

        .header-links a.gold {
            background: var(--gold);
            color: var(--navy);
        }

        .header-links a.gold:hover {
            background: #e2b95f;
        }

        /* ALERTS */

        .alert {
            padding: 14px 17px;
            border-radius: 9px;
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

        /* SUMMARY */

        .customer-summary {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 17px;
            margin-bottom: 24px;
        }

        .summary-card {
            background: white;
            border: 1px solid var(--border);
            border-left: 4px solid var(--gold);
            border-radius: 13px;
            padding: 23px;
            box-shadow: 0 5px 20px rgba(16, 28, 53, .035);
        }

        .summary-card span {
            display: block;
            color: var(--muted);
            font-size: 13px;
            font-weight: 700;
        }

        .summary-card strong {
            display: block;
            color: var(--navy);
            font-size: 31px;
            margin-top: 12px;
        }

        .summary-card small {
            display: block;
            color: var(--muted);
            font-size: 12px;
            margin-top: 8px;
        }

        /* SEARCH PANEL */

        .search-panel {
            background: white;
            padding: 21px;
            border-radius: 12px;
            border: 1px solid var(--border);
            margin-bottom: 24px;
            box-shadow: 0 4px 18px rgba(20, 35, 62, .035);
        }

        .search-panel h2 {
            color: var(--navy);
            font-size: 17px;
            margin: 0 0 15px;
        }

        .search-form {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .search-form input {
            flex: 1;
            min-width: 220px;
            padding: 13px 15px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 14px;
            outline: none;
        }

        .search-form input:focus {
            border-color: var(--gold);
        }

        .search-form button,
        .clear-search {
            border: none;
            padding: 12px 18px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            font-size: 13px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .search-form button {
            background: var(--gold);
            color: var(--navy);
        }

        .clear-search {
            background: #edf0f5;
            color: #344054;
        }

        /* TABLE HEADER */

        .table-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin: 25px 0 14px;
        }

        .table-heading h2 {
            margin: 0;
            font-size: 19px;
            color: var(--navy);
        }

        .table-heading span {
            color: var(--muted);
            font-size: 13px;
        }

        /* TABLE */

        .table-wrapper {
            background: white;
            border: 1px solid var(--border);
            border-radius: 12px;
            overflow-x: auto;
            box-shadow: 0 4px 18px rgba(20, 35, 62, .04);
        }

        .customer-table {
            width: 100%;
            min-width: 950px;
            border-collapse: collapse;
            border: 1px solid var(--border);
        }

        .customer-table th {
            padding: 17px 16px;
            background: #edf1f7;
            color: #475467;
            border: 1px solid #cbd5e1;
            text-align: left;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .6px;
            white-space: nowrap;
        }

        .customer-table td {
            padding: 17px 16px;
            border: 1px solid #d5dce7;
            color: #344054;
            font-size: 13px;
            vertical-align: middle;
        }

        .customer-table tbody tr:nth-child(even) {
            background: #f5f7fb;
        }

        .customer-table tbody tr:nth-child(odd) {
            background: white;
        }

        .customer-table tbody tr:hover {
            background: #fff8e9;
        }

        .customer-id {
            color: #8a94a6;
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
            width: 37px;
            height: 37px;
            margin-right: 9px;
            border-radius: 10px;
            background: var(--navy);
            color: white;
            font-size: 14px;
            font-weight: 800;
            vertical-align: middle;
        }

        .customer-contact {
            color: #475467;
            overflow-wrap: anywhere;
        }

        .customer-date {
            color: #64748b;
            font-size: 12px;
            white-space: nowrap;
        }

        /* DELETE BUTTON */

        .delete-button {
            background: #fff0f0;
            color: #b42323;
            border: 1px solid #fecaca;
            padding: 9px 12px;
            border-radius: 7px;
            cursor: pointer;
            font-size: 12px;
            font-weight: bold;
            transition: .2s;
        }

        .delete-button:hover {
            background: #fee2e2;
        }

        /* EMPTY STATE */

        .empty-state {
            text-align: center;
            padding: 55px 20px;
            color: var(--muted);
        }

        .empty-state h3 {
            color: var(--navy);
            margin: 0 0 10px;
            font-size: 20px;
        }

        .empty-state p {
            margin: 0;
            font-size: 13px;
        }

        /* TABLE FOOTER */

        .table-footer {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            padding: 16px 20px;
            background: #fbfcfe;
            border-top: 1px solid var(--border);
            color: var(--muted);
            font-size: 12px;
        }

        /* RESPONSIVE */

        @media (max-width: 850px) {
            .customer-summary {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 600px) {

            .customers-page {
                padding: 20px 12px 35px;
            }

            .page-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .header-links {
                width: 100%;
            }

            .header-links a {
                flex: 1;
                text-align: center;
            }

            .customer-summary {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .summary-card {
                padding: 18px;
            }

            .summary-card strong {
                font-size: 27px;
            }

            .search-panel {
                padding: 16px;
            }

            .search-form {
                flex-direction: column;
            }

            .search-form input,
            .search-form button,
            .clear-search {
                width: 100%;
            }

            .table-footer {
                padding: 14px;
            }
        }

    </style>

</head>

<body>

<div class="customers-page">

    <!-- HEADER -->

    <header class="page-header">

        <div>

            <span class="heading-label">
                Customer Accounts
            </span>

            <h1>Customer Management</h1>

            <p>
                View and manage registered DenoFix customer accounts.
            </p>

        </div>

        <div class="header-links">

            <a href="index.php">
                Admin Dashboard
            </a>

            <a href="../index.php" class="gold">
                View Website
            </a>

        </div>

    </header>

    <!-- ALERTS -->

    <?php if ($successMessage !== ''): ?>

        <div class="alert success">
            ✓ <?= customerEscape($successMessage) ?>
        </div>

    <?php endif; ?>

    <?php if ($errorMessage !== ''): ?>

        <div class="alert error">
            <?= customerEscape($errorMessage) ?>
        </div>

    <?php endif; ?>

    <!-- STATISTICS -->

    <section class="customer-summary">

        <div class="summary-card">

            <span>Total Registered Customers</span>

            <strong>
                <?= number_format($totalCustomers) ?>
            </strong>

            <small>
                All customer accounts in the database
            </small>

        </div>

        <div class="summary-card">

            <span>Matching Customers</span>

            <strong>
                <?= number_format($displayedCustomers) ?>
            </strong>

            <small>
                Customers currently displayed
            </small>

        </div>

        <div class="summary-card">

            <span>Search Status</span>

            <strong style="font-size:21px;">

                <?= $search !== '' ? 'Filtered' : 'All Accounts' ?>

            </strong>

            <small>
                <?= $search !== ''
                    ? 'Search: ' . customerEscape($search)
                    : 'Showing all registered customers' ?>
            </small>

        </div>

    </section>

    <!-- SEARCH -->

    <section class="search-panel">

        <h2>Find a Customer</h2>

        <form method="GET" action="customers.php" class="search-form">

            <input
                type="search"
                name="search"
                placeholder="Search by name, email or phone number..."
                value="<?= customerEscape($search) ?>"
                aria-label="Search customers"
            >

            <button type="submit">
                Search Customers
            </button>

            <a href="customers.php" class="clear-search">
                Clear Search
            </a>

        </form>

    </section>

    <!-- CUSTOMER TABLE -->

    <div class="table-heading">

        <h2>Registered Customers</h2>

        <span>
            <?= number_format($displayedCustomers) ?> customer(s) displayed
        </span>

    </div>

    <section class="table-wrapper">

        <?php if (empty($customers)): ?>

            <div class="empty-state">

                <h3>No Customers Found</h3>

                <p>
                    No registered customers match your search.
                </p>

            </div>

        <?php else: ?>

            <table class="customer-table">

                <thead>

                    <tr>

                        <th>Customer ID</th>

                        <th>Full Name</th>

                        <th>Email Address</th>

                        <th>Phone Number</th>

                        <th>Registration Date</th>

                        <th>Action</th>

                    </tr>

                </thead>

                <tbody>

                <?php foreach ($customers as $customer): ?>

                    <?php

                    $customerId = (int)$customer['id'];

                    $customerName = (string)$customer['full_name'];

                    $initial = strtoupper(
                        substr(trim($customerName), 0, 1)
                    );

                    $registrationDate = 'Not available';

                    if (!empty($customer['created_at'])) {

                        $timestamp = strtotime($customer['created_at']);

                        if ($timestamp !== false) {

                            $registrationDate = date(
                                'd M Y, h:i A',
                                $timestamp
                            );
                        }
                    }

                    ?>

                    <tr>

                        <td class="customer-id">
                            #<?= $customerId ?>
                        </td>

                        <td>

                            <span class="customer-avatar">
                                <?= customerEscape($initial ?: 'C') ?>
                            </span>

                            <span class="customer-name">
                                <?= customerEscape($customerName) ?>
                            </span>

                        </td>

                        <td class="customer-contact">

                            <?= customerEscape(
                                $customer['email'] ?: 'Not provided'
                            ) ?>

                        </td>

                        <td class="customer-contact">

                            <?= customerEscape(
                                $customer['phone'] ?: 'Not provided'
                            ) ?>

                        </td>

                        <td class="customer-date">

                            <?= customerEscape($registrationDate) ?>

                        </td>

                        <td>

                            <form
                                method="POST"
                                action="customers.php"
                                onsubmit="return confirm('Are you sure you want to delete this customer account? Related orders may prevent deletion.');"
                            >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= customerEscape($_SESSION['customers_csrf']) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="delete"
                                >

                                <input
                                    type="hidden"
                                    name="customer_id"
                                    value="<?= $customerId ?>"
                                >

                                <button
                                    type="submit"
                                    class="delete-button"
                                >
                                    Delete Account
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

            <div class="table-footer">

                <span>
                    Showing <?= number_format($displayedCustomers) ?> customer(s)
                </span>

                <span>
                    DenoFix Waterproof · Customer Management
                </span>

            </div>

        <?php endif; ?>

    </section>

</div>

</body>
</html>
