<?php
function validate_username(string $username): array {
    $username = trim($username);
    if ($username === '' || strlen($username) < 3 || strlen($username) > 50) {
        return [false, 'Username must be 3–50 characters.'];
    }
    if (!preg_match('/^[A-Za-z0-9_.-]+$/', $username)) {
        return [false, 'Only letters, numbers, ., -, _ allowed.'];
    }
    return [true, $username];
}

function validate_password(string $password): array {
    if (strlen($password) < 8) {
        return [false, 'Password must be at least 8 characters.'];
    }
    if (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        return [false, 'Password must contain upper, lower, and number.'];
    }
    return [true, $password];
}

function validate_role(string $role): array {
    $allowed = ['admin','editor','user'];
    if (!in_array($role, $allowed, true)) {
        return [false, 'Invalid role.'];
    }
    return [true, $role];
}
