<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url, true, 303);
    exit;
}

function app_url(array $query = []): string
{
    $base = defined('NATIVE_BASE_URL') ? NATIVE_BASE_URL : '';
    return $base . '/' . ($query === [] ? '' : '?' . http_build_query($query));
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function require_csrf(): void
{
    $token = (string) ($_POST['_token'] ?? '');
    if (!hash_equals(csrf_token(), $token)) {
        throw new RuntimeException('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba kembali.');
    }
}

function upload_file(string $field, string $folder): ?string
{
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $upload = $_FILES[$field];
    if ($upload['error'] !== UPLOAD_ERR_OK || $upload['size'] > 5 * 1024 * 1024) {
        throw new InvalidArgumentException('Ukuran file maksimal 5 MB dan unggahan harus berhasil.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime])) {
        throw new InvalidArgumentException('File harus berupa gambar JPG, PNG, atau WEBP.');
    }
    $publicRoot = (defined('NATIVE_BASE_URL') && NATIVE_BASE_URL !== '')
        ? PROJECT_ROOT . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'native'
        : NATIVE_ROOT . DIRECTORY_SEPARATOR . 'public';
    $directory = $publicRoot . DIRECTORY_SEPARATOR . $folder;
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new RuntimeException('Folder unggahan tidak dapat disiapkan.');
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($upload['tmp_name'], $directory . DIRECTORY_SEPARATOR . $filename)) {
        throw new RuntimeException('File gagal disimpan. Periksa izin folder penyimpanan.');
    }
    return $folder . '/' . $filename;
}

function img_url(?string $path): ?string
{
    if ($path === null || !preg_match('/\Auploads\/[a-f0-9]{32}\.(jpg|png|webp)\z/', $path)) {
        return null;
    }
    return (defined('NATIVE_BASE_URL') ? NATIVE_BASE_URL : '') . '/' . $path;
}

function scalar_query(PDO $db, string $sql): int
{
    $statement = $db->prepare($sql);
    $statement->execute();
    return (int) $statement->fetchColumn();
}
