<?php
/**
 * Bootstrap sesi, autentikasi, CSRF, pesan flash, dan helper umum.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrfToken(), $token)) {
        http_response_code(403);
        die('Permintaan tidak valid (CSRF token mismatch).');
    }
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function requireLogin(): array
{
    $user = currentUser();
    if (!$user) {
        setFlash('warning', 'Silakan login terlebih dahulu.');
        redirect('login.php');
    }
    return $user;
}

function requireRole(array $allowedRoles): array
{
    $user = requireLogin();
    if (!in_array($user['role'], $allowedRoles, true)) {
        setFlash('danger', 'Anda tidak memiliki hak akses ke halaman tersebut.');
        redirect('index.php');
    }
    return $user;
}

function unreadNotificationCount(PDO $pdo, int $idPengguna): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifikasi WHERE id_pengguna = ? AND status_baca = 0');
    $stmt->execute([$idPengguna]);
    return (int)$stmt->fetchColumn();
}

function handleFileUpload(string $fieldName, string $subDir): ?string
{
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Gagal mengunggah berkas (kode error: ' . $_FILES[$fieldName]['error'] . ').');
    }

    $ext = strtolower(pathinfo($_FILES[$fieldName]['name'], PATHINFO_EXTENSION));
    $allowed = ['pdf', 'doc', 'docx', 'png', 'jpg', 'jpeg'];
    if (!in_array($ext, $allowed, true)) {
        throw new RuntimeException('Format berkas tidak didukung. Gunakan PDF/DOC/DOCX/PNG/JPG.');
    }

    $targetDir = __DIR__ . '/../uploads/' . $subDir;
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $safeName = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destPath = $targetDir . '/' . $safeName;
    if (!move_uploaded_file($_FILES[$fieldName]['tmp_name'], $destPath)) {
        throw new RuntimeException('Tidak dapat menyimpan berkas ke folder uploads.');
    }

    return 'uploads/' . $subDir . '/' . $safeName;
}
