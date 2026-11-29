<?php
declare(strict_types=1);

/**
 * Variabel dari BarangController::render():
 * @var array       $data
 * @var array       $stats
 * @var array       $filters
 * @var array|null  $editData
 * @var array       $errors
 * @var array       $old
 * @var array       $kategoriOptions
 * @var string|null $success
 * @var string|null $error
 */

$isEdit      = $editData !== null;
$errorList   = is_array($errors) ? $errors : [];
$autoOpen    = $isEdit || !empty($errorList);
$currentSort = $filters['sort'] ?? 'id';
$currentOrder = strtoupper($filters['order'] ?? 'ASC') === 'DESC' ? 'DESC' : 'ASC';

// Nilai field form: prioritaskan old input (saat validasi gagal), lalu data edit.
$val = static function (string $key, string|int $default = '') use ($old, $editData): string|int {
    if (is_array($old) && array_key_exists($key, $old)) {
        return $old[$key];
    }
    if (is_array($editData) && array_key_exists($key, $editData)) {
        return $editData[$key];
    }
    return $default;
};

$formAction  = $isEdit
    ? 'index.php?action=update&id=' . (int) $editData['id']
    : 'index.php?action=store';
$modalTitle  = $isEdit ? 'Edit Barang' : 'Tambah Barang';
$submitLabel = $isEdit ? 'Simpan Perubahan' : 'Simpan Barang';

// Parameter filter aktif (untuk link sorting di header tabel).
$baseParams = array_filter([
    'search'     => $filters['search'] ?? '',
    'kategori'   => $filters['kategori'] ?? '',
    'kondisi'    => $filters['kondisi'] ?? '',
    'tgl_dari'   => $filters['tgl_dari'] ?? '',
    'tgl_sampai' => $filters['tgl_sampai'] ?? '',
], static fn ($v) => $v !== '' && $v !== null);

$sortUrl = static function (string $col) use ($baseParams, $currentSort, $currentOrder): string {
    $order = ($currentSort === $col && $currentOrder === 'ASC') ? 'DESC' : 'ASC';
    $p = $baseParams;
    $p['sort']  = $col;
    $p['order'] = $order;
    return 'index.php?' . http_build_query($p);
};

$sortArrow = static function (string $col) use ($currentSort, $currentOrder): string {
    if ($currentSort !== $col) {
        return '<span class="sort-ind">&#8597;</span>';
    }
    return $currentOrder === 'ASC'
        ? '<span class="sort-ind active">&#8593;</span>'
        : '<span class="sort-ind active">&#8595;</span>';
};

