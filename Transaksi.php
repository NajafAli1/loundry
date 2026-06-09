<?php
/**
 * =========================================================
 * FILE: Transaksi.php
 * DESKRIPSI: Kelas untuk merepresentasikan data Transaksi Laundry
 * KONSEP OOP:
 *   - Aggregation → Transaksi *memiliki* (has-a) objek Pelanggan
 *                   dan objek Layanan, namun keduanya tetap
 *                   bisa berdiri sendiri / independen.
 *   - Encapsulation → Semua properti private, akses via getter/setter
 * =========================================================
 */

// Pastikan file kelas pendukung sudah di-include
require_once __DIR__ . '/Pelanggan.php';
require_once __DIR__ . '/Layanan.php';

class Transaksi
{
    // -------------------------------------------------------
    // KONSEP: Encapsulation
    // -------------------------------------------------------
    private ?int     $idTransaksi;
    private float    $berat;
    private string   $status;
    private float    $totalHarga;

    // -------------------------------------------------------
    // KONSEP: AGGREGATION
    //
    // Objek Pelanggan dan Layanan di-inject dari luar (bukan
    // dibuat di dalam kelas ini). Artinya:
    //   - Pelanggan bisa ada tanpa Transaksi
    //   - Layanan bisa ada tanpa Transaksi
    //   - Transaksi "menggunakan" keduanya, bukan "memiliki" secara ketat
    //
    // Ini berbeda dari Composition (di mana objek anak akan
    // hancur jika objek induk hancur).
    // -------------------------------------------------------
    private Pelanggan $pelanggan;  // <-- Aggregation ke Pelanggan
    private Layanan   $layanan;    // <-- Aggregation ke Layanan

    /**
     * Constructor menerima objek Pelanggan dan Layanan dari luar.
     * Ini adalah implementasi nyata dari AGGREGATION.
     *
     * @param Pelanggan   $pelanggan  Objek pelanggan yang sudah dibuat
     * @param Layanan     $layanan    Objek layanan (Reguler/Ekspres) yang sudah dibuat
     * @param float       $berat      Berat cucian dalam kg
     * @param string      $status     Status awal transaksi
     * @param int|null    $id         ID transaksi (null jika baru)
     */
    public function __construct(
        Pelanggan $pelanggan,
        Layanan   $layanan,
        float     $berat,
        string    $status = 'Diproses',
        ?int      $id     = null
    ) {
        $this->pelanggan   = $pelanggan;
        $this->layanan     = $layanan;
        $this->berat       = $berat;
        $this->status      = $status;
        $this->idTransaksi = $id;

        // -------------------------------------------------------
        // KONSEP: POLYMORPHISM dalam aksi
        // Kita memanggil hitungTotal() pada objek Layanan.
        // PHP secara otomatis memanggil implementasi yang TEPAT
        // sesuai kelas sesungguhnya ($layanan bisa LayananReguler
        // atau LayananEkspres — pemanggil tidak perlu tahu).
        // -------------------------------------------------------
        $this->totalHarga = $this->layanan->hitungTotal($this->berat);
    }

    // -------------------------------------------------------
    // GETTER
    // -------------------------------------------------------

    public function getIdTransaksi(): ?int
    {
        return $this->idTransaksi;
    }

    /** Mengembalikan objek Pelanggan (bukan sekadar ID) */
    public function getPelanggan(): Pelanggan
    {
        return $this->pelanggan;
    }

    /** Mengembalikan objek Layanan (Reguler atau Ekspres) */
    public function getLayanan(): Layanan
    {
        return $this->layanan;
    }

    public function getBerat(): float
    {
        return $this->berat;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getTotalHarga(): float
    {
        return $this->totalHarga;
    }

    // -------------------------------------------------------
    // SETTER
    // -------------------------------------------------------

    public function setIdTransaksi(int $id): void
    {
        $this->idTransaksi = $id;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    /**
     * Hitung ulang total harga jika berat berubah.
     * Kembali memanfaatkan Polymorphism dari objek Layanan.
     */
    public function setBerat(float $berat): void
    {
        $this->berat      = $berat;
        $this->totalHarga = $this->layanan->hitungTotal($berat);
    }

    /**
     * Format harga ke format Rupiah Indonesia
     * Contoh: 72000 → "Rp 72.000"
     */
    public function getTotalHargaFormatted(): string
    {
        return 'Rp ' . number_format($this->totalHarga, 0, ',', '.');
    }

    public function __toString(): string
    {
        return "[Transaksi] ID: {$this->idTransaksi} | "
            . "Pelanggan: {$this->pelanggan->getNama()} | "
            . "Layanan: {$this->layanan->getNamaLayanan()} | "
            . "Berat: {$this->berat} kg | "
            . "Total: {$this->getTotalHargaFormatted()} | "
            . "Status: {$this->status}";
    }
}
