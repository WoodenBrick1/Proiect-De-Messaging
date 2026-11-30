<?php

session_start();
require_once __DIR__ . '/../database/connection.php';

$isLoggedIn = isset($_SESSION['user_id']);
if ($isLoggedIn && !isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

try {
    $db = databaseConnection();
    $statement = $db->query(
        'SELECT cr.id AS room_id, cr.name, cr.is_private,
                m.id AS message_id, m.content, u.username
         FROM chat_rooms cr
         LEFT JOIN messages m
            ON m.chat_room_id = cr.id AND NOT cr.is_private
         LEFT JOIN users u ON u.id = m.user_id
         ORDER BY cr.id, m.id'
    );

    $rooms = [];
    foreach ($statement->fetchAll() as $row) {
        $roomId = $row['room_id'];
        if (!isset($rooms[$roomId])) {
            $rooms[$roomId] = [
                'id' => $roomId,
                'name' => $row['name'],
                'private' => in_array(
                    $row['is_private'],
                    [true, 1, '1', 't', 'true'],
                    true
                ),
                'messages' => [],
            ];
        }
        if ($row['message_id'] !== null) {
            $rooms[$roomId]['messages'][] = [
                'user' => $row['username'],
                'message' => $row['content'],
            ];
        }
    }
} catch (RuntimeException $error) {
    error_log($error->getMessage());
    http_response_code(500);
    $databaseError = 'Could not load chat rooms. Check the PostgreSQL configuration.';
    $rooms = [];
}

function escapeHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php if ($isLoggedIn): ?>
        <meta name="csrf-token" content="<?= escapeHtml($_SESSION['csrf_token']) ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="../styles/universal.css">
    <link rel="stylesheet" href="../styles/chat_rooms.css">
    <title>Chat Rooms</title>
</head>
<body>
    <?php include '../components/header.php' ?>

    <main class="chat-main">
        <div class="chat-page-heading">
            <p class="chat-eyebrow">MESSAGING APP</p>
            <h1>Chat rooms</h1>
            <p>Find a room and join the conversation.</p>
        </div>

        <?php if (isset($databaseError)): ?>
            <p class="chat-notice chat-notice--error" role="alert">
                <?= escapeHtml($databaseError) ?>
            </p>
        <?php endif; ?>

        <?php if ($isLoggedIn): ?>
            <section class="room-create">
                <div>
                    <h2>Create a room</h2>
                    <p>Start a new conversation for everyone or make it private.</p>
                </div>
                <form id="create-room-form" class="create-room-form">
                    <label class="chat-field">
                        <span>Room name</span>
                        <input name="name" maxlength="100" placeholder="e.g. Game night" required>
                    </label>
                    <label class="private-toggle">
                        <input name="private" type="checkbox">
                        <span>Private room</span>
                    </label>
                    <div class="chat-field private-password-field" hidden>
                        <label for="new-room-password">Room password</label>
                        <input id="new-room-password" name="password" type="password" autocomplete="new-password">
                    </div>
                    <button class="chat-button chat-button--primary" type="submit">Create room</button>
                    <p class="form-feedback" role="status" aria-live="polite"></p>
                </form>
            </section>
        <?php else: ?>
            <p class="chat-notice">
                <a href="login.php">Log in</a> to create rooms and send messages.
            </p>
        <?php endif; ?>

        <section class="rooms-section" aria-labelledby="rooms-heading">
            <div class="rooms-section-heading">
                <h2 id="rooms-heading">Available rooms</h2>
                <span><?= count($rooms) ?> <?= count($rooms) === 1 ? 'room' : 'rooms' ?></span>
            </div>

            <?php if ($rooms === [] && !isset($databaseError)): ?>
                <p class="chat-notice">No rooms yet. Create one to start chatting.</p>
            <?php endif; ?>

            <div id="chat-rooms">
                <?php foreach ($rooms as $room): ?>
                    <article
                        class="chat-room"
                        data-room-id="<?= escapeHtml((string) $room['id']) ?>"
                        data-private="<?= $room['private'] ? 'true' : 'false' ?>"
                    >
                        <button class="messages-button" type="button" aria-expanded="false">
                            <span><?= escapeHtml($room['name']) ?></span>
                            <?php if ($room['private']): ?>
                                <span class="room-badge">Private</span>
                            <?php else: ?>
                                <span class="room-badge room-badge--public">Public</span>
                            <?php endif; ?>
                            <span class="room-chevron" aria-hidden="true">⌄</span>
                        </button>

                        <div class="room-panel" hidden>
                            <?php if ($room['private']): ?>
                                <form class="private-room-form">
                                    <label class="chat-field">
                                        <span>Enter this room’s password to view messages</span>
                                        <input name="password" type="password" autocomplete="current-password" required>
                                    </label>
                                    <button class="chat-button chat-button--secondary" type="submit">Open room</button>
                                    <p class="form-feedback room-error" role="alert" aria-live="polite"></p>
                                </form>
                            <?php endif; ?>

                            <div class="messages" <?= $room['private'] ? 'hidden' : '' ?>>
                                <div class="message-list" aria-live="polite">
                                    <?php if ($room['messages'] === []): ?>
                                        <p class="empty-messages">No messages yet. Start the conversation.</p>
                                    <?php else: ?>
                                        <?php foreach ($room['messages'] as $message): ?>
                                            <p class="message"><strong><?= escapeHtml($message['user']) ?>:</strong> <span><?= escapeHtml($message['message']) ?></span></p>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>

                                <?php if ($isLoggedIn): ?>
                                    <form class="message-form">
                                        <label class="chat-field">
                                            <span class="visually-hidden">Write a message</span>
                                            <input name="message" maxlength="2000" placeholder="Write a message..." required>
                                        </label>
                                        <button class="chat-button chat-button--primary" type="submit">Send</button>
                                        <p class="form-feedback message-error" role="alert" aria-live="polite"></p>
                                    </form>
                                <?php else: ?>
                                    <p class="send-login-prompt"><a href="login.php">Log in</a> to send a message.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </main>

    <?php include '../components/footer.php' ?>

    <script src="../scripts/chat_rooms.js"></script>
</body>
</html>
