<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../database/connection.php';

try {
    $statement = databaseConnection()->prepare(
        'SELECT id, username
         FROM users
         WHERE id = :id'
    );
    $statement->execute(['id' => $_SESSION['user_id']]);
    $profile = $statement->fetch();

    if (!$profile) {
        error_log('The signed-in session refers to a user that no longer exists.');
        $_SESSION = [];
        session_destroy();
        header('Location: login.php');
        exit;
    }
} catch (RuntimeException $error) {
    error_log($error->getMessage());
    http_response_code(500);
    $databaseError = 'Could not load your profile. Check the PostgreSQL configuration.';
    $profile = null;
}

$profileInitial = 'U';
if ($profile !== null &&
    preg_match('/\A./us', $profile['username'], $initial) === 1) {
    $profileInitial = strtoupper($initial[0]);
}

function escapeProfileValue(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../styles/universal.css">
    <link rel="stylesheet" href="../styles/profile.css">
    <title>Profile</title>
</head>
<body>
    <?php include '../components/header.php' ?>

    <main class="profile-main">
        <div class="profile-heading">
            <p class="profile-eyebrow">MESSAGING APP</p>
            <h1>Your profile</h1>
            <p>Your account information.</p>
        </div>

        <?php if (isset($databaseError)): ?>
            <p class="profile-error" role="alert"><?= escapeProfileValue($databaseError) ?></p>
        <?php elseif ($profile !== null): ?>
            <section class="profile-card" aria-label="Account details">
                <div class="profile-avatar" aria-hidden="true">
                    <?= escapeProfileValue($profileInitial) ?>
                </div>
                <div class="profile-identity">
                    <p class="profile-label">Signed in as</p>
                    <h2><?= escapeProfileValue($profile['username']) ?></h2>
                </div>
                <dl class="profile-details">
                    <div class="profile-detail">
                        <dt>Username</dt>
                        <dd><?= escapeProfileValue($profile['username']) ?></dd>
                    </div>
                    <div class="profile-detail">
                        <dt>Account ID</dt>
                        <dd>#<?= escapeProfileValue((string) $profile['id']) ?></dd>
                    </div>
                </dl>
                <p class="profile-security">
                    Your password is stored as a secure hash and is never displayed here.
                </p>
                <a class="profile-chat-link" href="chat-rooms.php">Go to chat rooms</a>
            </section>
        <?php endif; ?>
    </main>

    <?php include '../components/footer.php' ?>
</body>
</html>
