<?php
/**
 * =========================================================
 * FILE: Layanan.php
 * DESKRIPSI: Abstract class Layanan dan dua kelas turunannya
 * KONSEP OOP:
 *   - Abstract Class  → Layanan tidak bisa diinstansiasi langsung
 *   - Inheritance     → LayananReguler & LayananEkspres mewarisi Layanan
 *   - Polymorphism    → Kedua kelas anak mengimplementasikan hitungTotal()
 *                       secara berbeda (method overriding)
 * =========================================================
 */


// ---------------------------------------------------------
// KONSEP: ABSTRACT CLASS
// Kelas Layanan tidak bisa dibuat objeknya secara langsung
// (new Layanan() akan error). Ia hanya berfungsi sebagai
// "cetak biru" (blueprint) untuk kelas-kelas turunannya.
// ---------------------------------------------------------
abstract class Layanan
{
    // KONSEP: Encapsulation (protected → bisa diakses kelas anak)
    protected string $namaLayanan;

    /**
     * KONSEP: ABSTRACT METHOD
     * Setiap kelas turunan WAJIB mengimplementasikan method ini.
     * Inilah yang memungkinkan Polymorphism — setiap layanan
     * menghitung harga dengan cara yang berbeda.
     *
     * @param float $berat  Berat cucian dalam satuan kg
     * @return float        Total harga yang dihitung
     */
    abstract public function hitungTotal(float $berat): float;

    /**
     * Getter untuk nama layanan — method konkret (bukan abstract)
     * yang diwariskan ke semua kelas anak.
     */
    public function getNamaLayanan(): string
    {
        return $this->namaLayanan;
    }
}


// =========================================================
// KONSEP: INHERITANCE
// LayananReguler MEWARISI (extends) semua properti dan
// method dari kelas Layanan.
// =========================================================
class LayananReguler extends Layanan
{
    // Tarif per kilogram untuk layanan reguler
    private const TARIF_PER_KG = 6000;

    public function __construct()
    {
        // Mengisi properti protected yang diwarisi dari Layanan
        $this->namaLayanan = 'Reguler';
    }

    // -------------------------------------------------------
    // KONSEP: POLYMORPHISM (Method Overriding)
    // Kelas ini mendefinisikan ulang (override) method hitungTotal()
    // dengan logika tarif Reguler = Rp 6.000/kg.
    // Saat runtime, PHP akan memanggil versi method MILIK kelas ini,
    // bukan milik kelas induk (Layanan).
    // -------------------------------------------------------
    public function hitungTotal(float $berat): float
    {
        return $berat * self::TARIF_PER_KG;
    }

    public function getTarifPerKg(): int
    {
        return self::TARIF_PER_KG;
    }
}


// =========================================================
// KONSEP: INHERITANCE
// LayananEkspres juga MEWARISI dari Layanan, tapi
// mengimplementasikan hitungTotal() dengan tarif berbeda.
// =========================================================
class LayananEkspres extends Layanan
{
    // Tarif per kilogram untuk layanan ekspres (2× lebih mahal)
    private const TARIF_PER_KG = 12000;

    public function __construct()
    {
        $this->namaLayanan = 'Ekspres';
    }

    // -------------------------------------------------------
    // KONSEP: POLYMORPHISM (Method Overriding)
    // Versi hitungTotal() milik kelas ini menggunakan tarif
    // Ekspres = Rp 12.000/kg — berbeda dari LayananReguler.
    // Inilah inti dari Polymorphism: satu antarmuka (method),
    // banyak bentuk implementasi.
    // -------------------------------------------------------
    public function hitungTotal(float $berat): float
    {
        return $berat * self::TARIF_PER_KG;
    }

    public function getTarifPerKg(): int
    {
        return self::TARIF_PER_KG;
    }
}


// =========================================================
// FACTORY HELPER (bukan pola wajib, tapi sangat berguna)
// Fungsi ini memilih kelas layanan yang tepat berdasarkan
// string input — memanfaatkan Polymorphism saat runtime.
// =========================================================
function buatLayanan(string $jenisLayanan): Layanan
{
    return match (strtolower($jenisLayanan)) {
        'reguler' => new LayananReguler(),
        'ekspres' => new LayananEkspres(),
        default   => throw new InvalidArgumentException(
            "Jenis layanan tidak dikenal: {$jenisLayanan}"
        ),
    };
}
