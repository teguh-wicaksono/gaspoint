<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Support\XlsxWriter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Laporan penjualan untuk pengelola: tampil di web, ekspor Excel (.xlsx), dan halaman cetak (simpan sebagai PDF lewat dialog cetak browser).
 */
class LaporanController extends Controller
{
    private const STATUS = ['selesai' => 'Selesai', 'diproses' => 'Diproses', 'pending' => 'Pending', 'semua' => 'Semua status'];

    public function index(Request $request)
    {
        $f = $this->filter($request);

        return view('laporan.index', $f + [
            'ringkasan'  => $this->ringkasan($f),
            'pesanan'    => $this->query($f)->paginate(25)->withQueryString(),
            'statusOpsi' => self::STATUS,
        ]);
    }

    public function cetak(Request $request)
    {
        $f = $this->filter($request);

        return view('laporan.cetak', $f + [
            'ringkasan'   => $this->ringkasan($f),
            'pesanan'     => $this->query($f)->get(),
            'statusLabel' => self::STATUS[$f['status']],
        ]);
    }

    public function excel(Request $request)
    {
        $f = $this->filter($request);
        $r = $this->ringkasan($f);

        $rows = [
            [['Laporan Penjualan - Rumah Gas & Galon', XlsxWriter::TITLE]],
            ['Periode', $f['dari']->format('d/m/Y').' s/d '.$f['sampai']->format('d/m/Y')],
            ['Status', self::STATUS[$f['status']]],
            ['Jumlah pesanan', $r['jumlah']],
            ['Total penjualan (Rp)', $r['total']],
            [],
            array_map(fn ($h) => [$h, XlsxWriter::BOLD], ['No. Pesanan', 'Tanggal', 'Pembeli', 'No. HP', 'Metode', 'Pembayaran', 'Item', 'Kurir', 'Status', 'Total (Rp)']),
        ];

        foreach ($this->query($f)->cursor() as $p) {
            $rows[] = [
                $p->kode, $p->tanggal->format('d/m/Y'), $p->nama_pembeli, $p->no_hp,
                $p->metode === 'antar' ? 'Antar' : 'Langsung', $p->pembayaran_label, $p->ringkasan_barang,
                $p->kurir->name ?? '-', ucfirst($p->status), (int) $p->total_harga,
            ];
        }

        $rows[] = [];
        $rows[] = [['Total', XlsxWriter::BOLD], '', '', '', '', '', '', '', '', [$r['total'], XlsxWriter::BOLD_NUM]];

        $nama = 'laporan-penjualan-'.$f['dari']->format('Ymd').'-'.$f['sampai']->format('Ymd').'.xlsx';

        return response(XlsxWriter::make('Laporan Penjualan', $rows, [12, 12, 22, 16, 10, 20, 44, 16, 11, 16]), 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$nama.'"',
        ]);
    }

    /** Filter dari query string; bawaan: bulan ini, status selesai (sama dengan hitungan omzet dashboard). */
    private function filter(Request $request): array
    {
        $v = $request->validate([
            'dari'   => 'nullable|date',
            'sampai' => 'nullable|date|after_or_equal:dari',
            'status' => ['nullable', Rule::in(array_keys(self::STATUS))],
        ], [
            'sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        return [
            'dari'   => Carbon::parse($v['dari'] ?? now()->startOfMonth())->startOfDay(),
            'sampai' => Carbon::parse($v['sampai'] ?? now())->startOfDay(),
            'status' => $v['status'] ?? 'selesai',
        ];
    }

    private function base(array $f)
    {
        return Pesanan::query()
            ->whereDate('tanggal', '>=', $f['dari'])
            ->whereDate('tanggal', '<=', $f['sampai'])
            ->when($f['status'] !== 'semua', fn ($q) => $q->where('status', $f['status']));
    }

    private function query(array $f)
    {
        return $this->base($f)->with('detail.barang', 'kurir')->orderBy('tanggal')->orderBy('id_pesanan');
    }

    /** Jumlah dan total penjualan, dipecah per pembayaran dan per metode (dihitung di database). */
    private function ringkasan(array $f): array
    {
        $total = $this->base($f)->selectRaw('count(*) as jumlah, coalesce(sum(total_harga), 0) as total')->first();

        $pecah = fn (string $kolom) => $this->base($f)->selectRaw("$kolom as kunci, count(*) as jumlah, coalesce(sum(total_harga), 0) as total")
            ->groupBy($kolom)->orderByDesc('total')->get()
            ->map(fn ($r) => ['kunci' => $r->kunci, 'jumlah' => (int) $r->jumlah, 'total' => (int) $r->total]);

        return [
            'jumlah'        => (int) $total->jumlah,
            'total'         => (int) $total->total,
            'perPembayaran' => $pecah('pembayaran')->map(fn ($r) => ['label' => Pesanan::PEMBAYARAN[$r['kunci']] ?? 'Tidak dicatat'] + $r),
            'perMetode'     => $pecah('metode')->map(fn ($r) => ['label' => $r['kunci'] === 'antar' ? 'Antar' : 'Langsung'] + $r),
        ];
    }
}
