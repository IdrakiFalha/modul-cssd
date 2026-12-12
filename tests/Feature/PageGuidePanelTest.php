<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Panel "Panduan: <halaman>" dan data tur interaktif (resources/guides/*.php).
 */
class PageGuidePanelTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function data_panduan_dan_tur_merujuk_route_yang_ada_dan_lengkap(): void
    {
        $guides = require resource_path('guides/panduan-halaman.php');
        $tours = require resource_path('guides/tur-halaman.php');

        foreach ($guides as $route => $guide) {
            $this->assertTrue(Route::has($route), "Panduan untuk route tak dikenal: {$route}");
            foreach (['title', 'purpose', 'steps'] as $field) {
                $this->assertNotEmpty($guide[$field] ?? null, "Panduan {$route} belum punya '{$field}'.");
            }
            if (isset($guide['next'])) {
                $this->assertTrue(Route::has($guide['next'][0]), "Tautan 'Berikutnya' {$route} ke route tak dikenal: {$guide['next'][0]}");
            }
        }

        foreach ($tours as $route => $steps) {
            $this->assertArrayHasKey($route, $guides, "Tur {$route} tanpa panel panduan (tombol tur ada di panel).");
            foreach ($steps as $i => $step) {
                foreach (['target', 'title', 'body'] as $field) {
                    $this->assertNotEmpty($step[$field] ?? null, "Langkah tur {$route}#{$i} belum punya '{$field}'.");
                }
            }
        }
    }

    #[Test]
    public function halaman_menampilkan_panel_panduan_dan_tombol_tur(): void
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
                    ->assertSee('Panduan: ' . $title)
                    ->assertSee('data-tour-start', false)
                    ->assertSee('data-page-tour', false);
            }
        }
    }

    #[Test]
    public function panel_tetap_ada_setelah_livewire_render_ulang(): void
    {
        // Regresi: saat wire:poll / aksi Livewire, route aktif adalah endpoint update
        // Livewire, sehingga panel panduan & tombol tur sempat hilang setelah refresh.
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::firstWhere('email', 'ibs@rskemenkes.test'));

        $html = $this->get('/unit')->assertOk()->getContent();
        $this->assertSame(1, preg_match('/<[^>]*wire:name="unit\.dashboard"[^>]*>/', $html, $tag));
        $this->assertSame(1, preg_match('/wire:snapshot="([^"]*)"/', $tag[0], $snap));

        // Request yang sama dengan yang dikirim wire:poll di browser.
        $res = $this->withHeaders(['X-Livewire' => 'true'])->postJson(route('default-livewire.update'), [
            'components' => [[
                'snapshot' => html_entity_decode($snap[1], ENT_QUOTES),
                'updates' => (object) [],
                'calls' => [['path' => '', 'method' => '$refresh', 'params' => []]],
            ]],
        ])->assertOk();

        $rendered = $res->json('components.0.effects.html');
        $this->assertStringContainsString('Panduan: Dashboard Unit', $rendered);
        $this->assertStringContainsString('data-tour-start', $rendered);
    }

    #[Test]
    public function format_hanya_menebalkan_dan_tetap_meng_escape_html(): void
    {
        $html = (string) \App\Support\PageGuides::format('Klik **Simpan** <script>x</script>');

        $this->assertSame('Klik <strong>Simpan</strong> &lt;script&gt;x&lt;/script&gt;', $html);
    }
}
