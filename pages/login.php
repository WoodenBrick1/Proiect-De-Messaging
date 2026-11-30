<?php

session_start();
require_once __DIR__ . '/../database/connection.php';

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!is_string($csrfToken) ||
        !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        http_response_code(400);
        $errorMessage = 'Invalid form submission. Refresh the page and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        if (!is_string($username) || !is_string($password) ||
            trim($username) === '' || $password === '') {
            $errorMessage = 'Enter a username and password.';
        } elseif (strlen(trim($username)) > 50) {
            $errorMessage = 'Usernames must be 50 characters or fewer.';
        } else {
            try {
                $db = databaseConnection();

                if ($action === 'register') {
                    if (strlen($password) < 8) {
                        $errorMessage = 'Passwords must be at least 8 characters.';
                    } else {
                        $db->beginTransaction();
                        $userStatement = $db->prepare(
                            'INSERT INTO users (username)
                             VALUES (:username)
                             RETURNING id'
                        );
                        $userStatement->execute(['username' => trim($username)]);
                        $userId = (int) $userStatement->fetchColumn();

                        $credentialStatement = $db->prepare(
                            'INSERT INTO user_credentials (user_id, password_hash)
                             VALUES (:user_id, :password_hash)'
                        );
                        $credentialStatement->execute([
                            'user_id' => $userId,
                            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                        ]);
                    }
                } elseif ($action === 'login') {
                    $statement = $db->prepare(
                        'SELECT u.id, u.username, uc.password_hash
                         FROM users u
                         JOIN user_credentials uc ON uc.user_id = u.id
                         WHERE u.username = :username'
                    );
                    $statement->execute(['username' => trim($username)]);
                    $user = $statement->fetch();

                    if ($user && password_verify($password, $user['password_hash'])) {
                        session_regenerate_id(true);
                        $_SESSION['user_id'] = (int) $user['id'];
                        $_SESSION['username'] = $user['username'];
                        header('Location: chat-rooms.php');
                        exit;
                    }
                    $errorMessage = 'Invalid username or password.';
                } else {
                    http_response_code(400);
                    $errorMessage = 'Choose login or register.';
                }

                if ($action === 'register' && $errorMessage === '') {
                    $db->commit();
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $userId;
                    $_SESSION['username'] = trim($username);
                    header('Location: chat-rooms.php');
                    exit;
                }
            } catch (PDOException $error) {
                if (isset($db) && $db->inTransaction()) {
                    $db->rollBack();
                }
                if ($error->getCode() === '23505') {
                    $errorMessage = 'That username is already in use.';
                } else {
                    error_log($error->getMessage());
                    http_response_code(500);
                    $errorMessage = 'The database operation failed.';
                }
            } catch (RuntimeException $error) {
                error_log($error->getMessage());
                http_response_code(500);
                $errorMessage = 'Could not connect to the PostgreSQL database.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../styles/universal.css">
    <link rel="stylesheet" href="../styles/login.css">
    <title>Log In</title>
</head>
<body>
    <?php include '../components/header.php' ?>

    <main class="auth-main">
        <?php if (isset($_SESSION['user_id'])): ?>
            <section class="auth-card">
                <div class="auth-mark" aria-hidden="true">M</div>
                <p class="auth-eyebrow">MESSAGING APP</p>
                <h1 class="auth-title">You’re signed in</h1>
                <p class="auth-copy">
                    Welcome, <strong><?= htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8') ?></strong>.
                    Use the Log out button in the header to end your session.
                </p>
            </section>
        <?php else: ?>
            <section class="auth-card">
                <div class="auth-mark" aria-hidden="true">M</div>
                <p class="auth-eyebrow">MESSAGING APP</p>
                <h1 class="auth-title">Join the conversation</h1>
                <p class="auth-copy">Sign in to continue, or create an account to get started.</p>

                <?php if ($errorMessage !== ''): ?>
                    <p class="auth-error" role="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <form method="post" class="auth-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <label class="auth-field">
                        <span>Username</span>
                        <input name="username" maxlength="50" autocomplete="username" placeholder="Your username" required>
                    </label>
                    <label class="auth-field">
                        <span>Password</span>
                        <input name="password" type="password" autocomplete="current-password" placeholder="Your password" required>
                    </label>
                    <div class="auth-actions">
                        <button class="auth-button auth-button--primary" type="submit" name="action" value="login">Log in</button>
                        <button class="auth-button auth-button--secondary" type="submit" name="action" value="register">Create account</button>
                    </div>
                </form>
                <p class="auth-hint">New here? Choose <strong>Create account</strong>.</p>
            </section>
        <?php endif; ?>
    </main>
    <?php include '../components/footer.php' ?>
</body>
</html>