$flashPayload = static function (?string $msg): string {
    return json_encode($msg, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Inventaris web
    </title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<div class="app">

    <!-- ================= TOPBAR ================= -->
    <header class="topbar">
        <div class="brand">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 7l9-4 9 4-9 4-9-4z"></path>
                    <path d="M3 7v10l9 4 9-4V7"></path>
                    <path d="M12 11v10"></path>
                </svg>
            </span>
            <div class="brand-text">
                <span class="brand-title">Inventaris web</span>
                <span class="brand-sub">PHP WEB</span>
            </div>
        </div>

        <div class="topbar-actions">
            <button type="button" class="btn btn-primary" id="addBtn">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"></path></svg>
                Tambah Barang
            </button>
        </div>
    </header>

    <main class="content">

        <?php if (!empty($errorList)): ?>
            <div class="banner banner-error" role="alert">
                <strong>Periksa kembali input Anda:</strong>
                <ul>
                    <?php foreach ($errorList as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- ================= STATISTIK ================= -->
        <section class="stats">
            <article class="stat">
                <span class="stat-label">Jenis Barang</span>
                <span class="stat-value"><?= e($stats['jenis']) ?></span>
                <span class="stat-dot dot-blue" aria-hidden="true"></span>
            </article>
            <article class="stat">
                <span class="stat-label">Total Unit</span>
                <span class="stat-value"><?= e($stats['total']) ?></span>
                <span class="stat-dot dot-indigo" aria-hidden="true"></span>
            </article>
            <article class="stat">
                <span class="stat-label">Kondisi Baik</span>
                <span class="stat-value"><?= e($stats['baik']) ?></span>
                <span class="stat-dot dot-green" aria-hidden="true"></span>
            </article>
            <article class="stat">
                <span class="stat-label">Kondisi Rusak</span>
                <span class="stat-value"><?= e($stats['rusak']) ?></span>
                <span class="stat-dot dot-red" aria-hidden="true"></span>
            </article>
        </section>

        <!-- ================= FILTER ================= -->
        <section class="toolbar">
            <form method="get" action="index.php" class="filter-form" id="filterForm">
                <input type="hidden" name="sort" value="<?= e($currentSort) ?>">
                <input type="hidden" name="order" value="<?= e($currentOrder) ?>">

                <div class="field field-search">
                    <label for="search">Cari nama</label>
                    <input type="text" id="search" name="search" value="<?= e($filters['search'] ?? '') ?>" placeholder="Cari nama barang...">
                </div>

                <div class="field">
                    <label for="filter-kategori">Kategori</label>
                    <select id="filter-kategori" name="kategori">
                        <option value="">Semua</option>
                        <?php foreach ($kategoriOptions as $opt): ?>
                            <option value="<?= e($opt) ?>" <?= ($filters['kategori'] ?? '') === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="filter-kondisi">Kondisi</label>
                    <select id="filter-kondisi" name="kondisi">
                        <option value="">Semua</option>
                        <option value="Baik" <?= ($filters['kondisi'] ?? '') === 'Baik' ? 'selected' : '' ?>>Baik</option>
                        <option value="Rusak" <?= ($filters['kondisi'] ?? '') === 'Rusak' ? 'selected' : '' ?>>Rusak</option>
                    </select>
                </div>

                <div class="field">
                    <label for="tgl_dari">Dari tanggal</label>
                    <input type="date" id="tgl_dari" name="tgl_dari" max="<?= date('Y-m-d') ?>" value="<?= e($filters['tgl_dari'] ?? '') ?>">
                </div>

                <div class="field">
                    <label for="tgl_sampai">Sampai tanggal</label>
                    <input type="date" id="tgl_sampai" name="tgl_sampai" max="<?= date('Y-m-d') ?>" value="<?= e($filters['tgl_sampai'] ?? '') ?>">
                </div>

                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">Terapkan</button>
                    <a href="index.php" class="btn btn-ghost">Reset</a>
                </div>
            </form>
        </section>

        <!-- ================= TABEL ================= -->
        <section class="card table-card">
            <div class="card-head">
                <h2>Daftar Inventaris</h2>
                <span class="count"><?= count($data) ?> data</span>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th class="col-no">No</th>
                            <th><a href="<?= e($sortUrl('kode_barang')) ?>">Kode <?= $sortArrow('kode_barang') ?></a></th>
                            <th><a href="<?= e($sortUrl('nama_barang')) ?>">Nama Barang <?= $sortArrow('nama_barang') ?></a></th>
                            <th><a href="<?= e($sortUrl('kategori')) ?>">Kategori <?= $sortArrow('kategori') ?></a></th>
                            <th class="text-center"><a href="<?= e($sortUrl('jumlah')) ?>">Jumlah <?= $sortArrow('jumlah') ?></a></th>
                            <th>Kondisi</th>
                            <th><a href="<?= e($sortUrl('tanggal_masuk')) ?>">Tgl Masuk <?= $sortArrow('tanggal_masuk') ?></a></th>
                            <th>Status</th>
                            <th class="col-ket">Keterangan</th>
                            <th class="text-center col-aksi">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($data)): ?>
                        <tr class="empty-row">
                            <td colspan="10">
                                <div class="empty">
                                    <svg viewBox="0 0 24 24" width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3 7l9-4 9 4-9 4-9-4z"></path>
                                        <path d="M3 7v10l9 4 9-4V7"></path>
                                        <path d="M12 11v10"></path>
                                    </svg>
                                    <p>Tidak ada data yang cocok.</p>
                                    <a href="index.php" class="btn btn-ghost btn-sm">Reset filter</a>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($data as $i => $row): ?>
                            <?php [$statusLabel, $statusClass] = statusStok((int) $row['jumlah'], (int) $row['stok_minimum']); ?>
                            <tr>
                                <td class="col-no" data-label="No"><?= $i + 1 ?></td>
                                <td data-label="Kode"><span class="mono"><?= e($row['kode_barang']) ?></span></td>
                                <td data-label="Nama Barang" class="cell-strong"><?= e($row['nama_barang']) ?></td>
                                <td data-label="Kategori"><?= e($row['kategori']) ?></td>
                                <td data-label="Jumlah" class="text-center"><?= e($row['jumlah']) ?></td>
                                <td data-label="Kondisi">
                                    <span class="badge <?= $row['kondisi'] === 'Baik' ? 'badge-green' : 'badge-red' ?>"><?= e($row['kondisi']) ?></span>
                                </td>
                                <td data-label="Tgl Masuk"><?= e($row['tanggal_masuk']) ?></td>
                                <td data-label="Status">
                                    <span class="badge badge-<?= e($statusClass) ?>" title="Stok minimum: <?= e($row['stok_minimum']) ?>"><?= e($statusLabel) ?></span>
                                </td>
                                <td data-label="Keterangan" class="cell-muted"><?= e($row['keterangan'] ?: '-') ?></td>
                                <td data-label="Aksi" class="text-center col-aksi">
                                    <div class="row-actions">
                                        <button type="button" class="icon-action edit-btn"
                                            title="Edit"
                                            data-id="<?= (int) $row['id'] ?>"
                                            data-kode="<?= e($row['kode_barang']) ?>"
                                            data-nama="<?= e($row['nama_barang']) ?>"
                                            data-kategori="<?= e($row['kategori']) ?>"
                                            data-jumlah="<?= e($row['jumlah']) ?>"
                                            data-stok="<?= e($row['stok_minimum']) ?>"
                                            data-kondisi="<?= e($row['kondisi']) ?>"
                                            data-tanggal="<?= e($row['tanggal_masuk']) ?>"
                                            data-keterangan="<?= e($row['keterangan']) ?>">
                                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"></path><path d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4z"></path></svg>
                                        </button>
                                        <button type="button" class="icon-action danger delete-btn"
                                            title="Hapus"
                                            data-id="<?= (int) $row['id'] ?>"
                                            data-nama="<?= e($row['nama_barang']) ?>">
                                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"></path><path d="M8 6V4h8v2"></path><path d="M19 6l-1 14H6L5 6"></path><path d="M10 11v6M14 11v6"></path></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <footer class="footer">
            &copy; <?= date('Y') ?> Sistem Inventaris Kelas &middot; Tugas Praktik Pemrograman Web
        </footer>
    </main>
</div>

<!-- ================= MODAL FORM ================= -->
<div class="modal" id="formModal" aria-hidden="true">
    <div class="modal-backdrop" data-close-modal></div>
    <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
        <div class="modal-head">
            <h2 id="modalTitle"><?= e($modalTitle) ?></h2>
            <button type="button" class="icon-btn" data-close-modal aria-label="Tutup">&times;</button>
        </div>

        <form method="post" action="<?= e($formAction) ?>" id="barangForm" class="modal-body">
            <div class="form-grid">
                <div class="field">
                    <label for="f-kode">Kode Barang <span class="req">*</span></label>
                    <input type="text" id="f-kode" name="kode_barang" maxlength="10" value="<?= e($val('kode_barang')) ?>" placeholder="Contoh: BRG001" required>
                </div>

                <div class="field">
                    <label for="f-nama">Nama Barang <span class="req">*</span></label>
                    <input type="text" id="f-nama" name="nama_barang" maxlength="100" value="<?= e($val('nama_barang')) ?>" placeholder="Contoh: Meja Guru" required>
                </div>

                <div class="field">
                    <label for="f-kategori">Kategori <span class="req">*</span></label>
                    <select id="f-kategori" name="kategori" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach ($kategoriOptions as $opt): ?>
                            <option value="<?= e($opt) ?>" <?= $val('kategori') === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field field-row">
                    <div class="field">
                        <label for="f-jumlah">Jumlah <span class="req">*</span></label>
                        <input type="number" id="f-jumlah" name="jumlah" min="0" step="1" value="<?= e($val('jumlah', 0)) ?>" required>
                    </div>
                    <div class="field">
                        <label for="f-stok">Stok Minimum</label>
                        <input type="number" id="f-stok" name="stok_minimum" min="1" step="1" value="<?= e($val('stok_minimum', 1)) ?>">
                    </div>
                </div>

                <div class="field">
                    <label>Kondisi <span class="req">*</span></label>
                    <div class="radio-group">
                        <label class="radio">
                            <input type="radio" name="kondisi" value="Baik" <?= $val('kondisi') === 'Baik' ? 'checked' : '' ?> required>
                            <span class="radio-dot dot-green"></span> Baik
                        </label>
                        <label class="radio">
                            <input type="radio" name="kondisi" value="Rusak" <?= $val('kondisi') === 'Rusak' ? 'checked' : '' ?> required>
                            <span class="radio-dot dot-red"></span> Rusak
                        </label>
                    </div>
                </div>

                <div class="field">
                    <label for="f-tanggal">Tanggal Masuk <span class="req">*</span></label>
                    <input type="date" id="f-tanggal" name="tanggal_masuk" max="<?= date('Y-m-d') ?>" value="<?= e($val('tanggal_masuk')) ?>" required>
                </div>

                <div class="field field-full">
                    <label for="f-keterangan">Keterangan</label>
                    <textarea id="f-keterangan" name="keterangan" rows="2" placeholder="Opsional"><?= e($val('keterangan')) ?></textarea>
                </div>
            </div>

            <div class="modal-foot">
                <button type="button" class="btn btn-ghost" data-close-modal>Batal</button>
                <button type="reset" class="btn btn-secondary">Reset</button>
                <button type="submit" class="btn btn-primary" id="submitBtn"><?= e($submitLabel) ?></button>
            </div>
        </form>
    </div>
</div>

<!-- ================= MODAL HAPUS ================= -->
<div class="modal" id="deleteModal" aria-hidden="true">
    <div class="modal-backdrop" data-close-delete></div>
    <div class="modal-dialog modal-sm" role="dialog" aria-modal="true" aria-labelledby="deleteTitle">
        <div class="modal-head">
            <h2 id="deleteTitle">Hapus Barang</h2>
            <button type="button" class="icon-btn" data-close-delete aria-label="Tutup">&times;</button>
        </div>
        <div class="modal-body">
            <p class="delete-text">Yakin ingin menghapus <strong id="deleteName">&mdash;</strong>? Tindakan ini tidak bisa dibatalkan.</p>
            <div class="modal-foot">
                <button type="button" class="btn btn-ghost" data-close-delete>Batal</button>
                <a href="#" class="btn btn-danger" id="deleteConfirm">Ya, Hapus</a>
            </div>
        </div>
    </div>
</div>

<!-- ================= TOAST ================= -->
<div class="toast-container" id="toastContainer" aria-live="polite"></div>

<script>
window.__APP__ = {
    autoOpen: <?= $autoOpen ? 'true' : 'false' ?>,
    mode: <?= $isEdit ? "'edit'" : "'add'" ?>,
    editId: <?= $isEdit ? (int) $editData['id'] : 0 ?>,
    flash: {
        success: <?= $flashPayload($success) ?>,
        error: <?= $flashPayload($error) ?>
    }
};
</script>
<script src="assets/app.js"></script>
</body>
</html>
