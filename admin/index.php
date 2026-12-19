
<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Admin Dashboard';

function adminEscape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function dashboardCount(PDO $pdo, string $table): int
{
    $allowed = [
        'services', 'projects', 'products', 'customer_orders',
        'quotes', 'reviews', 'contact_messages', 'customer_accounts'
    ];

    if (!in_array($table, $allowed, true)) {
        return 0;
    }

    try {
        return (int)$pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
    } catch (PDOException $e) {
        error_log('Dashboard count error: ' . $e->getMessage());
        return 0;
    }
}

$servicesCount  = dashboardCount($pdo, 'services');
$projectsCount  = dashboardCount($pdo, 'projects');
$productsCount  = dashboardCount($pdo, 'products');
$ordersCount    = dashboardCount($pdo, 'customer_orders');
$quotesCount    = dashboardCount($pdo, 'quotes');
$reviewsCount   = dashboardCount($pdo, 'reviews');
$messagesCount  = dashboardCount($pdo, 'contact_messages');
$customersCount = dashboardCount($pdo, 'customer_accounts');

$pendingOrders = 0;
$pendingPayments = 0;
$completedOrders = 0;
$totalRevenue = 0;
$recentOrders = [];
$dashboardError = '';

try {
    $pendingOrders = (int)$pdo->query(
        "SELECT COUNT(*) FROM customer_orders WHERE order_status = 'New'"
    )->fetchColumn();

    $pendingPayments = (int)$pdo->query(
        "SELECT COUNT(*) FROM customer_orders WHERE payment_status = 'Pending'"
    )->fetchColumn();

    $completedOrders = (int)$pdo->query(
        "SELECT COUNT(*) FROM customer_orders WHERE order_status = 'Completed'"
    )->fetchColumn();

    // Count only payments marked Paid. This is not a live M-Pesa verification.
    $totalRevenue = (float)$pdo->query(
        "SELECT COALESCE(SUM(total_amount), 0)
         FROM customer_orders
         WHERE payment_status = 'Paid'"
    )->fetchColumn();

    $recentStmt = $pdo->query(
        "SELECT
            o.id,
            o.order_number,
            o.total_amount,
            o.payment_status,
            o.order_status,
            o.created_at,
            c.full_name AS customer_name
         FROM customer_orders o
         LEFT JOIN customer_accounts c ON o.customer_id = c.id
         ORDER BY o.created_at DESC
         LIMIT 6"
    );

    $recentOrders = $recentStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Dashboard business statistics error: ' . $e->getMessage());
    $dashboardError = 'Some order statistics could not be loaded.';
}

$adminName = $_SESSION['admin_name'] ?? 'Administrator';

