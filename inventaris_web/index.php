<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Barang.php';
require_once __DIR__ . '/controllers/BarangController.php';

/**
 * Helper global: escape HTML.
 */
function e(null|string|int|float $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Helper global: hitung status stok (fitur pengayaan).
 *
 * @return array{0:string,1:string} [label, kelas-badge]
 */
function statusStok(int $jumlah, int $stokMinimum): array
{
    if ($jumlah === 0) {
        return ['Habis', 'danger'];
    }
    if ($jumlah < $stokMinimum) {
        return ['Stok Rendah', 'warning'];
    }

    return ['Aman', 'success'];
}

$controller = new BarangController();
$action     = $_GET['action'] ?? 'index';

switch ($action) {
    case 'store':
        $controller->store();
        break;

    case 'edit':
        $controller->edit();
        break;

    case 'update':
        $controller->update();
        break;

    case 'delete':
        $controller->delete();
        break;

    case 'index':
    default:
        $controller->index();
        break;
}