<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Barang.php';

/**
 * Controller Barang
 * Menangani request, validasi input, memanggil model, dan mengarahkan ke view.
 */
class BarangController
{
    private Barang $model;

    /** Kategori bawaan yang selalu muncul di pilihan select. */
    private const KATEGORI = ['Elektronik', 'Furniture', 'Alat Tulis', 'Perlengkapan', 'Lainnya'];

    private const KONDISI = ['Baik', 'Rusak'];

    public function __construct(?PDO $pdo = null)
    {
        $this->model = new Barang($pdo);
    }

    /* ------------------------------------------------------------------
     *  READ (halaman utama)
     * ------------------------------------------------------------------ */
    public function index(): void
    {
        $this->render();
    }

    /* ------------------------------------------------------------------
     *  FORM EDIT
     * ------------------------------------------------------------------ */
    public function edit(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $barang = $id > 0 ? $this->model->getById($id) : null;

        if (!$barang) {
            $_SESSION['error'] = 'Data barang tidak ditemukan.';
            $this->redirect('index.php');
        }

        $this->render($barang);
    }

    /* ------------------------------------------------------------------
     *  CREATE
     * ------------------------------------------------------------------ */
    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php');
        }

        [$data, $errors] = $this->validate($_POST, null);

        if ($errors) {
            $this->render(null, $errors, $_POST);
            return;
        }

        if ($this->model->create($data)) {
            $_SESSION['success'] = 'Data barang berhasil ditambahkan.';
        } else {
            $_SESSION['error'] = 'Gagal menambahkan data barang.';
        }

        $this->redirect('index.php');
    }

    /* ------------------------------------------------------------------
     *  UPDATE
     * ------------------------------------------------------------------ */
    public function update(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php');
        }

        $barang = $id > 0 ? $this->model->getById($id) : null;

        if (!$barang) {
            $_SESSION['error'] = 'Data barang tidak ditemukan.';
            $this->redirect('index.php');
        }

        [$data, $errors] = $this->validate($_POST, $id);

        if ($errors) {
            $this->render($barang, $errors, $_POST);
            return;
        }

        if ($this->model->update($id, $data)) {
            $_SESSION['success'] = 'Data barang berhasil diperbarui.';
        } else {
            $_SESSION['error'] = 'Gagal memperbarui data barang.';
        }

        $this->redirect('index.php');
    }

    /* ------------------------------------------------------------------
     *  DELETE
     * ------------------------------------------------------------------ */
    public function delete(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        if ($id <= 0 || !$this->model->getById($id)) {
            $_SESSION['error'] = 'Data barang tidak ditemukan.';
            $this->redirect('index.php');
        }

        if ($this->model->delete($id)) {
            $_SESSION['success'] = 'Data barang berhasil dihapus.';
        } else {
            $_SESSION['error'] = 'Gagal menghapus data barang.';
        }

        $this->redirect('index.php');
    }

    /* ==================================================================
     *  HELPER
     * ================================================================== */

    /**
     * Render halaman utama (view index.php) dengan semua data yang dibutuhkan.
     */
    private function render(?array $editData = null, array $errors = [], array $old = []): void
    {
        $filters = [
            'search'     => trim((string) ($_GET['search'] ?? '')),
            'kategori'   => (string) ($_GET['kategori'] ?? ''),
            'kondisi'    => (string) ($_GET['kondisi'] ?? ''),
            'tgl_dari'   => (string) ($_GET['tgl_dari'] ?? ''),
            'tgl_sampai' => (string) ($_GET['tgl_sampai'] ?? ''),
            'sort'       => (string) ($_GET['sort'] ?? 'id'),
            'order'      => (string) ($_GET['order'] ?? 'ASC'),
        ];

        $data         = $this->model->getAll($filters);
        $stats        = $this->model->getStats();
        $kategoriList = $this->model->getKategoriList();

        $kategoriOptions = array_values(array_unique(array_merge(self::KATEGORI, $kategoriList)));
        sort($kategoriOptions);

        // Ambil pesan flash lalu hapus dari session.
        $success = $_SESSION['success'] ?? null;
        $error   = $_SESSION['error'] ?? null;
        unset($_SESSION['success'], $_SESSION['error']);

        require __DIR__ . '/../views/index.php';
    }

    /**
     * Validasi input. Mengembalikan [$data, $errors].
     *
     * @param array $post      Data dari $_POST
     * @param int|null $excludeId ID yang dikecualikan saat cek kode unik (mode edit)
     */
    private function validate(array $post, ?int $excludeId): array
    {
        $errors = [];

        $kode       = trim((string) ($post['kode_barang'] ?? ''));
        $nama       = trim((string) ($post['nama_barang'] ?? ''));
        $kategori   = trim((string) ($post['kategori'] ?? ''));
        $jumlahRaw  = trim((string) ($post['jumlah'] ?? ''));
        $stokRaw    = trim((string) ($post['stok_minimum'] ?? ''));
        $kondisi    = (string) ($post['kondisi'] ?? '');
        $tanggal    = trim((string) ($post['tanggal_masuk'] ?? ''));
        $keterangan = trim((string) ($post['keterangan'] ?? ''));

        // Kode barang
        if ($kode === '') {
            $errors[] = 'Kode barang wajib diisi.';
        } elseif (mb_strlen($kode) > 10) {
            $errors[] = 'Kode barang maksimal 10 karakter.';
        } elseif ($this->model->kodeExists($kode, $excludeId)) {
            $errors[] = 'Kode barang "' . $kode . '" sudah digunakan.';
        }

        // Nama barang
        if ($nama === '') {
            $errors[] = 'Nama barang wajib diisi.';
        }

        // Kategori
        if ($kategori === '') {
            $errors[] = 'Kategori wajib dipilih.';
        }

        // Jumlah (bilangan bulat >= 0)
        $jumlah = filter_var($jumlahRaw, FILTER_VALIDATE_INT);
        if ($jumlah === false || $jumlah < 0) {
            $errors[] = 'Jumlah harus bilangan bulat minimal 0.';
            $jumlah = 0;
        }

        // Stok minimum (bilangan bulat > 0)
        $stokMin = $stokRaw === '' ? 1 : filter_var($stokRaw, FILTER_VALIDATE_INT);
        if ($stokMin === false || $stokMin < 1) {
            $errors[] = 'Stok minimum harus bilangan bulat minimal 1.';
            $stokMin = 1;
        }

        // Kondisi
        if (!in_array($kondisi, self::KONDISI, true)) {
            $errors[] = 'Kondisi wajib dipilih (Baik / Rusak).';
        }

        // Tanggal masuk (tidak boleh kosong / masa depan / format salah)
        if ($tanggal === '') {
            $errors[] = 'Tanggal masuk wajib diisi.';
        } else {
            $d = DateTime::createFromFormat('Y-m-d', $tanggal);
            if (!$d || $d->format('Y-m-d') !== $tanggal) {
                $errors[] = 'Format tanggal masuk tidak valid.';
            } elseif ($tanggal > date('Y-m-d')) {
                $errors[] = 'Tanggal masuk tidak boleh di masa depan.';
            }
        }

        $data = [
            'kode_barang'   => $kode,
            'nama_barang'   => $nama,
            'kategori'      => $kategori,
            'jumlah'        => (int) ($jumlah === false ? 0 : $jumlah),
            'stok_minimum'  => (int) ($stokMin === false ? 1 : $stokMin),
            'kondisi'       => $kondisi,
            'tanggal_masuk' => $tanggal,
            'keterangan'    => $keterangan,
        ];

        return [$data, $errors];
    }

    private function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}
