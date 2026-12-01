<?php
require_once __DIR__ . '/db.php';

const USER_ROLES = [
    'Member' => 'Member',
    'Restaurant' => 'Restaurant owner',
    'Admin' => 'Admin',
];

function getUsers(string $role = '', string $search = ''): array
{
    $sql = 'SELECT u.user_id AS id, u.username, u.first_name, u.last_name, u.email, u.role, u.created_at,
                   (SELECT COUNT(*) FROM review v WHERE v.user_id = u.user_id) AS review_count,
                   (SELECT COUNT(*) FROM follow f WHERE f.user_id = u.user_id) AS follow_count,
                   (SELECT COUNT(*) FROM restaurants r WHERE r.owner_user_id = u.user_id) AS restaurant_count
            FROM users u WHERE 1 = 1';
    $params = [];

    if (isset(USER_ROLES[$role])) {
        $sql .= ' AND u.role = ?';
        $params[] = $role;
    }
    if ($search !== '') {
        $sql .= " AND (u.username LIKE ? OR u.email LIKE ? OR (u.first_name || ' ' || u.last_name) LIKE ?)";
        array_push($params, "%$search%", "%$search%", "%$search%");
    }

    $statement = db()->prepare($sql . ' ORDER BY u.role, u.last_name, u.first_name');
    $statement->execute($params);
    return $statement->fetchAll();
}

function getUser(int $userId): ?array
{
    $users = db()->prepare(
        'SELECT user_id AS id, username, first_name, last_name, email, role, created_at,
                (SELECT COUNT(*) FROM restaurants r WHERE r.owner_user_id = users.user_id) AS restaurant_count,
                (SELECT COUNT(*) FROM review v WHERE v.user_id = users.user_id) AS review_count,
                (SELECT COUNT(*) FROM follow f WHERE f.user_id = users.user_id) AS follow_count
         FROM users WHERE user_id = ?'
    );
    $users->execute([$userId]);
    return $users->fetch() ?: null;
}

function countUsersByRole(): array
{
    $counts = array_fill_keys(array_keys(USER_ROLES), 0);
    foreach (db()->query('SELECT role, COUNT(*) AS n FROM users GROUP BY role') as $row) {
        $counts[$row['role']] = (int) $row['n'];
    }
    return $counts;
}

function validateUserInput(array $input, ?int $existingId, array $allowedRoles): array
{
    $data = [];
    foreach (['username', 'first_name', 'last_name', 'email', 'role'] as $field) {
        $value = $input[$field] ?? '';
        $data[$field] = is_string($value) ? trim($value) : '';
    }
    foreach (['password', 'confirm_password'] as $field) {
        $value = $input[$field] ?? '';
        $data[$field] = is_string($value) ? $value : '';
    }

    $errors = [];
    if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $data['username'])) {
        $errors[] = 'Username must be 3–50 characters: letters, numbers, dots or underscores.';
    }
    if ($data['first_name'] === '' || mb_strlen($data['first_name']) > 100) {
        $errors[] = 'Please enter a first name (up to 100 characters).';
    }
    if ($data['last_name'] === '' || mb_strlen($data['last_name']) > 100) {
        $errors[] = 'Please enter a last name (up to 100 characters).';
    }
    if (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false || strlen($data['email']) > 255) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($existingId === null || $data['password'] !== '') {
        if (strlen($data['password']) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        } elseif ($data['password'] !== $data['confirm_password']) {
            $errors[] = 'Passwords do not match.';
        }
    }
    if (!in_array($data['role'], $allowedRoles, true)) {
        $errors[] = 'Please choose an account type.';
    }

    if ($errors === []) {
        $taken = db()->prepare(
            'SELECT
                COALESCE(SUM(username = :username COLLATE NOCASE), 0) AS username_taken,
                COALESCE(SUM(email = :email COLLATE NOCASE), 0) AS email_taken
             FROM users WHERE user_id != :id'
        );
        $taken->execute([':username' => $data['username'], ':email' => $data['email'], ':id' => $existingId ?? 0]);
        $row = $taken->fetch();
        if ((int) $row['username_taken'] > 0) {
            $errors[] = 'That username is already taken.';
        }
        if ((int) $row['email_taken'] > 0) {
            $errors[] = 'An account with that email already exists.';
        }
    }

    return [$data, $errors];
}

function createUser(array $data): int
{
    $statement = db()->prepare(
        'INSERT INTO users (username, first_name, last_name, email, password_hash, role) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $statement->execute([
        $data['username'], $data['first_name'], $data['last_name'], $data['email'],
        password_hash($data['password'], PASSWORD_DEFAULT), $data['role'],
    ]);
    return (int) db()->lastInsertId();
}

function updateUser(int $userId, array $data): void
{
    $sql = 'UPDATE users SET username = ?, first_name = ?, last_name = ?, email = ?, role = ?';
    $params = [$data['username'], $data['first_name'], $data['last_name'], $data['email'], $data['role']];
    if ($data['password'] !== '') {
        $sql .= ', password_hash = ?';
        $params[] = password_hash($data['password'], PASSWORD_DEFAULT);
    }
    $params[] = $userId;
    db()->prepare($sql . ' WHERE user_id = ?')->execute($params);
}

function deleteUser(int $userId): void
{
    $db = db();
    $db->beginTransaction();
    try {
        foreach (['review', 'follow', 'users'] as $table) {
            $db->prepare("DELETE FROM $table WHERE user_id = ?")->execute([$userId]);
        }
        $db->commit();
    } catch (Throwable $exception) {
        $db->rollBack();
        throw $exception;
    }
}
