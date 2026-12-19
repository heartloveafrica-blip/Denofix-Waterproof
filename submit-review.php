
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/database.php';

/*
|--------------------------------------------------------------------------
| REDIRECT WITH FEEDBACK MESSAGE
|--------------------------------------------------------------------------
*/

function df_review_redirect(string $type, string $message): void
{
    $_SESSION['review_flash'] = [
        'type' => $type,
        'message' => $message
    ];

    header('Location: index.php#customer-feedback');
    exit;
}

/*
|--------------------------------------------------------------------------
| ACCEPT POST REQUESTS ONLY
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php#customer-feedback');
    exit;
}

/*
|--------------------------------------------------------------------------
| VERIFY CSRF TOKEN
|--------------------------------------------------------------------------
*/

$submittedToken = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['review_csrf_token'] ?? '';

if (
    !is_string($submittedToken) ||
    !is_string($sessionToken) ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $submittedToken)
) {
    df_review_redirect(
        'error',
        'Your submission could not be verified. Please refresh the homepage and try again.'
    );
}

/*
|--------------------------------------------------------------------------
| VALIDATE CUSTOMER INFORMATION
|--------------------------------------------------------------------------
*/

$customerName = trim((string)($_POST['customer_name'] ?? ''));
$comment = trim((string)($_POST['comment'] ?? ''));
$ratingInput = $_POST['rating'] ?? '';

if ($customerName === '') {
    df_review_redirect('error', 'Please enter your name.');
}

if (strlen($customerName) > 120) {
    df_review_redirect(
        'error',
        'Your name is too long. Please use no more than 120 characters.'
    );
}

if ($comment === '') {
    df_review_redirect('error', 'Please write your feedback before submitting.');
}

if (strlen($comment) < 5) {
    df_review_redirect(
        'error',
        'Your feedback must contain at least 5 characters.'
    );
}

if (strlen($comment) > 12000) {
    df_review_redirect(
        'error',
        'Your feedback is too long. Please shorten it.'
    );
}

$rating = filter_var(
    $ratingInput,
    FILTER_VALIDATE_INT,
    [
        'options' => [
            'min_range' => 1,
            'max_range' => 5
        ]
    ]
);

if ($rating === false) {
    df_review_redirect(
        'error',
        'Please select a rating between 1 and 5 stars.'
    );
}

/*
|--------------------------------------------------------------------------
| SAVE REVIEW AS PENDING
|--------------------------------------------------------------------------
*/

try {

    $statement = $pdo->prepare("
        INSERT INTO reviews (
            customer_name,
            rating,
            comment,
            approved,
            status
        ) VALUES (
            :customer_name,
            :rating,
            :comment,
            0,
            'Pending'
        )
    ");

    $statement->execute([
        ':customer_name' => $customerName,
        ':rating' => $rating,
        ':comment' => $comment
    ]);

    $_SESSION['review_csrf_token'] = bin2hex(random_bytes(32));

    df_review_redirect(
        'success',
        'Thank you for sharing your experience! Your feedback has been submitted successfully and will appear on our website after approval.'
    );

} catch (PDOException $e) {

    error_log(
        'DenoFix customer review submission error: ' . $e->getMessage()
    );

    df_review_redirect(
        'error',
        'We could not submit your feedback at this time. Please try again later.'
    );
}
