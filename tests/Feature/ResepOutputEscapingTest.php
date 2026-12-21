<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class ResepOutputEscapingTest extends TestCase
{
    private function readView(string $relativePath): string
    {
        $path = resource_path('views/' . $relativePath);
        $this->assertFileExists($path);

        return (string) file_get_contents($path);
    }

    public function test_escape_partial_exists_uses_once_and_is_included_in_both_views(): void
    {
        $partial = $this->readView('components/resep-html-escape.blade.php');
        $this->assertStringContainsString('@once', $partial);
        $this->assertStringContainsString('function escapeHtml', $partial);

        $renderedOnce = Blade::render("@include('components.resep-html-escape')\n@include('components.resep-html-escape')");
        $this->assertSame(1, substr_count($renderedOnce, 'function escapeHtml'));

        foreach (['components/ralan/resep.blade.php', 'components/ranap/resep-ranap.blade.php'] as $view) {
            $content = $this->readView($view);
            $this->assertStringContainsString("@include('components.resep-html-escape')", $content, "{$view} must include components.resep-html-escape");
        }
    }

    public function test_copy_resep_does_not_concatenate_row_html(): void
    {
        foreach (['components/ralan/resep.blade.php', 'components/ranap/resep-ranap.blade.php'] as $view) {
            $content = $this->readView($view);

            $this->assertDoesNotMatchRegularExpression('/trHTML\s*\+=/', $content, "{$view} must not build copy-resep rows via trHTML concatenation");
            $this->assertDoesNotMatchRegularExpression('/value="\'\s*\+\s*item\.(jml|kode_brng|aturan_pakai)/', $content, "{$view} must not concatenate copy-resep input values into HTML");
            $this->assertStringContainsString('jml_copyresep[]', $content);
            $this->assertStringContainsString('kode_brng_copyresep[]', $content);
            $this->assertStringContainsString('aturan_copyresep[]', $content);
            $this->assertStringContainsString('remove-copy-resep-row', $content);
        }
    }

    public function test_views_do_not_embed_data_into_onclick_attributes(): void
    {
        foreach (['components/ralan/resep.blade.php', 'components/ranap/resep-ranap.blade.php'] as $view) {
            $content = $this->readView($view);

            $this->assertDoesNotMatchRegularExpression(
                '/onclick\s*=.*?(item\.(no_resep|kode_brng)|\$r->(no_resep|kode_brng|no_racik))/',
                $content,
                "{$view} must not interpolate data inside onclick attributes"
            );
        }
    }

    public function test_ralan_build_resep_row_escapes_fields_and_uses_data_attributes(): void
    {
        $content = $this->readView('components/ralan/resep.blade.php');

        $this->assertMatchesRegularExpression('/function\s+buildResepRow\s*\(\s*item\s*\)/', $content);
        $this->assertStringContainsString('escapeHtml(item.nama_brng)', $content);
        $this->assertStringContainsString('escapeHtml(item.tgl_peresepan)', $content);
        $this->assertStringContainsString('escapeHtml(item.jam_peresepan)', $content);
        $this->assertStringContainsString('escapeHtml(item.jml)', $content);
        $this->assertStringContainsString('escapeHtml(item.aturan_pakai)', $content);
        $this->assertStringContainsString('data-no-resep', $content);
        $this->assertStringContainsString('data-kode-brng', $content);
    }

    public function test_select2_format_data_escapes_all_fields(): void
    {
        $ralan = $this->readView('components/ralan/resep.blade.php');
        $ranap = $this->readView('components/ranap/resep-ranap.blade.php');

        foreach ([$ralan, $ranap] as $content) {
            $this->assertDoesNotMatchRegularExpression('/[\'"]<b>[\'"]\s*\+\s*data\.id/', $content);
            $this->assertDoesNotMatchRegularExpression('/[\'"]<i>[\'"]\s*\+\s*data\.text/', $content);
            $this->assertStringContainsString('escapeHtml(data.id)', $content);
            $this->assertStringContainsString('escapeHtml(data.text)', $content);
        }

        $this->assertDoesNotMatchRegularExpression('/\[Stok:\s*[\'"]\s*\+\s*data\.stok/', $ralan);
        $this->assertStringContainsString('escapeHtml(data.stok)', $ralan);
    }

    public function test_swal_html_sinks_do_not_concatenate_unescaped_fields(): void
    {
        $ralan = $this->readView('components/ralan/resep.blade.php');
        $ranap = $this->readView('components/ranap/resep-ranap.blade.php');

        $untrustedFields = 'response\.pesan|errorMessage|errContent|namaObat|o\.nama_brng|o\.kode|stokTersedia|jumlahDiminta|o\.stok_tersedia|o\.jumlah_diminta|xhr\.statusText|xhr\.responseJSON\.error_code';

        foreach ([$ralan, $ranap] as $content) {
            $this->assertDoesNotMatchRegularExpression(
                '/\+\s*\(?\s*(?:' . $untrustedFields . ')\b/',
                $content,
                'Untrusted Swal/HTML fields must be wrapped in escapeHtml()'
            );
        }
    }

    public function test_positional_swal_fire_calls_escape_data_arguments(): void
    {
        foreach (['components/ralan/resep.blade.php', 'components/ranap/resep-ranap.blade.php'] as $view) {
            $content = $this->readView($view);

            $this->assertDoesNotMatchRegularExpression(
                '/Swal\.fire\(\s*(?=\S)(?!\{|swalConfig\b|escapeHtml\(|[\'"])/',
                $content,
                "{$view} must escape non-literal 1st positional Swal.fire argument"
            );
            $this->assertDoesNotMatchRegularExpression(
                '/Swal\.fire\(\s*[^,{)][^,)]*,\s*(?=\S)(?!escapeHtml\(|[\'"])/',
                $content,
                "{$view} must escape non-literal 2nd positional Swal.fire argument"
            );
            $this->assertStringContainsString('escapeHtml(data.pesan', $content);
        }
    }
}
