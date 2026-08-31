<?php
require __DIR__ . '/db.php';

$method = $_SERVER['REQUEST_METHOD'];

// GET: daftar user — admin saja
if ($method === 'GET') {
    require_admin();
    $rows = $pdo->query("
        SELECT u.id, u.username, u.role, u.cabang_id, c.nama AS cabang_nama
        FROM users u
        LEFT JOIN cabang c ON c.id = u.cabang_id
        ORDER BY u.role ASC, c.nama ASC, u.username ASC
    ")->fetchAll();
    echo json_encode($rows);
    exit;
}

// POST: tambah user baru — admin saja
if ($method === 'POST') {
    require_admin();
    $body = json_input();
    $username = trim($body['username'] ?? '');
    $password = $body['password'] ?? '';
    $role = ($body['role'] ?? 'user') === 'admin' ? 'admin' : 'user';
    $cabang_id = $role === 'admin' ? null : (int)($body['cabang_id'] ?? 0);

    if ($username === '' || $password === '') {
        http_response_code(400); echo json_encode(['error' => 'Username & password wajib diisi']); exit;
    }
    if ($role === 'user' && !$cabang_id) {
        http_response_code(400); echo json_encode(['error' => 'Pilih cabang untuk user staf']); exit;
    }

    $dup = $pdo->prepare("SELECT id FROM users WHERE LOWER(username) = LOWER(?)");
    $dup->execute([$username]);
    if ($dup->fetch()) { http_response_code(409); echo json_encode(['error' => 'Username sudah dipakai']); exit; }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("INSERT INTO users (username, password, role, cabang_id) VALUES (?, ?, ?, ?)");
    $stmt->execute([$username, $hash, $role, $cabang_id ?: null]);
    echo json_encode(['id' => $pdo->lastInsertId(), 'username' => $username, 'role' => $role]);
    exit;
}

// DELETE: hapus user — admin saja, tidak boleh hapus akun sendiri
if ($method === 'DELETE') {
    require_admin();
    $body = json_input();
    $id = (int)($body['id'] ?? 0);
    if (!$id) { http_response_code(400); echo json_encode(['error' => 'ID wajib diisi']); exit; }
    if ($id === (int)$_SESSION['user_id']) {
        http_response_code(400); echo json_encode(['error' => 'Tidak bisa hapus akun sendiri']); exit;
    }

    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(['message' => 'User dihapus']);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method tidak didukung']);
