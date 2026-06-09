<?php
/**
 * =========================================================
 * FILE: TransaksiController.php
 * DESKRIPSI: Kelas controller untuk operasi CRUD transaksi
 *            dan pelanggan ke/dari database MySQL via PDO
 * KONSEP OOP:
 *   - Encapsulation → PDO connection disimpan sebagai private property
 *   - Dependency    → Controller menerima Koneksi dari luar (constructor injection)
 *   - Single Responsibility → Hanya menangani logika database
 * =========================================================
 */

require_once __DIR__ . '/Koneksi.php';
require_once __DIR__ . '/Pelanggan.php';
require_once __DIR__ . '/Layanan.php';
require_once __DIR__ . '/Transaksi.php';

class TransaksiController
{
    // -------------------------------------------------------
    // KONSEP: Encapsulation
    // Objek PDO disimpan private — tidak bisa diakses langsung
    // dari luar kelas ini.
    // -------------------------------------------------------
    private PDO $db;

    /**
     * Constructor menerima objek Koneksi (Dependency Injection).
     * Kita tidak membuat koneksi di sini — kita "minta" dari luar.
     */
    public function __construct(Koneksi $koneksi)
    {
        $this->db = $koneksi->getPDO();
    }

    // =========================================================
    // CREATE — Tambah Data Pelanggan & Transaksi
    // =========================================================

    /**
     * Simpan pelanggan baru ke tabel `pelanggan`.
     * Mengembalikan ID pelanggan yang baru dimasukkan.
     *
     * @param Pelanggan $pelanggan
     * @return int  Last insert ID
     */
    public function simpanPelanggan(Pelanggan $pelanggan): int
    {
        // Cek apakah pelanggan dengan no HP ini sudah ada
        $existing = $this->cariPelangganByHp($pelanggan->getNoHp());
        if ($existing !== null) {
            // Update nama jika HP sudah ada, lalu kembalikan ID-nya
            $pelanggan->setIdPelanggan($existing->getIdPelanggan());
            return $existing->getIdPelanggan();
        }

        $stmt = $this->db->prepare(
            'INSERT INTO pelanggan (nama, no_hp) VALUES (:nama, :no_hp)'
        );
        $stmt->execute([
            ':nama'  => $pelanggan->getNama(),
            ':no_hp' => $pelanggan->getNoHp(),
        ]);

        $id = (int) $this->db->lastInsertId();
        $pelanggan->setIdPelanggan($id);
        return $id;
    }

    /**
     * Cari pelanggan berdasarkan nomor HP.
     *
     * @param string $noHp
     * @return Pelanggan|null
     */
    private function cariPelangganByHp(string $noHp): ?Pelanggan
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM pelanggan WHERE no_hp = :no_hp LIMIT 1'
        );
        $stmt->execute([':no_hp' => $noHp]);
        $row = $stmt->fetch();

        if (!$row) return null;

        return new Pelanggan($row['nama'], $row['no_hp'], (int) $row['id_pelanggan']);
    }

    /**
     * Simpan transaksi baru ke tabel `transaksi`.
     *
     * KONSEP: Polymorphism digunakan di sini — kita ambil
     * total_harga dari objek Transaksi yang sudah dihitung
     * oleh kelas Layanan yang sesuai (Reguler/Ekspres).
     *
     * @param Transaksi $transaksi
     * @return int  Last insert ID transaksi
     */
    public function simpanTransaksi(Transaksi $transaksi): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO transaksi (id_pelanggan, jenis_layanan, berat, total_harga, status)
             VALUES (:id_pelanggan, :jenis_layanan, :berat, :total_harga, :status)'
        );
        $stmt->execute([
            ':id_pelanggan'  => $transaksi->getPelanggan()->getIdPelanggan(),
            ':jenis_layanan' => $transaksi->getLayanan()->getNamaLayanan(),
            ':berat'         => $transaksi->getBerat(),
            ':total_harga'   => $transaksi->getTotalHarga(),
            ':status'        => $transaksi->getStatus(),
        ]);

        $id = (int) $this->db->lastInsertId();
        $transaksi->setIdTransaksi($id);
        return $id;
    }

    // =========================================================
    // READ — Ambil Semua Transaksi (dengan JOIN ke pelanggan)
    // =========================================================

    /**
     * Ambil semua transaksi beserta data pelanggannya (JOIN).
     *
     * @return array  Array asosiatif semua transaksi
     */
    public function getAllTransaksi(): array
    {
        $stmt = $this->db->query(
            'SELECT
                t.id_transaksi,
                p.nama           AS nama_pelanggan,
                p.no_hp,
                t.jenis_layanan,
                t.berat,
                t.total_harga,
                t.status
             FROM transaksi t
             JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
             ORDER BY t.id_transaksi DESC'
        );

        return $stmt->fetchAll();
    }

    /**
     * Ambil satu transaksi berdasarkan ID.
     *
     * @param int $idTransaksi
     * @return array|null  Data transaksi atau null jika tidak ditemukan
     */
    public function getTransaksiById(int $idTransaksi): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT
                t.id_transaksi,
                p.id_pelanggan,
                p.nama           AS nama_pelanggan,
                p.no_hp,
                t.jenis_layanan,
                t.berat,
                t.total_harga,
                t.status
             FROM transaksi t
             JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
             WHERE t.id_transaksi = :id'
        );
        $stmt->execute([':id' => $idTransaksi]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    // =========================================================
    // UPDATE — Ubah Status Transaksi
    // =========================================================

    /**
     * Perbarui status transaksi berdasarkan ID.
     *
     * @param int    $idTransaksi
     * @param string $statusBaru  Contoh: 'Selesai', 'Diproses', 'Diambil'
     * @return bool  True jika berhasil diupdate
     */
    public function updateStatus(int $idTransaksi, string $statusBaru): bool
    {
        $statusValid = ['Diproses', 'Selesai', 'Diambil'];
        if (!in_array($statusBaru, $statusValid, true)) {
            return false;
        }

        $stmt = $this->db->prepare(
            'UPDATE transaksi SET status = :status WHERE id_transaksi = :id'
        );
        $stmt->execute([
            ':status' => $statusBaru,
            ':id'     => $idTransaksi,
        ]);

        return $stmt->rowCount() > 0;
    }

    // =========================================================
    // DELETE — Hapus Transaksi
    // =========================================================

    /**
     * Hapus transaksi berdasarkan ID.
     *
     * @param int $idTransaksi
     * @return bool  True jika berhasil dihapus
     */
    public function deleteTransaksi(int $idTransaksi): bool
    {
        $stmt = $this->db->prepare(
            'DELETE FROM transaksi WHERE id_transaksi = :id'
        );
        $stmt->execute([':id' => $idTransaksi]);

        return $stmt->rowCount() > 0;
    }

    // =========================================================
    // STATISTIK — Data ringkasan untuk dashboard
    // =========================================================

    /**
     * Mengembalikan statistik ringkasan untuk header dashboard.
     *
     * @return array  Berisi total_transaksi, total_pendapatan, total_diproses, total_selesai
     */
    public function getStatistik(): array
    {
        $stmt = $this->db->query(
            'SELECT
                COUNT(*)                             AS total_transaksi,
                COALESCE(SUM(total_harga), 0)        AS total_pendapatan,
                SUM(status = "Diproses")             AS total_diproses,
                SUM(status = "Selesai")              AS total_selesai
             FROM transaksi'
        );
        return $stmt->fetch();
    }
}
