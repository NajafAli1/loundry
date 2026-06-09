<?php
/**
 * =========================================================
 * FILE: CetakNota.php
 * DESKRIPSI: Kelas untuk mencetak/menghasilkan nota transaksi
 * KONSEP OOP:
 *   - Dependency → CetakNota BERGANTUNG pada objek Transaksi
 *                  untuk menjalankan tugasnya. Tanpa Transaksi,
 *                  kelas ini tidak bisa bekerja.
 *   - Single Responsibility → Kelas ini hanya bertanggung jawab
 *                  untuk urusan cetak nota.
 * =========================================================
 */

require_once __DIR__ . '/Transaksi.php';

class CetakNota
{
    // -------------------------------------------------------
    // KONSEP: DEPENDENCY
    //
    // CetakNota tidak mewarisi Transaksi, tidak juga membuat
    // objek Transaksi di dalamnya. Ia menerima objek Transaksi
    // sebagai PARAMETER METHOD (dependency injection via method).
    //
    // Hubungan ini disebut "Dependency" (ketergantungan):
    //   - CetakNota MENGGUNAKAN Transaksi
    //   - Tapi CetakNota bukan bagian dari Transaksi
    //   - Keduanya bisa berdiri sendiri
    // -------------------------------------------------------

    /**
     * Menghasilkan HTML nota pembayaran berdasarkan objek Transaksi.
     *
     * KONSEP: DEPENDENCY — method ini secara eksplisit
     * mensyaratkan objek Transaksi sebagai parameter.
     * Tanpa Transaksi, nota tidak bisa dibuat.
     *
     * @param Transaksi $transaksi  Objek transaksi yang akan dicetak
     * @return string               HTML nota dalam bentuk string
     */
    public function generateHtmlNota(Transaksi $transaksi): string
    {
        $pelanggan    = $transaksi->getPelanggan();
        $layanan      = $transaksi->getLayanan();
        $idTransaksi  = $transaksi->getIdTransaksi() ?? '-';
        $namaLayanan  = $layanan->getNamaLayanan();
        $berat        = number_format($transaksi->getBerat(), 1, ',', '.');
        $totalHarga   = $transaksi->getTotalHargaFormatted();
        $status       = $transaksi->getStatus();
        $tanggal      = date('d/m/Y H:i');

        // Tentukan warna status
        $statusColor  = ($status === 'Selesai') ? '#16a34a' : '#d97706';
        $statusBg     = ($status === 'Selesai') ? '#dcfce7' : '#fef3c7';

        // Bangun HTML nota
        $html = <<<HTML
        <div class="nota-wrapper">
            <div class="nota-header">
                <div class="nota-logo">🧺</div>
                <h2 class="nota-title">LAUNDRY EXPRESS</h2>
                <p class="nota-subtitle">Nota Pembayaran</p>
            </div>

            <div class="nota-divider"></div>

            <table class="nota-table">
                <tr>
                    <td class="nota-label">No. Transaksi</td>
                    <td class="nota-sep">:</td>
                    <td class="nota-value"><strong>#TRX-{$idTransaksi}</strong></td>
                </tr>
                <tr>
                    <td class="nota-label">Tanggal</td>
                    <td class="nota-sep">:</td>
                    <td class="nota-value">{$tanggal}</td>
                </tr>
                <tr>
                    <td class="nota-label">Nama Pelanggan</td>
                    <td class="nota-sep">:</td>
                    <td class="nota-value">{$pelanggan->getNama()}</td>
                </tr>
                <tr>
                    <td class="nota-label">No. HP</td>
                    <td class="nota-sep">:</td>
                    <td class="nota-value">{$pelanggan->getNoHp()}</td>
                </tr>
                <tr>
                    <td class="nota-label">Jenis Layanan</td>
                    <td class="nota-sep">:</td>
                    <td class="nota-value">{$namaLayanan}</td>
                </tr>
                <tr>
                    <td class="nota-label">Berat Cucian</td>
                    <td class="nota-sep">:</td>
                    <td class="nota-value">{$berat} kg</td>
                </tr>
            </table>

            <div class="nota-divider"></div>

            <div class="nota-total-row">
                <span class="nota-total-label">TOTAL PEMBAYARAN</span>
                <span class="nota-total-amount">{$totalHarga}</span>
            </div>

            <div class="nota-status-row">
                <span class="nota-status-badge" style="background:{$statusBg};color:{$statusColor};">
                    Status: {$status}
                </span>
            </div>

            <div class="nota-divider"></div>

            <p class="nota-footer">Terima kasih telah mempercayakan laundry Anda kepada kami.<br>
            Simpan nota ini sebagai bukti pembayaran.</p>
        </div>
        HTML;

        return $html;
    }

    /**
     * Menghasilkan nota dalam format teks biasa (plain text).
     * Berguna untuk debugging atau fallback.
     *
     * @param Transaksi $transaksi
     * @return string
     */
    public function generateTextNota(Transaksi $transaksi): string
    {
        $pelanggan   = $transaksi->getPelanggan();
        $layanan     = $transaksi->getLayanan();

        $lines = [
            '===================================',
            '        LAUNDRY EXPRESS            ',
            '         Nota Pembayaran           ',
            '===================================',
            'No. Transaksi : #TRX-' . ($transaksi->getIdTransaksi() ?? '-'),
            'Tanggal       : ' . date('d/m/Y H:i'),
            'Nama          : ' . $pelanggan->getNama(),
            'No. HP        : ' . $pelanggan->getNoHp(),
            'Layanan       : ' . $layanan->getNamaLayanan(),
            'Berat         : ' . $transaksi->getBerat() . ' kg',
            '-----------------------------------',
            'TOTAL         : ' . $transaksi->getTotalHargaFormatted(),
            'Status        : ' . $transaksi->getStatus(),
            '===================================',
            'Terima kasih atas kepercayaan Anda.',
            '===================================',
        ];

        return implode("\n", $lines);
    }
}