function dashboardStatusClass($status): string
{
    $status = strtolower((string)$status);

    if (in_array($status, ['paid', 'completed'], true)) {
        return 'success';
    }

    if (in_array($status, ['cancelled', 'failed'], true)) {
        return 'danger';
    }

    if ($status === 'processing') {
        return 'processing';
    }

    return 'pending';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= adminEscape($pageTitle) ?> | DenoFix Waterproof</title>

<style>
*{box-sizing:border-box}
body{margin:0;background:#f3f5f8;color:#26364a;font-family:Arial,sans-serif}
a{text-decoration:none}
.admin-sidebar{position:fixed;top:0;left:0;bottom:0;width:255px;padding:25px 16px;overflow-y:auto;background:#0b2038;color:#fff;z-index:1000}
.sidebar-brand{padding:5px 12px 25px;border-bottom:1px solid #ffffff20;margin-bottom:20px}
.sidebar-brand h2{margin:0;color:#e0bd63;font-size:21px;letter-spacing:1px}
.sidebar-brand p{margin:7px 0 0;color:#b9c7d7;font-size:11px;letter-spacing:2px}
.sidebar-label{padding:12px;color:#8fa2b8;font-size:10px;font-weight:bold;letter-spacing:1.5px;text-transform:uppercase}
.sidebar-menu{display:flex;flex-direction:column;gap:5px}
.sidebar-menu a{display:flex;align-items:center;gap:13px;padding:12px;border-radius:7px;color:#d5dfeb;font-size:13px;transition:.2s}
.sidebar-menu a:hover,.sidebar-menu a.active{background:#193b5c;color:#e0bd63}
.menu-icon{width:22px;text-align:center;font-size:17px}
.sidebar-bottom{margin-top:30px;padding-top:20px;border-top:1px solid #ffffff20}
.sidebar-bottom a{color:#e5c46f}
.admin-main{min-height:100vh;margin-left:255px}
.topbar{display:flex;align-items:center;justify-content:space-between;gap:15px;min-height:75px;padding:15px 30px;background:#fff;border-bottom:1px solid #e8edf2}
.topbar h1{margin:0;color:#102943;font-size:21px}
.topbar-right{display:flex;align-items:center;gap:15px;color:#607087;font-size:13px}
.admin-avatar{display:flex;align-items:center;justify-content:center;width:38px;height:38px;border-radius:50%;background:#f7efd9;color:#967020;font-weight:bold}
.menu-toggle{display:none;border:0;background:#0b2038;color:#fff;padding:9px 12px;border-radius:6px;font-size:20px;cursor:pointer}
.dashboard-content{max-width:1500px;margin:auto;padding:30px}
.welcome-panel{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:20px;padding:30px;margin-bottom:30px;border-radius:12px;background:linear-gradient(120deg,#0b2038,#173b5d);color:#fff;box-shadow:0 8px 25px #0b20381f}
.welcome-panel h2{margin:0 0 10px;font-size:25px}
.welcome-panel p{margin:0;color:#d4dfeb;line-height:1.6}
.welcome-panel strong{color:#e0bd63}
.welcome-actions{display:flex;gap:10px;flex-wrap:wrap}
.action-button{display:inline-block;padding:12px 17px;border-radius:7px;background:#d1aa4e;color:#102943;font-size:13px;font-weight:bold}
.action-button.secondary{background:#fff}
.section-heading{margin:32px 0 18px}
.section-heading h2{margin:0 0 7px;color:#102943;font-size:20px}
.section-heading p{margin:0;color:#758397;font-size:13px}
.stats-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:17px}
.stat-card{position:relative;overflow:hidden;padding:22px;border:1px solid #e9edf2;border-radius:10px;background:#fff;box-shadow:0 4px 15px #00000009}
.stat-card::before{position:absolute;top:0;left:0;width:4px;height:100%;background:#c9a044;content:""}
.stat-card h3{margin:0 0 14px;color:#718096;font-size:13px;font-weight:600}
.stat-number{color:#102943;font-size:30px;font-weight:800;overflow-wrap:anywhere}
.stat-description{margin-top:7px;color:#9aa5b3;font-size:11px}
.management-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
.management-card{display:block;padding:22px;border:1px solid #e9edf2;border-radius:10px;background:#fff;color:#26364a;box-shadow:0 4px 15px #00000009;transition:.2s}
.management-card:hover{transform:translateY(-4px);border-color:#d1aa4e;box-shadow:0 10px 25px #00000014}
.card-icon{display:flex;align-items:center;justify-content:center;width:43px;height:43px;margin-bottom:15px;border-radius:9px;background:#f8f2e4;color:#a77c20;font-size:21px}
.management-card h3{margin:0 0 8px;color:#102943;font-size:16px}
.management-card p{margin:0;color:#758397;font-size:12px;line-height:1.6}
.recent-panel{overflow:hidden;border:1px solid #e9edf2;border-radius:10px;background:#fff}
.recent-table-wrap{overflow-x:auto}
.recent-table{width:100%;min-width:700px;border-collapse:collapse}
.recent-table th,.recent-table td{padding:15px 17px;border-bottom:1px solid #edf0f4;text-align:left;font-size:13px}
.recent-table th{background:#f7f8fa;color:#65738a;font-size:12px}
.recent-table td{color:#526176}
.recent-table tr:last-child td{border-bottom:0}
.status{display:inline-block;padding:6px 10px;border-radius:20px;font-size:11px;font-weight:bold}
.status.success{background:#e3f7e9;color:#176b36}
.status.pending{background:#fff3d8;color:#946400}
.status.processing{background:#e5f1ff;color:#155a9b}
.status.danger{background:#ffe7e7;color:#a32222}
.view-orders{display:inline-block;margin:16px;padding:11px 16px;border-radius:7px;background:#102943;color:#fff;font-size:12px;font-weight:bold}
.view-orders:hover{background:#c49a38;color:#102943}
.dashboard-alert{padding:13px 16px;margin-bottom:20px;border-radius:8px;background:#fff3d8;color:#805b00;font-size:13px}
.empty-recent{padding:25px;text-align:center;color:#758397;font-size:13px}
.dashboard-footer{margin-top:45px;padding:22px 0;border-top:1px solid #e1e6ed;color:#8793a1;text-align:center;font-size:12px}
.sidebar-overlay{display:none}
@media(max-width:1100px){.stats-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.management-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:750px){.admin-sidebar{transform:translateX(-100%);transition:transform .25s ease}.admin-sidebar.open{transform:translateX(0)}.admin-main{margin-left:0}.menu-toggle{display:block}.topbar{padding:13px 16px}.topbar h1{font-size:17px}.dashboard-content{padding:18px 14px}.welcome-panel{padding:23px 18px}.welcome-panel h2{font-size:21px}.welcome-actions{width:100%}.action-button{flex:1;text-align:center}.sidebar-overlay.show{display:block;position:fixed;inset:0;background:#0007;z-index:999}}
@media(max-width:480px){.stats-grid{gap:10px}.stat-card{padding:16px}.stat-number{font-size:25px}.management-grid{grid-template-columns:1fr}.topbar-right .admin-name{display:none}}
</style>
</head>

<body>
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<aside class="admin-sidebar" id="adminSidebar">
    <div class="sidebar-brand">
        <h2>DenoFix</h2>
        <p>WATERPROOF ADMIN</p>
    </div>

    <div class="sidebar-label">Main Menu</div>
    <nav class="sidebar-menu">
        <a href="index.php" class="active"><span class="menu-icon">⌂</span>Dashboard</a>
    </nav>

    <div class="sidebar-label">Website Management</div>
    <nav class="sidebar-menu">
        <a href="services.php"><span class="menu-icon">▧</span>Services</a>
        <a href="projects.php"><span class="menu-icon">▣</span>Projects</a>
        <a href="products.php"><span class="menu-icon">▤</span>Products</a>
        <a href="media.php"><span class="menu-icon">▧</span>Media Library</a>
        <a href="reviews.php"><span class="menu-icon">★</span>Customer Reviews</a>
        <a href="quotes.php"><span class="menu-icon">✉</span>Quote Requests</a>
    </nav>

    <div class="sidebar-label">Customer Management</div>
    <nav class="sidebar-menu">
        <a href="orders.php"><span class="menu-icon">🛒</span>Orders</a>
        <a href="customers.php"><span class="menu-icon">♙</span>Customers</a>
        <a href="messages.php"><span class="menu-icon">✉</span>Contact Messages</a>
    </nav>

    <div class="sidebar-label">Configuration</div>
    <nav class="sidebar-menu">
        <a href="settings.php"><span class="menu-icon">⚙</span>Website Settings</a>
        <a href="../index.php" target="_blank" rel="noopener"><span class="menu-icon">↗</span>View Website</a>
    </nav>

    <div class="sidebar-bottom">
        <nav class="sidebar-menu">
            <a href="logout.php"><span class="menu-icon">⇥</span>Logout</a>
        </nav>
    </div>
</aside>

<main class="admin-main">
    <header class="topbar">
        <div style="display:flex;align-items:center;gap:14px">
            <button type="button" class="menu-toggle" id="menuToggle"
                    aria-label="Open navigation menu" aria-expanded="false">☰</button>
            <h1>Admin Dashboard</h1>
        </div>

        <div class="topbar-right">
            <div class="admin-avatar"><?= adminEscape(strtoupper(substr((string)$adminName, 0, 1))) ?></div>
            <span class="admin-name"><?= adminEscape($adminName) ?></span>
        </div>
    </header>

    <div class="dashboard-content">
        <section class="welcome-panel">
            <div>
                <h2>Welcome back, <?= adminEscape($adminName) ?>!</h2>
                <p>Manage your DenoFix Waterproof website, customers, products and business enquiries.</p>
            </div>
            <div class="welcome-actions">
                <a href="../index.php" class="action-button secondary">View Website</a>
                <a href="settings.php" class="action-button">Website Settings</a>
            </div>
        </section>

        <?php if ($dashboardError !== ''): ?>
            <div class="dashboard-alert"><?= adminEscape($dashboardError) ?></div>
        <?php endif; ?>

        <section>
            <div class="section-heading">
                <h2>Business Overview</h2>
                <p>Current orders, payments and website activity.</p>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Customers</h3>
                    <div class="stat-number"><?= $customersCount ?></div>
                    <div class="stat-description">Registered customer accounts</div>
                </div>

                <div class="stat-card">
                    <h3>Total Orders</h3>
                    <div class="stat-number"><?= $ordersCount ?></div>
                    <div class="stat-description">All customer orders</div>
                </div>

                <div class="stat-card">
                    <h3>New Orders</h3>
                    <div class="stat-number"><?= $pendingOrders ?></div>
                    <div class="stat-description">Awaiting order processing</div>
                </div>

                <div class="stat-card">
                    <h3>Pending Payments</h3>
                    <div class="stat-number"><?= $pendingPayments ?></div>
                    <div class="stat-description">Awaiting payment confirmation</div>
                </div>

                <div class="stat-card">
                    <h3>Completed Orders</h3>
                    <div class="stat-number"><?= $completedOrders ?></div>
                    <div class="stat-description">Orders marked completed</div>
                </div>

                <div class="stat-card">
                    <h3>Confirmed Sales</h3>
                    <div class="stat-number">KSh <?= number_format($totalRevenue, 2) ?></div>
                    <div class="stat-description">Orders with Paid status</div>
                </div>

                <div class="stat-card">
                    <h3>Products</h3>
                    <div class="stat-number"><?= $productsCount ?></div>
                    <div class="stat-description">Shop products</div>
                </div>

                <div class="stat-card">
                    <h3>Services</h3>
                    <div class="stat-number"><?= $servicesCount ?></div>
                    <div class="stat-description">Website services</div>
                </div>

                <div class="stat-card">
                    <h3>Projects</h3>
                    <div class="stat-number"><?= $projectsCount ?></div>
                    <div class="stat-description">Portfolio projects</div>
                </div>

                <div class="stat-card">
                    <h3>Quote Requests</h3>
                    <div class="stat-number"><?= $quotesCount ?></div>
                    <div class="stat-description">Customer quotations</div>
                </div>

                <div class="stat-card">
                    <h3>Reviews</h3>
                    <div class="stat-number"><?= $reviewsCount ?></div>
                    <div class="stat-description">Customer reviews</div>
                </div>

                <div class="stat-card">
                    <h3>Contact Messages</h3>
                    <div class="stat-number"><?= $messagesCount ?></div>
                    <div class="stat-description">Stored website enquiries</div>
                </div>
            </div>
        </section>

        <section>
            <div class="section-heading">
                <h2>Recent Customer Orders</h2>
                <p>The latest orders submitted through your online shop.</p>
            </div>

            <div class="recent-panel">
                <?php if (empty($recentOrders)): ?>
                    <div class="empty-recent">No customer orders have been submitted yet.</div>
                <?php else: ?>
                    <div class="recent-table-wrap">
                        <table class="recent-table">
                            <thead>
                                <tr>
                                    <th>Order Number</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Order Status</th>
                                    <th>Payment</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentOrders as $order): ?>
                                    <tr>
                                        <td><strong><?= adminEscape($order['order_number']) ?></strong></td>
                                        <td><?= adminEscape($order['customer_name'] ?? 'Customer') ?></td>
                                        <td>KSh <?= number_format((float)$order['total_amount'], 2) ?></td>
                                        <td>
                                            <span class="status <?= dashboardStatusClass($order['order_status']) ?>">
                                                <?= adminEscape($order['order_status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="status <?= dashboardStatusClass($order['payment_status']) ?>">
                                                <?= adminEscape($order['payment_status']) ?>
                                            </span>
                                        </td>
                                        <td><?= adminEscape($order['created_at']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <a href="orders.php" class="view-orders">View All Orders</a>
            </div>
        </section>

        <section>
            <div class="section-heading">
                <h2>Website Management</h2>
                <p>Manage the content displayed on your public website.</p>
            </div>

            <div class="management-grid">
                <a href="services.php" class="management-card">
                    <div class="card-icon">⌂</div>
                    <h3>Manage Services</h3>
                    <p>Add, edit and manage waterproofing and flooring services.</p>
                </a>
                <a href="projects.php" class="management-card">
                    <div class="card-icon">▣</div>
                    <h3>Manage Projects</h3>
                    <p>Manage completed projects displayed in your portfolio.</p>
                </a>
                <a href="products.php" class="management-card">
                    <div class="card-icon">▤</div>
                    <h3>Manage Products</h3>
                    <p>Add, edit and manage materials in your online shop.</p>
                </a>
                <a href="media.php" class="management-card">
                    <div class="card-icon">▧</div>
                    <h3>Media Library</h3>
                    <p>Upload and manage website images and videos.</p>
                </a>
                <a href="reviews.php" class="management-card">
                    <div class="card-icon">★</div>
                    <h3>Customer Reviews</h3>
                    <p>Review, approve and manage customer feedback.</p>
                </a>
                <a href="quotes.php" class="management-card">
                    <div class="card-icon">✉</div>
                    <h3>Quote Requests</h3>
                    <p>View and manage customer quotation requests.</p>
                </a>
            </div>
        </section>

        <section>
            <div class="section-heading">
                <h2>Customer Management</h2>
                <p>Manage customer accounts, orders and enquiries.</p>
            </div>

            <div class="management-grid">
                <a href="orders.php" class="management-card">
                    <div class="card-icon">🛒</div>
                    <h3>Customer Orders</h3>
                    <p>View customer orders and update their progress.</p>
                </a>
                <a href="customers.php" class="management-card">
                    <div class="card-icon">♙</div>
                    <h3>Customers</h3>
                    <p>View registered customer accounts and information.</p>
                </a>
                <a href="messages.php" class="management-card">
                    <div class="card-icon">✉</div>
                    <h3>Contact Messages</h3>
                    <p>View and manage customer enquiries.</p>
                </a>
                <a href="settings.php" class="management-card">
                    <div class="card-icon">⚙</div>
                    <h3>Website Settings</h3>
                    <p>Manage your business contact information and settings.</p>
                </a>
            </div>
        </section>

        <footer class="dashboard-footer">
            &copy; <?= date('Y') ?> DenoFix Waterproof. Administrator Dashboard.
        </footer>
    </div>
</main>

<script>
const menuToggle = document.getElementById('menuToggle');
const sidebar = document.getElementById('adminSidebar');
const overlay = document.getElementById('sidebarOverlay');

function closeSidebar() {
    sidebar.classList.remove('open');
    overlay.classList.remove('show');
    menuToggle.setAttribute('aria-expanded', 'false');
}

menuToggle.addEventListener('click', function () {
    const isOpen = sidebar.classList.toggle('open');
    overlay.classList.toggle('show', isOpen);
    menuToggle.setAttribute('aria-expanded', String(isOpen));
});

overlay.addEventListener('click', closeSidebar);

window.addEventListener('resize', function () {
    if (window.innerWidth > 750) {
        closeSidebar();
    }
});
</script>
</body>
</html>
