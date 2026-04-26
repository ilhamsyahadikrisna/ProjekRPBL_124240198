<?php
use PHPUnit\Framework\TestCase;

class ConfigTest extends TestCase
{
    /**
     * Test dasar untuk memastikan PHPUnit berjalan dengan baik.
     */
    public function testPhpUnitIsWorking()
    {
        $this->assertTrue(true, 'PHPUnit is configured correctly.');
    }

    /**
     * TODO: Untuk melakukan Unit Test pada fungsi-fungsi di config.php (seperti generate_no_antrean),
     * Anda perlu memisahkan blok koneksi PDO (new PDO) dan session_start ke file terpisah
     * (misal: connection.php) agar config.php bisa di-require di dalam test tanpa 
     * mengeksekusi koneksi ke database secara langsung (yang menyulitkan proses mocking).
     */
}
