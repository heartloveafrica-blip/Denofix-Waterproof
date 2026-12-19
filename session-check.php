
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

echo "<h2>DenoFix Session Test</h2>";

echo "<p>Session ID: " . htmlspecialchars(session_id()) . "</p>";

echo "<p>Customer ID: ";
echo htmlspecialchars($_SESSION["customer_id"] ?? "NOT SET");
echo "</p>";

echo "<p>Customer Name: ";
echo htmlspecialchars($_SESSION["customer_name"] ?? "NOT SET");
echo "</p>";

echo "<p>Customer Email: ";
echo htmlspecialchars($_SESSION["customer_email"] ?? "NOT SET");
echo "</p>";
?>
