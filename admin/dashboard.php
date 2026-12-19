
<?php
require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/../config/database.php";

$pageTitle = "Admin Dashboard | DenoFix Waterproof";

/*
    Safely count records from existing database tables.
    If a table does not exist, display 0 instead of
    stopping the dashboard.
*/
function dashboardCount($pdo, $table)
{
    $allowedTables = [
        "products",
        "services",
        "projects",
        "customer_accounts",
        "customer_orders",
        "quotes",
        "reviews"
    ];

    if (!in_array($table, $allowedTables, true)) {
        return 0;
    }

    try {
        return (int) $pdo->query(
            "SELECT COUNT(*) FROM `$table`"
        )->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}

$productCount = dashboardCount($pdo, "products");
$serviceCount = dashboardCount($pdo, "services");
$projectCount = dashboardCount($pdo, "projects");
$customerCount = dashboardCount($pdo, "customer_accounts");
$orderCount = dashboardCount($pdo, "customer_orders");
$quoteCount = dashboardCount($pdo, "quotes");
$reviewCount = dashboardCount($pdo, "reviews");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?php echo htmlspecialchars($pageTitle); ?></title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f3f6fa;
            color: #263449;
        }

        .dashboard-header {
            background: #12345a;
            color: white;
            padding: 22px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .dashboard-header h1 {
            margin: 0;
            font-size: 25px;
        }

        .dashboard-header p {
            margin: 7px 0 0;
            color: #d8e5f3;
        }

        .dashboard-header a {
            color: white;
            text-decoration: none;
            background: #e85d26;
            padding: 11px 18px;
            border-radius: 6px;
            font-weight: bold;
        }

        .dashboard-container {
            max-width: 1400px;
            margin: auto;
            padding: 30px 20px;
        }

        .dashboard-welcome {
            margin-bottom: 28px;
        }

        .dashboard-welcome h2 {
            color: #12345a;
            margin-bottom: 8px;
        }

        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 35px;
        }

        .dashboard-stat {
            background: white;
            padding: 22px;
            border-radius: 10px;
            box-shadow: 0 3px 14px rgba(0,0,0,0.05);
        }

        .dashboard-stat h3 {
            margin: 0 0 12px;
            color: #64748b;
            font-size: 15px;
        }

        .dashboard-stat strong {
            font-size: 30px;
            color: #12345a;
        }

        .dashboard-section-title {
            color: #12345a;
            margin-bottom: 20px;
        }

        .dashboard-links {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .dashboard-card {
            display: block;
            background: white;
            padding: 23px;
            border-radius: 10px;
            text-decoration: none;
            color: #263449;
            box-shadow: 0 3px 14px rgba(0,0,0,0.05);
            border: 1px solid #e7edf4;
            transition: 0.2s;
        }

        .dashboard-card:hover {
            transform: translateY(-3px);
            border-color: #0879c9;
            box-shadow: 0 6px 20px rgba(0,0,0,0.08);
        }

        .dashboard-card h3 {
            color: #0879c9;
            margin: 0 0 10px;
        }

        .dashboard-card p {
            margin: 0;
            line-height: 1.6;
            color: #64748b;
        }

        .dashboard-footer {
            margin-top: 40px;
            padding: 20px;
            text-align: center;
            color: #64748b;
        }

        @media (max-width: 950px) {
            .dashboard-stats {
                grid-template-columns: repeat(2, 1fr);
            }

            .dashboard-links {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 600px) {
            .dashboard-header {
                padding: 20px;
            }

            .dashboard-stats,
            .dashboard-links {
                grid-template-columns: 1fr;
            }

            .dashboard-container {
                padding: 20px 15px;
            }
        }
    </style>
</head>

<body>

<header class="dashboard-header">

    <div>
        <h1>DenoFix Waterproof</h1>
        <p>Administrator Dashboard</p>
    </div>

    <div>
        <a href="../index.php">View Website</a>
        <a href="logout.php">Logout</a>
    </div>

</header>

<main class="dashboard-container">

    <section class="dashboard-welcome">
        <h2>Welcome to Your Admin Dashboard</h2>

        <p>
            Manage your website, products, services,
            customers and customer orders from here.
        </p>
    </section>

    <section class="dashboard-stats">

        <div class="dashboard-stat">
            <h3>Products</h3>
            <strong><?php echo $productCount; ?></strong>
        </div>

        <div class="dashboard-stat">
            <h3>Services</h3>
            <strong><?php echo $serviceCount; ?></strong>
        </div>

        <div class="dashboard-stat">
            <h3>Projects</h3>
            <strong><?php echo $projectCount; ?></strong>
        </div>

        <div class="dashboard-stat">
            <h3>Customers</h3>
            <strong><?php echo $customerCount; ?></strong>
        </div>

        <div class="dashboard-stat">
            <h3>Customer Orders</h3>
            <strong><?php echo $orderCount; ?></strong>
        </div>

        <div class="dashboard-stat">
            <h3>Enquiries</h3>
            <strong><?php echo $quoteCount; ?></strong>
        </div>

        <div class="dashboard-stat">
            <h3>Reviews</h3>
            <strong><?php echo $reviewCount; ?></strong>
        </div>

    </section>

    <h2 class="dashboard-section-title">
        Website Management
    </h2>

    <section class="dashboard-links">

        <a href="products.php" class="dashboard-card">
            <h3>Manage Products</h3>
            <p>Add, edit and remove waterproofing products.</p>
        </a>

        <a href="services.php" class="dashboard-card">
            <h3>Manage Services</h3>
            <p>Manage your waterproofing and flooring services.</p>
        </a>

        <a href="projects.php" class="dashboard-card">
            <h3>Manage Projects</h3>
            <p>Upload and manage completed projects.</p>
        </a>

        <a href="media.php" class="dashboard-card">
            <h3>Manage Media</h3>
            <p>Manage service pictures and videos.</p>
        </a>

        <a href="orders.php" class="dashboard-card">
            <h3>Manage Customer Orders</h3>
            <p>View orders, delivery information and update statuses.</p>
        </a>

        <a href="customers.php" class="dashboard-card">
            <h3>Manage Customers</h3>
            <p>View registered customer accounts.</p>
        </a>

        <a href="quotes.php" class="dashboard-card">
            <h3>Manage Enquiries</h3>
            <p>View customer enquiries and quotation requests.</p>
        </a>

        <a href="reviews.php" class="dashboard-card">
            <h3>Manage Reviews</h3>
            <p>View and manage customer reviews.</p>
        </a>

        <a href="settings.php" class="dashboard-card">
            <h3>Website Settings</h3>
            <p>Manage your website settings.</p>
        </a>

    </section>

    <div class="dashboard-footer">
        &copy; <?php echo date("Y"); ?>
        DenoFix Waterproof. Admin Dashboard.
    </div>

</main>

</body>
</html>
