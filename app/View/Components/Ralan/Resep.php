<?php

namespace App\View\Components\ralan;

use Illuminate\Support\Facades\Crypt;
use Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\Component;

class Resep extends Component
{
    public $heads, $riwayatPeresepan, $resep, $dokter, $noRM, $noRawat, $encryptNoRawat, $encryptNoRM, $dataMetodeRacik;
    public $totalHargaObat, $totalPpn, $totalDenganPpn;
    public $poli;
    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct($poli = null)
    {
        $this->noRawat = Request::get('no_rawat');
        $this->noRM = Request::get('no_rm');
        $this->encryptNoRawat = $this->encryptData($this->noRawat);
        $this->encryptNoRM = $this->encryptData($this->noRM);
        $this->dokter = session()->get('username');

        // Prioritas penentuan kd_poli untuk depo farmasi:
        // 1. Parameter eksplisit $poli
        // 2. Request parameter 'kd_poli' (misalnya diklik dari tab Rujuk Internal)
        // 3. Cek rujukan_internal_poli untuk no_rawat ini jika ada
        // 4. Fallback ke session('kd_poli')
        $requestPoli = Request::get('kd_poli');
        if (!empty($poli)) {
            $this->poli = trim($poli);
        } elseif (!empty($requestPoli)) {
            $this->poli = trim($requestPoli);
        } elseif (!empty(session()->get('kd_poli'))) {
            $this->poli = trim(session()->get('kd_poli'));
        } elseif (!empty($this->noRawat)) {
            $rujukan = DB::table('rujukan_internal_poli')
                ->where('no_rawat', $this->noRawat)
                ->first();
            $this->poli = trim($rujukan->kd_poli ?? '');
        } else {
            $this->poli = '';
        }
        $this->heads = ['Nomor Resep', 'Dokter', 'Tanggal', 'Detail Resep', 'Aksi'];
        $this->riwayatPeresepan = DB::table('reg_periksa')
            ->join('resep_obat', 'reg_periksa.no_rawat', '=', 'resep_obat.no_rawat')
            ->join('dokter', 'resep_obat.kd_dokter', '=', 'dokter.kd_dokter')
            // ->where('resep_obat.kd_dokter', $this->dokter)
            ->where('reg_periksa.no_rkm_medis', $this->noRM)
            ->where('reg_periksa.status_lanjut', 'Ralan')
            ->orderBy('resep_obat.tgl_peresepan', 'desc')
            ->orderByDesc('resep_obat.jam_peresepan')
            ->select('resep_obat.no_resep', 'resep_obat.tgl_peresepan', 'dokter.nm_dokter')
            ->limit(5)
            ->get();

        $this->resep = DB::table('resep_dokter')
            ->join('databarang', 'resep_dokter.kode_brng', '=', 'databarang.kode_brng')
            ->join('resep_obat', 'resep_obat.no_resep', '=', 'resep_dokter.no_resep')
            ->where('resep_obat.no_rawat', $this->noRawat)
            ->where('resep_obat.kd_dokter', $this->dokter)
            ->select(
                'resep_dokter.no_resep', 'resep_dokter.kode_brng', 'resep_dokter.jml',
                'databarang.nama_brng', 'databarang.ralan as harga_satuan',
                'resep_dokter.aturan_pakai', 'resep_obat.tgl_peresepan', 'resep_obat.jam_peresepan'
            )
            ->get();

        // Total harga obat dan total + PPN (11%) dari databarang.ralan
        $ppnRate = 0.11;
        $this->totalHargaObat = $this->resep->sum(function ($r) {
            return (float) ($r->jml ?? 0) * (float) ($r->harga_satuan ?? 0);
        });
        $this->totalPpn = $this->totalHargaObat * $ppnRate;
        $this->totalDenganPpn = $this->totalHargaObat + $this->totalPpn;

        $this->dataMetodeRacik = DB::table('metode_racik')
            ->get();
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return \Illuminate\Contracts\View\View|\Closure|string
     */
    public function render()
    {
        return view('components.ralan.resep', [
            'heads' => $this->heads,
            'riwayatPeresepan' => $this->riwayatPeresepan,
            'resep' => $this->resep,
            'no_rawat' => $this->noRawat,
            'encryptNoRawat' => $this->encryptNoRawat,
            'encryptNoRM' => $this->encryptNoRM,
            'poli' => $this->poli,
            'dataMetodeRacik' => $this->dataMetodeRacik,
            'resepRacikan' => $this->getResepRacikan($this->noRM, session()->get('username')),
            'totalHargaObat' => $this->totalHargaObat,
            'totalPpn' => $this->totalPpn,
            'totalDenganPpn' => $this->totalDenganPpn,
        ]);
    }

    public static function getResepObat($noResep)
    {
        $data = DB::table('resep_dokter')
            ->join('databarang', 'resep_dokter.kode_brng', '=', 'databarang.kode_brng')
            ->where('resep_dokter.no_resep', $noResep)
            ->select('databarang.nama_brng', 'resep_dokter.jml', 'resep_dokter.aturan_pakai')
            ->get();

        return $data;
    }

    public static function getDetailRacikan($noResep)
    {
        return DB::table('resep_dokter_racikan_detail')
            ->join('databarang', 'resep_dokter_racikan_detail.kode_brng', '=', 'databarang.kode_brng')
            ->where('resep_dokter_racikan_detail.no_resep', $noResep)
            ->select('databarang.nama_brng', 'resep_dokter_racikan_detail.*')
            ->get();
    }

    public function getResepRacikan($noRM, $kdDokter)
    {
        $data = DB::table('resep_dokter_racikan')
            ->join('resep_obat', 'resep_dokter_racikan.no_resep', '=', 'resep_obat.no_resep')
            ->join('reg_periksa', 'resep_obat.no_rawat', '=', 'reg_periksa.no_rawat')
            ->join('metode_racik', 'resep_dokter_racikan.kd_racik', '=', 'metode_racik.kd_racik')
            ->where([
                ['reg_periksa.no_rkm_medis', '=', $noRM],
                ['resep_obat.kd_dokter', '=', $kdDokter]
            ])
            ->select('resep_dokter_racikan.*', 'resep_obat.tgl_peresepan', 'resep_obat.jam_peresepan', 'metode_racik.nm_racik')
            ->orderBy('resep_obat.tgl_peresepan', 'desc')
            ->get();
        return $data;
    }

    public function encryptData($data)
    {
        $data = Crypt::encrypt($data);
        return $data;
    }
}
