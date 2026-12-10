<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Panel "Panduan: <halaman>" (resources/guides/panduan-halaman.php).
 */
class PageGuidePanelTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function data_panduan_merujuk_route_yang_ada_dan_lengkap(): void
    {
        $guides = require resource_path('guides/panduan-halaman.php');

        foreach ($guides as $route => $guide) {
            $this->assertTrue(Route::has($route), "Panduan untuk route tak dikenal: {$route}");
            foreach (['title', 'purpose', 'steps'] as $field) {
                $this->assertNotEmpty($guide[$field] ?? null, "Panduan {$route} belum punya '{$field}'.");
            }
            if (isset($guide['next'])) {
                $this->assertTrue(Route::has($guide['next'][0]), "Tautan 'Berikutnya' {$route} ke route tak dikenal: {$guide['next'][0]}");
            }
        }
    }

    #[Test]
    public function halaman_menampilkan_panel_panduan(): void
    {
        $this->seed(DatabaseSeeder::class);

        $cases = [
            'admin@rskemenkes.test' => ['/admin' => 'Dashboard Admin', '/admin/telusur' => 'Telusur Alat'],
            'cssd1@rskemenkes.test' => ['/cssd' => 'Dashboard CSSD', '/cssd/order' => 'Order Masuk', '/cssd/scan' => 'Stasiun Scan', '/cssd/siklus-mesin' => 'Siklus Mesin Sterilisasi', '/cssd/distribusi' => 'Distribusi Alat Steril'],
            'ibs@rskemenkes.test' => ['/unit' => 'Dashboard Unit', '/unit/order/buat' => 'Buat Order', '/unit/pendataan-alat' => 'Pendataan Alat di Unit'],
        ];

        foreach ($cases as $email => $pages) {
            $this->actingAs(User::firstWhere('email', $email));
            foreach ($pages as $url => $title) {
                $this->get($url)
                    ->assertOk()
                    ->assertSee('Panduan: ' . $title);
            }
        }
    }

    #[Test]
    public function format_hanya_menebalkan_dan_tetap_meng_escape_html(): void
    {
        $html = (string) \App\Support\PageGuides::format('Klik **Simpan** <script>x</script>');

        $this->assertSame('Klik <strong>Simpan</strong> &lt;script&gt;x&lt;/script&gt;', $html);
    }
}
