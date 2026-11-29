<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/**
 * Model Barang
 * Bertanggung jawab penuh terhadap seluruh query database.
 * Semua query memakai prepared statement untuk mencegah SQL Injection.
 */
class Barang
{
    private PDO $pdo;

    /** Daftar kolom yang aman untuk ORDER BY. */
    private const ALLOWED_SORT = [
        'id', 'kode_barang', 'nama_barang', 'kategori',
        'jumlah', 'kondisi', 'tanggal_masuk',
    ];

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? getPDO();
    }

    /**
     * Ambil seluruh data dengan kombinasi pencarian + filter + pengurutan.
     *
     * @param array{
     *   search?:string, kategori?:string, kondisi?:string,
     *   tgl_dari?:string, tgl_sampai?:string, sort?:string, order?:string
     * } $filters
     */
    public function getAll(array $filters = []): array
    {
        $sql    = 'SELECT * FROM barang WHERE 1 = 1';
        $params = [];

        if (!empty($filters['search'])) {
            $sql .= ' AND nama_barang LIKE :search';
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        if (!empty($filters['kategori'])) {
            $sql .= ' AND kategori = :kategori';
            $params[':kategori'] = $filters['kategori'];
        }

        if (!empty($filters['kondisi'])) {
            $sql .= ' AND kondisi = :kondisi';
            $params[':kondisi'] = $filters['kondisi'];
        }

        if (!empty($filters['tgl_dari'])) {
            $sql .= ' AND tanggal_masuk >= :tgl_dari';
            $params[':tgl_dari'] = $filters['tgl_dari'];
        }

        if (!empty($filters['tgl_sampai'])) {
            $sql .= ' AND tanggal_masuk <= :tgl_sampai';
            $params[':tgl_sampai'] = $filters['tgl_sampai'];
        }

        // ORDER BY aman: hanya kolom & arah dari whitelist
        $sort  = in_array($filters['sort'] ?? '', self::ALLOWED_SORT, true)
            ? $filters['sort']
            : 'id';
        $order = strtoupper($filters['order'] ?? 'ASC') === 'DESC' ? 'DESC' : 'ASC';

        $sql .= " ORDER BY {$sort} {$order}";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM barang WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);

        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function kodeExists(string $kode, ?int $excludeId = null): bool
    {
        $sql    = 'SELECT COUNT(*) FROM barang WHERE kode_barang = :kode';
        $params = [':kode' => $kode];

        if ($excludeId !== null) {
            $sql .= ' AND id != :id';
            $params[':id'] = $excludeId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(array $data): bool
    {
        $sql = 'INSERT INTO barang
                    (kode_barang, nama_barang, kategori, jumlah, stok_minimum, kondisi, tanggal_masuk, keterangan)
                VALUES
                    (:kode_barang, :nama_barang, :kategori, :jumlah, :stok_minimum, :kondisi, :tanggal_masuk, :keterangan)';

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            ':kode_barang'   => $data['kode_barang'],
            ':nama_barang'   => $data['nama_barang'],
            ':kategori'      => $data['kategori'],
            ':jumlah'        => (int) $data['jumlah'],
            ':stok_minimum'  => (int) $data['stok_minimum'],
            ':kondisi'       => $data['kondisi'],
            ':tanggal_masuk' => $data['tanggal_masuk'],
            ':keterangan'    => $data['keterangan'] ?? '',
        ]);
    }

    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE barang SET
                    kode_barang   = :kode_barang,
                    nama_barang   = :nama_barang,
                    kategori      = :kategori,
                    jumlah        = :jumlah,
                    stok_minimum  = :stok_minimum,
                    kondisi       = :kondisi,
                    tanggal_masuk = :tanggal_masuk,
                    keterangan    = :keterangan
                WHERE id = :id';

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            ':kode_barang'   => $data['kode_barang'],
            ':nama_barang'   => $data['nama_barang'],
            ':kategori'      => $data['kategori'],
            ':jumlah'        => (int) $data['jumlah'],
            ':stok_minimum'  => (int) $data['stok_minimum'],
            ':kondisi'       => $data['kondisi'],
            ':tanggal_masuk' => $data['tanggal_masuk'],
            ':keterangan'    => $data['keterangan'] ?? '',
            ':id'            => $id,
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM barang WHERE id = :id');

        return $stmt->execute([':id' => $id]);
    }

    /**
     * Statistik otomatis dihitung langsung dari database.
     */
    public function getStats(): array
    {
        $sql = "SELECT
                    COUNT(*)                                                       AS jenis,
                    COALESCE(SUM(jumlah), 0)                                       AS total,
                    COALESCE(SUM(CASE WHEN kondisi = 'Baik'  THEN jumlah ELSE 0 END), 0) AS baik,
                    COALESCE(SUM(CASE WHEN kondisi = 'Rusak' THEN jumlah ELSE 0 END), 0) AS rusak
                FROM barang";

        $row = $this->pdo->query($sql)->fetch();

        return [
            'jenis' => (int) $row['jenis'],
            'total' => (int) $row['total'],
            'baik'  => (int) $row['baik'],
            'rusak' => (int) $row['rusak'],
        ];
    }

    /**
     * Daftar kategori unik yang sudah ada di database (untuk filter).
     */
    public function getKategoriList(): array
    {
        $stmt = $this->pdo->query('SELECT DISTINCT kategori FROM barang ORDER BY kategori ASC');

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}
