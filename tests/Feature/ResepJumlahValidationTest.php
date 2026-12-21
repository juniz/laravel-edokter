<?php

namespace Tests\Feature;

use App\Http\Controllers\API\ResepController;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ResepJumlahValidationTest extends TestCase
{
    private const EXPECTED_DRUG_QTY_MSG = 'Jumlah obat wajib diisi dan harus lebih dari 0';
    private const EXPECTED_RACIKAN_QTY_MSG = 'Jumlah racikan wajib diisi, berupa bilangan bulat lebih dari 0';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    /**
     * @dataProvider invalidDrugQuantityProvider
     */
    public function test_post_resep_rejects_invalid_drug_quantities_with_422($invalidQty): void
    {
        $response = $this->withSession(['username' => 'D001'])
            ->postJson('/api/resep/dummy-no-rawat', [
                'obat' => ['OBT001'],
                'jumlah' => [$invalidQty],
                'aturan_pakai' => ['3x1'],
                'status' => 'Ralan',
                'kode' => 'POL01',
                'iter' => '1',
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'status' => 'gagal',
                'pesan' => self::EXPECTED_DRUG_QTY_MSG,
                'message' => self::EXPECTED_DRUG_QTY_MSG,
            ]);
    }

    /**
     * @dataProvider invalidDrugQuantityProvider
     */
    public function test_post_resep_ranap_rejects_invalid_drug_quantities_with_422($invalidQty): void
    {
        $response = $this->postJson('/api/resep_ranap/dummy-no-rawat', [
            'dokter' => 'D001',
            'obat' => ['OBT001'],
            'jumlah' => [$invalidQty],
            'aturan_pakai' => ['3x1'],
            'status' => 'Ranap',
            'kode' => 'B001',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'status' => 'gagal',
                'pesan' => self::EXPECTED_DRUG_QTY_MSG,
                'message' => self::EXPECTED_DRUG_QTY_MSG,
            ]);
    }

    /**
     * @dataProvider invalidDrugQuantityProvider
     */
    public function test_post_resep_racikan_rejects_invalid_drug_quantities_with_422($invalidQty): void
    {
        $response = $this->withSession(['username' => 'D001'])
            ->postJson('/api/resep/racikan/dummy-no-rawat', [
                'nama_racikan' => 'Racikan Test',
                'aturan_racikan' => '3x1',
                'jumlah_racikan' => '10',
                'metode_racikan' => 'R01',
                'keterangan_racikan' => 'Resep Racikan',
                'kd_obat' => ['OBT001'],
                'p1' => ['1'],
                'p2' => ['1'],
                'kandungan' => ['500'],
                'jml' => [$invalidQty],
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'status' => 'gagal',
                'pesan' => self::EXPECTED_DRUG_QTY_MSG,
                'message' => self::EXPECTED_DRUG_QTY_MSG,
            ]);
    }

    /**
     * @dataProvider invalidDrugQuantityProvider
     */
    public function test_post_resep_racikan_ranap_rejects_invalid_drug_quantities_with_422($invalidQty): void
    {
        $response = $this->withSession(['username' => 'D001'])
            ->postJson('/api/ranap/resep/racikan/dummy-no-rawat', [
                'nama_racikan' => 'Racikan Test',
                'aturan_racikan' => '3x1',
                'jumlah_racikan' => '10',
                'metode_racikan' => 'R01',
                'keterangan_racikan' => 'Resep Racikan',
                'kd_obat' => ['OBT001'],
                'p1' => ['1'],
                'p2' => ['1'],
                'kandungan' => ['500'],
                'jml' => [$invalidQty],
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'status' => 'gagal',
                'pesan' => self::EXPECTED_DRUG_QTY_MSG,
                'message' => self::EXPECTED_DRUG_QTY_MSG,
            ]);
    }

    public function test_shorter_or_empty_jumlah_array_is_rejected_with_422(): void
    {
        $responseShort = $this->withSession(['username' => 'D001'])
            ->postJson('/api/resep/dummy-no-rawat', [
                'obat' => ['OBT001', 'OBT002'],
                'jumlah' => ['1'],
                'aturan_pakai' => ['3x1', '2x1'],
                'status' => 'Ralan',
                'kode' => 'POL01',
            ]);

        $responseShort->assertStatus(422)
            ->assertJson([
                'status' => 'gagal',
                'pesan' => self::EXPECTED_DRUG_QTY_MSG,
                'message' => self::EXPECTED_DRUG_QTY_MSG,
            ]);

        $responseEmpty = $this->postJson('/api/resep_ranap/dummy-no-rawat', [
            'dokter' => 'D001',
            'obat' => ['OBT001'],
            'jumlah' => [],
            'aturan_pakai' => ['3x1'],
            'status' => 'Ranap',
            'kode' => 'B001',
        ]);

        $responseEmpty->assertStatus(422)
            ->assertJson([
                'status' => 'gagal',
                'pesan' => self::EXPECTED_DRUG_QTY_MSG,
                'message' => self::EXPECTED_DRUG_QTY_MSG,
            ]);

        $responseRacikanShort = $this->withSession(['username' => 'D001'])
            ->postJson('/api/resep/racikan/dummy-no-rawat', [
                'nama_racikan' => 'Racikan Test',
                'aturan_racikan' => '3x1',
                'jumlah_racikan' => '10',
                'metode_racikan' => 'R01',
                'keterangan_racikan' => 'Resep Racikan',
                'kd_obat' => ['OBT001', 'OBT002'],
                'p1' => ['1', '1'],
                'p2' => ['1', '1'],
                'kandungan' => ['500', '500'],
                'jml' => ['1'],
            ]);

        $responseRacikanShort->assertStatus(422)
            ->assertJson([
                'status' => 'gagal',
                'pesan' => self::EXPECTED_DRUG_QTY_MSG,
                'message' => self::EXPECTED_DRUG_QTY_MSG,
            ]);
    }

    /**
     * @dataProvider invalidRacikanHeaderQuantityProvider
     */
    public function test_racikan_endpoints_reject_invalid_jumlah_racikan_with_422($invalidRacikanQty): void
    {
        $payload = [
            'nama_racikan' => 'Racikan Test',
            'aturan_racikan' => '3x1',
            'jumlah_racikan' => $invalidRacikanQty,
            'metode_racikan' => 'R01',
            'keterangan_racikan' => 'Resep Racikan',
            'kd_obat' => ['OBT001'],
            'p1' => ['1'],
            'p2' => ['1'],
            'kandungan' => ['500'],
            'jml' => ['5'],
        ];

        $this->withSession(['username' => 'D001'])
            ->postJson('/api/resep/racikan/dummy-no-rawat', $payload)
            ->assertStatus(422)
            ->assertJson([
                'status' => 'gagal',
                'pesan' => self::EXPECTED_RACIKAN_QTY_MSG,
                'message' => self::EXPECTED_RACIKAN_QTY_MSG,
            ]);

        $this->withSession(['username' => 'D001'])
            ->postJson('/api/ranap/resep/racikan/dummy-no-rawat', $payload)
            ->assertStatus(422)
            ->assertJson([
                'status' => 'gagal',
                'pesan' => self::EXPECTED_RACIKAN_QTY_MSG,
                'message' => self::EXPECTED_RACIKAN_QTY_MSG,
            ]);
    }

    public function test_rule_constants_accept_valid_and_reject_invalid_quantities(): void
    {
        $this->assertSame('required|numeric|gt:0', ResepController::RULE_JUMLAH_OBAT);
        $this->assertSame('required|integer|gt:0', ResepController::RULE_JUMLAH_RACIKAN);

        $this->assertFalse(
            Validator::make(['jumlah' => ['0.5']], ['jumlah.*' => ResepController::RULE_JUMLAH_OBAT])->fails()
        );
        $this->assertFalse(
            Validator::make(['jumlah' => ['1']], ['jumlah.*' => ResepController::RULE_JUMLAH_OBAT])->fails()
        );
        $this->assertTrue(
            Validator::make(['jumlah' => ['0']], ['jumlah.*' => ResepController::RULE_JUMLAH_OBAT])->fails()
        );

        $this->assertFalse(
            Validator::make(['jumlah_racikan' => '1'], ['jumlah_racikan' => ResepController::RULE_JUMLAH_RACIKAN])->fails()
        );
        $this->assertTrue(
            Validator::make(['jumlah_racikan' => '0.5'], ['jumlah_racikan' => ResepController::RULE_JUMLAH_RACIKAN])->fails()
        );
        $this->assertTrue(
            Validator::make(['jumlah_racikan' => '0'], ['jumlah_racikan' => ResepController::RULE_JUMLAH_RACIKAN])->fails()
        );
    }

    public function invalidDrugQuantityProvider(): array
    {
        return [
            'empty string' => [''],
            'zero' => ['0'],
            'negative' => ['-1'],
            'non-numeric' => ['abc'],
            'NaN string' => ['NaN'],
            'comma decimal' => ['0,5'],
        ];
    }

    public function invalidRacikanHeaderQuantityProvider(): array
    {
        return [
            'decimal 0.5' => ['0.5'],
            'empty string' => [''],
            'zero' => ['0'],
            'negative' => ['-1'],
            'non-numeric' => ['abc'],
        ];
    }

    public function test_racikan_calculation_parses_kandungan_and_never_displays_nan(): void
    {
        foreach (['ralan/resep', 'ranap/resep-ranap'] as $view) {
            $source = file_get_contents(resource_path("views/components/{$view}.blade.php"));

            $this->assertStringContainsString('parseKandungan($(".kandungan-"+index).val())', $source);
            $this->assertStringContainsString('validateRacikanQty(jumlah, jml, kandungan)', $source);
            $this->assertDoesNotMatchRegularExpression('/\.val\((kandungan|jml)\.toFixed/', $source);
        }
    }
}
