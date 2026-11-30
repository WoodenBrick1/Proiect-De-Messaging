<?php

session_start();
header('Content-Type: application/json; charset=utf-8');

function respond(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function isPrivateRoom(mixed $value): bool
{
    return in_array($value, [true, 1, '1', 't', 'true'], true);
}

function positiveId(mixed $value): ?int
{
    if ((!is_string($value) && !is_int($value)) ||
        !ctype_digit((string) $value)) {
        return null;
    }

    $id = filter_var(
        $value,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    return $id === false ? null : $id;
}

function getRoom(PDO $db, int $roomId): ?array
{
    $roomQuery = $db->prepare(
        'SELECT id, name, is_private, password_hash
         FROM chat_rooms
         WHERE id = :id'
    );
    $roomQuery->execute(['id' => $roomId]);
    $room = $roomQuery->fetch();

    if (!$room) {
        return null;
    }

    $room['is_private'] = isPrivateRoom($room['is_private']);
    $messageQuery = $db->prepare(
        'SELECT m.id, m.user_id, m.chat_room_id AS room_id, m.content,
                m.created_at, u.username AS "user"
         FROM messages m
         JOIN users u ON u.id = m.user_id
         WHERE m.chat_room_id = :room_id
         ORDER BY m.id'
    );
    $messageQuery->execute(['room_id' => $roomId]);
    $room['messages'] = array_map(
        static function (array $message): array {
            $message['message'] = $message['content'];
            return $message;
        },
        $messageQuery->fetchAll()
    );
    return $room;
}

function checkPrivateRoomPassword(array $room, mixed $password): bool
{
    return !$room['is_private'] ||
        (is_string($password) &&
            password_verify($password, $room['password_hash']));
}

try {
    require_once __DIR__ . '/database/connection.php';
    $db = databaseConnection();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        if (isset($_GET['id'])) {
            $roomId = positiveId($_GET['id']);
            if ($roomId === null) {
                respond(400, ['error' => 'Invalid room id']);
            }

            $room = getRoom($db, $roomId);
            if ($room === null) {
                respond(404, ['error' => 'Room not found']);
            }
            if ($room['is_private']) {
                respond(403, [
                    'error' => 'Use POST action read_room to access a private room'
                ]);
            }

            unset($room['password_hash']);
            respond(200, $room);
        }

        $rooms = $db->query(
            'SELECT id, name, is_private
             FROM chat_rooms
             ORDER BY id'
        )->fetchAll();
        foreach ($rooms as &$room) {
            $room['is_private'] = isPrivateRoom($room['is_private']);
        }
        unset($room);

        $messagesByRoom = [];
        $messages = $db->query(
            'SELECT m.id, m.user_id, m.chat_room_id AS room_id, m.content,
                    m.created_at, u.username AS "user"
             FROM messages m
             JOIN users u ON u.id = m.user_id
             JOIN chat_rooms cr ON cr.id = m.chat_room_id
             WHERE NOT cr.is_private
             ORDER BY m.chat_room_id, m.id'
        )->fetchAll();
        foreach ($messages as $message) {
            $message['message'] = $message['content'];
            $messagesByRoom[$message['room_id']][] = $message;
        }

        foreach ($rooms as &$room) {
            $room['messages'] = $room['is_private']
                ? []
                : ($messagesByRoom[$room['id']] ?? []);
        }
        unset($room);

        respond(200, $rooms);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: GET, POST');
        respond(405, ['error' => 'Method not allowed']);
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        respond(400, ['error' => 'Invalid JSON request']);
    }

    $action = $input['action'] ?? '';
    if (in_array($action, ['create_room', 'add_message'], true)) {
        if (!isset($_SESSION['user_id'])) {
            respond(401, ['error' => 'Log in before changing chat rooms']);
        }

        $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!is_string($csrfToken) ||
            !isset($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
            respond(403, ['error' => 'Invalid form token. Refresh the page and try again.']);
        }
    }

    if ($action === 'read_room') {
        $roomId = positiveId($input['room_id'] ?? null);
        if ($roomId === null) {
            respond(400, ['error' => 'A valid room_id is required']);
        }

        $room = getRoom($db, $roomId);
        if ($room === null) {
            respond(404, ['error' => 'Room not found']);
        }
        if (!checkPrivateRoomPassword($room, $input['password'] ?? null)) {
            respond(403, ['error' => 'Incorrect room password']);
        }

        unset($room['password_hash']);
        respond(200, $room);
    }

    if ($action === 'create_room') {
        $name = $input['name'] ?? null;
        $isPrivate = $input['private'] ?? false;
        $password = $input['password'] ?? null;

        if (!is_string($name) || trim($name) === '') {
            respond(400, ['error' => 'Room name is required']);
        }
        $name = trim($name);
        if (preg_match('/\A.{1,100}\z/us', $name) !== 1) {
            respond(400, ['error' => 'Room names must be at most 100 characters']);
        }
        if (!is_bool($isPrivate) ||
            ($isPrivate && (!is_string($password) || $password === ''))) {
            respond(400, [
                'error' => 'Valid privacy settings and a password for private rooms are required'
            ]);
        }

        $passwordHash = $isPrivate
            ? password_hash($password, PASSWORD_DEFAULT)
            : null;
        $statement = $db->prepare(
            'INSERT INTO chat_rooms (name, is_private, password_hash)
             VALUES (:name, :is_private, :password_hash)
             RETURNING id'
        );
        $statement->execute([
            'name' => $name,
            'is_private' => $isPrivate ? 'true' : 'false',
            'password_hash' => $passwordHash,
        ]);
        respond(201, [
            'id' => (int) $statement->fetchColumn(),
            'name' => $name,
            'is_private' => $isPrivate,
            'messages' => [],
        ]);
    }

    if ($action === 'add_message') {
        $userId = $_SESSION['user_id'] ?? null;

        $roomId = $input['room_id'] ?? null;
        $content = $input['message'] ?? null;
        $roomId = positiveId($roomId);
        if ($roomId === null ||
            !is_string($content) || trim($content) === '') {
            respond(400, ['error' => 'room_id and message are required']);
        }
        $content = trim($content);
        if (preg_match('/\A.{1,2000}\z/us', $content) !== 1) {
            respond(400, ['error' => 'Messages must be at most 2000 characters']);
        }

        $roomQuery = $db->prepare(
            'SELECT id, is_private, password_hash
             FROM chat_rooms
             WHERE id = :id'
        );
        $roomQuery->execute(['id' => $roomId]);
        $room = $roomQuery->fetch();
        if (!$room) {
            respond(404, ['error' => 'Room not found']);
        }
        $room['is_private'] = isPrivateRoom($room['is_private']);
        if (!checkPrivateRoomPassword($room, $input['room_password'] ?? null)) {
            respond(403, ['error' => 'Incorrect room password']);
        }

        $statement = $db->prepare(
            'INSERT INTO messages (user_id, chat_room_id, content)
             VALUES (:user_id, :room_id, :content)
             RETURNING id, user_id, chat_room_id AS room_id, content, created_at'
        );
        $statement->execute([
            'user_id' => $userId,
            'room_id' => $roomId,
            'content' => $content,
        ]);
        $message = $statement->fetch();
        $message['user'] = $_SESSION['username'] ?? '';
        $message['message'] = $message['content'];

        respond(201, $message);
    }

    respond(400, [
        'error' => 'Use action: read_room, create_room or add_message'
    ]);
} catch (PDOException $error) {
    error_log($error->getMessage());
    respond(500, ['error' => 'The database operation failed']);
} catch (RuntimeException $error) {
    error_log($error->getMessage());
    respond(500, ['error' => 'Could not connect to the PostgreSQL database']);
}
