<?php

namespace App\Http\Controllers\Ralan;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Request;

class PasienRalanController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('loginauth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        $kd_poli = session()->get('kd_poli');
        $kd_dokter = session()->get('username');
        $kd_sps = session()->get('kd_sps');
        $tanggal = Request::get('tanggal') ?? date('Y-m-d');
        $heads = ['No. Reg', 'Nama Pasien', 'No Rawat', 'Telp', 'Dokter', 'Status'];
        $headsInternal = ['No. Reg', 'No. RM', 'Nama Pasien', 'Dokter', 'Status'];
        if ($kd_dokter == '86062112' || $kd_dokter == 'SP0000005' || $kd_dokter == 'SP0000002' || $kd_dokter == 'SP0000006') {
            $data = DB::table('reg_periksa')
                ->join('pasien', 'reg_periksa.no_rkm_medis', '=', 'pasien.no_rkm_medis')
                ->join('dokter', 'dokter.kd_dokter', '=', 'reg_periksa.kd_dokter')
                ->leftJoin('resume_pasien', 'reg_periksa.no_rawat', '=', 'resume_pasien.no_rawat')
                ->where('reg_periksa.kd_poli', $kd_poli)
                ->where('tgl_registrasi', $tanggal)
                ->where('reg_periksa.status_lanjut', 'Ralan')
                // ->where('reg_periksa.kd_dokter', $kd_dokter)
                ->orderBy('reg_periksa.jam_reg', 'desc')
                ->select('reg_periksa.no_reg', 'pasien.nm_pasien', 'reg_periksa.no_rawat', 'pasien.no_tlp', 'dokter.nm_dokter', 'reg_periksa.stts', 'pasien.no_rkm_medis', 'resume_pasien.diagnosa_utama')
                ->get();
        } else {
            $data = DB::table('reg_periksa')
                ->join('pasien', 'reg_periksa.no_rkm_medis', '=', 'pasien.no_rkm_medis')
                ->join('dokter', 'dokter.kd_dokter', '=', 'reg_periksa.kd_dokter')
                ->leftJoin('resume_pasien', 'reg_periksa.no_rawat', '=', 'resume_pasien.no_rawat')
                ->where('reg_periksa.kd_poli', $kd_poli)
                ->where('tgl_registrasi', $tanggal)
                ->where('reg_periksa.kd_dokter', $kd_dokter)
                ->where('reg_periksa.status_lanjut', 'Ralan')
                ->orderBy('reg_periksa.jam_reg', 'desc')
                ->select('reg_periksa.no_reg', 'pasien.nm_pasien', 'reg_periksa.no_rawat', 'pasien.no_tlp', 'dokter.nm_dokter', 'reg_periksa.stts', 'pasien.no_rkm_medis', 'resume_pasien.diagnosa_utama')
                ->get();
        }

        return view('ralan.pasien-ralan', [
            'nm_poli' => $this->getPoliklinik($kd_poli),
            'heads' => $heads,
            'data' => $data,
            'tanggal' => $tanggal,
            'headsInternal' => $headsInternal,
            'dataInternal' => $this->getRujukInternal($tanggal)
        ]);
    }

    public function igd()
    {
        $kd_poli = 'IGDK';
        $kd_dokter = session()->get('username');
        $kd_sps = session()->get('kd_sps');
        $tanggal = Request::get('tanggal') ?? date('Y-m-d');
        $heads = ['No. Reg', 'Nama Pasien', 'No Rawat', 'Telp', 'Dokter', 'Status'];
        $headsInternal = ['No. Reg', 'No. RM', 'Nama Pasien', 'Dokter', 'Status'];
        $data = DB::table('reg_periksa')
            ->join('pasien', 'reg_periksa.no_rkm_medis', '=', 'pasien.no_rkm_medis')
            ->join('dokter', 'dokter.kd_dokter', '=', 'reg_periksa.kd_dokter')
            ->leftJoin('resume_pasien', 'reg_periksa.no_rawat', '=', 'resume_pasien.no_rawat')
            ->where('reg_periksa.kd_poli', $kd_poli)
            ->where('tgl_registrasi', $tanggal)
            // ->where('reg_periksa.kd_dokter', $kd_dokter)
            ->orderBy('reg_periksa.jam_reg', 'desc')
            ->select('reg_periksa.no_reg', 'pasien.nm_pasien', 'reg_periksa.no_rawat', 'pasien.no_tlp', 'dokter.nm_dokter', 'reg_periksa.stts', 'pasien.no_rkm_medis', 'resume_pasien.diagnosa_utama')
            ->get();

        return view('igd', [
            'nm_poli' => $this->getPoliklinik($kd_poli),
            'heads' => $heads,
            'data' => $data,
            'tanggal' => $tanggal,
        ]);
    }

    private function getPoliklinik($kd_poli)
    {
        $poli = DB::table('poliklinik')->where('kd_poli', $kd_poli)->first();
        return $poli->nm_poli;
    }

    private function getRujukInternal($tanggal)
    {
        return DB::table('reg_periksa')
            ->join('pasien', 'reg_periksa.no_rkm_medis', '=', 'pasien.no_rkm_medis')
            ->join('rujukan_internal_poli', 'reg_periksa.no_rawat', '=', 'rujukan_internal_poli.no_rawat')
            ->join('dokter', 'dokter.kd_dokter', '=', 'rujukan_internal_poli.kd_dokter')
            ->leftJoin('kamar_inap', 'reg_periksa.no_rawat', '=', 'kamar_inap.no_rawat')
            ->leftJoin('kamar', 'kamar.kd_kamar', '=', 'kamar_inap.kd_kamar')
            ->where('rujukan_internal_poli.kd_poli', session()->get('kd_poli'))
            ->where('reg_periksa.tgl_registrasi', $tanggal)
            ->select('reg_periksa.no_reg', 'reg_periksa.no_rkm_medis', 'reg_periksa.no_rawat', 'pasien.nm_pasien', 'dokter.nm_dokter', 'reg_periksa.stts', 'reg_periksa.status_lanjut', 'kamar.kd_bangsal', 'rujukan_internal_poli.kd_poli')
            ->get();
    }

    public static function encryptData($data)
    {
        $data = Crypt::encrypt($data);
        return $data;
    }
}
