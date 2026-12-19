
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = $pageTitle ?? "DenoFix Waterproof";
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');

$baseUrl = '/denofix-waterproof';

$navigation = [
    'index.php'    => 'Home',
    'about.php'    => 'About Us',
    'services.php' => 'Services',
    'projects.php' => 'Portfolio',
    'shop.php'     => 'Materials Shop',
    'contact.php'  => 'Contact Us'
];

$isLoggedIn = !empty($_SESSION['customer_id']);

$accountUrl = $isLoggedIn
    ? $baseUrl . '/customer-dashboard.php'
    : $baseUrl . '/login.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?>
        | DenoFix Waterproof
    </title>

    <meta name="description"
          content="Professional waterproofing, epoxy flooring and construction solutions in Kenya.">

    <meta name="theme-color" content="#101d35">

    <link rel="stylesheet" href="<?php echo $baseUrl; ?>/assets/css/style.css">

    <style>
        .df-topbar {
            background: #101d35;
            color: #ffffff;
            font-size: 12px;
            letter-spacing: 1px;
        }

        .df-topbar-inner {
            max-width: 1240px;
            margin: auto;
            padding: 10px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }

        .df-topbar a {
            color: #e5bd70;
            text-decoration: none;
            font-weight: 700;
        }

        .df-header {
            background: #ffffff;
            position: relative;
            z-index: 1000;
            border-bottom: 1px solid #e9edf2;
            box-shadow: 0 5px 20px rgba(16, 29, 53, .06);
        }

        .df-header-inner {
            max-width: 1240px;
            min-height: 88px;
            padding: 12px 24px;
            margin: auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 25px;
        }

        .df-logo {
            display: flex;
            flex-direction: column;
            text-decoration: none;
            line-height: 1;
            flex-shrink: 0;
        }

        .df-logo-name {
            font-size: 31px;
            font-weight: 900;
            letter-spacing: -1.5px;
            color: #101d35;
        }

        .df-logo-name span {
            color: #c89b45;
        }

        .df-logo-subtitle {
            margin-top: 6px;
            color: #687386;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 4px;
        }

        .df-navigation {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 25px;
        }

        .df-navigation a {
            position: relative;
            color: #27354a;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            padding: 12px 0;
            transition: color .25s ease;
        }

        .df-navigation a:hover,
        .df-navigation a.active {
            color: #c4933e;
        }

        .df-navigation a.active::after {
            content: "";
            position: absolute;
            left: 0;
            bottom: 3px;
            width: 100%;
            height: 2px;
            background: #c4933e;
        }

        .df-header-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }

        .df-account-button,
        .df-cart-button {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            min-height: 43px;
            padding: 0 17px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 800;
            transition: all .25s ease;
        }

        .df-account-button {
            background: #101d35;
            color: #ffffff;
            border: 1px solid #101d35;
        }

        .df-account-button:hover {
            background: #c4933e;
            border-color: #c4933e;
        }

        .df-cart-button {
            color: #101d35;
            border: 1px solid #dce2ea;
            background: #ffffff;
        }

        .df-cart-button:hover {
            border-color: #c4933e;
            color: #c4933e;
        }

        .df-menu-toggle {
            display: none;
            width: 43px;
            height: 43px;
            border: 1px solid #e1e6ed;
            background: #ffffff;
            color: #101d35;
            border-radius: 5px;
            font-size: 23px;
            cursor: pointer;
        }

        @media (max-width: 1050px) {
            .df-header-inner {
                gap: 15px;
            }

            .df-navigation {
                gap: 15px;
            }

            .df-navigation a {
                font-size: 12px;
            }

            .df-account-button,
            .df-cart-button {
                padding: 0 12px;
            }
        }

        @media (max-width: 850px) {
            .df-header-inner {
                min-height: 76px;
                flex-wrap: wrap;
            }

            .df-menu-toggle {
                display: block;
                order: 3;
            }

            .df-header-actions {
                margin-left: auto;
            }

            .df-navigation {
                display: none;
                order: 4;
                flex-direction: column;
                align-items: stretch;
                width: 100%;
                gap: 0;
                padding: 10px 0 15px;
                border-top: 1px solid #edf0f4;
            }

            .df-navigation.open {
                display: flex;
            }

            .df-navigation a {
                padding: 14px 8px;
                border-bottom: 1px solid #f0f2f5;
                font-size: 14px;
            }

            .df-navigation a.active::after {
                display: none;
            }
        }

        @media (max-width: 520px) {
            .df-topbar-inner {
                padding: 9px 15px;
                font-size: 10px;
            }

            .df-header-inner {
                padding: 12px 15px;
                gap: 9px;
            }

            .df-logo-name {
                font-size: 25px;
            }

            .df-logo-subtitle {
                font-size: 9px;
                letter-spacing: 3px;
            }

            .df-account-button,
            .df-cart-button {
                min-height: 38px;
                padding: 0 10px;
                font-size: 11px;
            }

            .df-header-actions {
                gap: 6px;
            }

            .df-menu-toggle {
                width: 38px;
                height: 38px;
            }
        }

        @media (max-width: 360px) {
            .df-account-button {
                display: none;
            }
        }
    </style>
</head>

<body>

<!-- Top contact bar -->
<div class="df-topbar">
    <div class="df-topbar-inner">
        <span>FLOORING &amp; WATERPROOFING</span>

        <a href="tel:+254788662850">
            Call Us: 0788 662 850
        </a>
    </div>
</div>

<!-- Main website header -->
<header class="df-header">
    <div class="df-header-inner">

        <a href="<?php echo $baseUrl; ?>/index.php" class="df-logo">
            <span class="df-logo-name">Deno<span>Fix</span></span>
            <span class="df-logo-subtitle">WATERPROOF</span>
        </a>

        <button
            type="button"
            class="df-menu-toggle"
            id="dfMenuToggle"
            aria-label="Open navigation menu"
            aria-expanded="false"
            aria-controls="dfNavigation">
            ☰
        </button>

        <nav class="df-navigation" id="dfNavigation">
            <?php foreach ($navigation as $file => $label): ?>
                <a
                    href="<?php echo $baseUrl . '/' . $file; ?>"
                    class="<?php echo $currentPage === $file ? 'active' : ''; ?>"
                    <?php echo $currentPage === $file ? 'aria-current="page"' : ''; ?>>
                    <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="df-header-actions">

            <a href="<?php echo $accountUrl; ?>" class="df-account-button">
                <?php echo $isLoggedIn ? 'My Account' : 'Sign In'; ?>
            </a>

            <a href="<?php echo $baseUrl; ?>/cart.php" class="df-cart-button">
                Cart
            </a>

        </div>

    </div>
</header>

<main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const menuButton = document.getElementById('dfMenuToggle');
    const navigation = document.getElementById('dfNavigation');

    if (!menuButton || !navigation) {
        return;
    }

    menuButton.addEventListener('click', function () {
        const isOpen = navigation.classList.toggle('open');

        menuButton.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        menuButton.setAttribute(
            'aria-label',
            isOpen ? 'Close navigation menu' : 'Open navigation menu'
        );

        menuButton.textContent = isOpen ? '×' : '☰';
    });

    navigation.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', function () {
            navigation.classList.remove('open');
            menuButton.setAttribute('aria-expanded', 'false');
            menuButton.setAttribute('aria-label', 'Open navigation menu');
            menuButton.textContent = '☰';
        });
    });
});
</script>
