<?php

namespace App\Http\Controllers;

use App\Models\{Barang, Nota, Retur};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReturController extends Controller
{
    public const METODE = ['Tunai', 'Transfer Bank', 'E-Wallet', 'Voucher Toko'];
    public const METODE_ONLINE = ['Transfer Bank', 'E-Wallet', 'Voucher Toko'];
    public const ALASAN = ['Barang rusak / cacat', 'Kemasan rusak / penyok', 'Barang kedaluwarsa', 'Salah beli / berubah pikiran', 'Tidak sesuai pesanan', 'Salah kirim'];
    public const METODE_SUPPLIER = ['Barang pengganti', 'Potong tagihan', 'Uang kembali'];
    private const STATUS_TEKS = ['diajukan' => 'Menunggu', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'];

    public static function cariNota(?string $kode): ?Nota
    {
        $kode = strtoupper(trim((string) $kode));
        return $kode === '' ? null : Nota::where('no_nota', $kode)->first();
    }

    // Aturan isian yang dipakai bersama oleh pengajuan di toko dan pengajuan online
    public static function aturan(): array
    {
        return [
            'alasan'    => ['required', Rule::in(self::ALASAN)],
            'catatan'   => 'nullable|string|max:500',
            'jumlah'    => 'required|array',
            'jumlah.*'  => 'nullable|integer|min:0|max:99',
        ];
    }

    // Memilih barang dari nota: jumlah tidak boleh melebihi sisa yang belum diretur
    private static function pilihDariNota(Nota $nota, array $jumlah, ?int $kecuali = null): array
    {
        $pilih = [];
        foreach ($nota->itemRetur($kecuali) as $it) {
            $n = (int) ($jumlah[$it->barang_id] ?? 0);
            if ($n <= 0) {
                continue;
            }
            if ($n > $it->sisa) {
                throw ValidationException::withMessages(['jumlah' => $it->barang->nama_barang . ': maksimal ' . $it->sisa . ' yang dapat diretur (dibeli ' . $it->jumlah . ', sudah diretur ' . $it->diretur . ').']);
            }
            $pilih[] = [$it, $n];
        }
        if (! $pilih) {
            throw ValidationException::withMessages(['jumlah' => 'Pilih minimal satu barang yang akan diretur.']);
        }
        return $pilih;
    }

    // Membuat retur dari sebuah nota. Semua pemeriksaan dilakukan di server:
    // nota harus masih dalam masa retur dan jumlah tidak boleh melebihi sisa yang belum diretur.
    public static function buat(int $notaId, array $jumlah, array $d, int $penggunaId, string $sumber): Retur
    {
        return DB::transaction(function () use ($notaId, $jumlah, $d, $penggunaId, $sumber) {
            $nota = Nota::lockForUpdate()->findOrFail($notaId);

            if (! $nota->masihBisaRetur()) {
                throw ValidationException::withMessages(['no_nota' => 'Masa retur nota ' . $nota->no_nota . ' sudah berakhir (maksimal ' . Nota::MASA_RETUR_HARI . ' hari sejak pembelian).']);
            }

            $pilih = self::pilihDariNota($nota, $jumlah);

            $retur = Retur::create([
                'no_retur' => 'TMP-' . uniqid(), 'tanggal' => now(),
                'nama_pelanggan' => $nota->nama_pelanggan, 'no_hp' => $nota->no_hp,
                'no_nota' => $nota->no_nota, 'nota_id' => $nota->id,
                'sumber' => $sumber, 'channel' => $sumber === 'online' ? 'online' : 'langsung',
                'metode_diminta' => $d['metode_diminta'] ?? null, 'rekening_tujuan' => $d['rekening_tujuan'] ?? null,
                'pengguna_id' => $penggunaId, 'alasan' => $d['alasan'], 'kondisi' => $d['kondisi'] ?? 'layak_jual',
                'catatan' => $d['catatan'] ?? null, 'status' => 'diajukan', 'total_refund' => 0,
            ]);
            $retur->update(['no_retur' => Retur::formatNo($retur->id)]);

            $total = 0;
            foreach ($pilih as [$it, $n]) {
                $sub = $it->harga * $n;
                $total += $sub;
                $retur->detail()->create(['barang_id' => $it->barang_id, 'jumlah' => $n, 'harga' => $it->harga, 'subtotal' => $sub]);
            }
            $retur->update(['total_refund' => $total]);

            return $retur;
        });
    }

    private function bisaUbah(Retur $r): bool
    {
        $u = auth()->user();
        return $r->status === 'diajukan' && ($u->isAdmin() || $r->pengguna_id === $u->id);
    }

    private function bisaHapus(Retur $r): bool
    {
        return auth()->user()->isAdmin() ? true : $this->bisaUbah($r);
    }

    // Filter bersama untuk daftar retur dan ekspor: status, kata kunci, rentang tanggal
    private function saring(Request $r)
    {
        $r->validate(['dari' => 'nullable|date', 'sampai' => 'nullable|date']);
        $status = $r->query('status');
        $q = trim((string) $r->query('q'));
        return Retur::with('pengaju', 'pemroses')
            ->when($status, fn ($x, $s) => $x->where('status', $s))
            ->when($q, fn ($x, $s) => $x->where(fn ($w) => $w->where('no_retur', 'like', "%$s%")
                ->orWhere('nama_pelanggan', 'like', "%$s%")->orWhere('no_nota', 'like', "%$s%")))
            ->when($r->query('jenis'), fn ($x, $s) => $x->where('jenis', $s))
            ->when($r->query('dari'), fn ($x, $s) => $x->whereDate('tanggal', '>=', $s))
            ->when($r->query('sampai'), fn ($x, $s) => $x->whereDate('tanggal', '<=', $s));
    }

    public function index(Request $r)
    {
        $status = $r->query('status');
        $q = trim((string) $r->query('q'));
        $dari = $r->query('dari');
        $sampai = $r->query('sampai');
        $jenis = $r->query('jenis');
        $stat = [
            'total'    => Retur::count(),
            'menunggu' => Retur::where('status', 'diajukan')->count(),
            'selesai'  => Retur::where('status', 'selesai')->count(),
            'refund'   => (int) Retur::where('status', 'selesai')->sum('total_refund'),
        ];
        $retur = $this->saring($r)->latest('id')->paginate(8)->withQueryString();
        return view('retur.index', compact('retur', 'stat', 'status', 'q', 'dari', 'sampai', 'jenis'));
    }

    // Admin: unduh laporan retur (CSV, bisa dibuka di Excel) sesuai filter yang sedang dipakai
    public function export(Request $r)
    {
        $baris = $this->saring($r)->with('detail.barang')->latest('id')->get();
        $aman = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v;
        return response()->streamDownload(function () use ($baris, $aman) {
            $o = fopen('php://output', 'w');
            fwrite($o, "\xEF\xBB\xBF");
            fputcsv($o, ['No. Retur', 'Tanggal', 'Pelanggan', 'No. HP', 'No. Nota', 'Sumber', 'Alasan', 'Barang', 'Kondisi', 'Status', 'Total Refund', 'Metode Refund', 'Diproses Oleh', 'Tanggal Proses'], ';');
            foreach ($baris as $x) {
                fputcsv($o, [
                    $x->no_retur,
                    $x->tanggal->format('d/m/Y H:i'),
                    $aman($x->nama_pelanggan),
                    $aman($x->no_hp),
                    $aman($x->no_nota),
                    $x->jenis === 'supplier' ? 'Ke supplier' : ($x->channel === 'online' ? 'Online' : 'Toko'),
                    $aman($x->alasan),
                    $aman($x->detail->map(fn ($d) => $d->barang->nama_barang . ' x' . $d->jumlah)->implode(', ')),
                    $x->kondisi === 'layak_jual' ? 'Layak jual' : 'Rusak',
                    self::STATUS_TEKS[$x->status] ?? $x->status,
                    $x->total_refund,
                    $x->metode_refund,
                    $x->pemroses?->nama,
                    $x->tanggal_proses?->format('d/m/Y H:i'),
                ], ';');
            }
            fclose($o);
        }, 'laporan-retur-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // Langkah 1: cari nota. Langkah 2: pilih barang dari nota tersebut.
    public function create(Request $r)
    {
        $kode = trim((string) $r->query('nota'));
        $nota = self::cariNota($kode);
        $items = $nota ? $nota->itemRetur() : collect();
        // Daftar nota yang masih dalam masa retur, supaya petugas tinggal memilih
        $terbaru = $nota ? collect() : Nota::with('detail.barang')
            ->where('tanggal', '>=', now()->subDays(Nota::MASA_RETUR_HARI)->startOfDay())
            ->latest('tanggal')->limit(10)->get();
        return view('retur.create', compact('kode', 'nota', 'items', 'terbaru'));
    }

    public function store(Request $r)
    {
        $d = $r->validate(self::aturan() + [
            'no_nota' => 'required|string|max:50',
            'kondisi' => 'required|in:layak_jual,rusak',
        ], [
            'no_nota.required' => 'Nomor nota wajib diisi.',
            'jumlah.required'  => 'Pilih barang yang akan diretur.',
            'alasan.in'        => 'Alasan retur tidak valid.',
        ]);
        $nota = self::cariNota($d['no_nota']);
        if (! $nota) {
            throw ValidationException::withMessages(['no_nota' => 'Nota tidak ditemukan.']);
        }
        $retur = self::buat($nota->id, $d['jumlah'], $d, auth()->id(), 'toko');
        return redirect()->route('retur.show', $retur)->with('sukses', 'Pengajuan retur dicatat. Menunggu persetujuan admin.');
    }

    // Retur ke supplier: barang dari rak dikembalikan ke pemasok (rusak, kedaluwarsa, salah kirim)
    public function createSupplier()
    {
        $barang = Barang::orderBy('nama_barang')->get(['id', 'kode_barang', 'nama_barang', 'harga_jual', 'stok']);
        return view('retur.supplier', compact('barang'));
    }

    public function storeSupplier(Request $r)
    {
        $d = $r->validate([
            'supplier'          => 'required|string|max:100',
            'alasan'            => ['required', Rule::in(self::ALASAN)],
            'catatan'           => 'nullable|string|max:500',
            'items'             => 'required|array|min:1',
            'items.*.barang_id' => 'required|exists:tb_barang,id',
            'items.*.jumlah'    => 'required|integer|min:1|max:999',
        ], ['items.required' => 'Tambahkan minimal satu barang yang dikembalikan ke supplier.']);

        $retur = DB::transaction(function () use ($d) {
            $gabung = [];
            foreach ($d['items'] as $it) {
                $gabung[$it['barang_id']] = ($gabung[$it['barang_id']] ?? 0) + (int) $it['jumlah'];
            }
            $barang = Barang::whereIn('id', array_keys($gabung))->lockForUpdate()->get()->keyBy('id');
            foreach ($gabung as $id => $jml) {
                if ($jml > $barang[$id]->stok) {
                    throw ValidationException::withMessages(['items' => $barang[$id]->nama_barang . ': stok hanya ' . $barang[$id]->stok . ', tidak cukup untuk dikembalikan ke supplier.']);
                }
            }
            $retur = Retur::create([
                'no_retur' => 'TMP-' . uniqid(), 'tanggal' => now(), 'jenis' => 'supplier', 'supplier' => $d['supplier'],
                'nama_pelanggan' => $d['supplier'], 'sumber' => 'toko', 'channel' => 'langsung',
                'pengguna_id' => auth()->id(), 'alasan' => $d['alasan'], 'kondisi' => 'rusak',
                'catatan' => $d['catatan'] ?? null, 'status' => 'diajukan', 'total_refund' => 0,
            ]);
            $retur->update(['no_retur' => Retur::formatNo($retur->id)]);
            $total = 0;
            foreach ($gabung as $id => $jml) {
                $sub = $barang[$id]->harga_jual * $jml;
                $total += $sub;
                $retur->detail()->create(['barang_id' => $id, 'jumlah' => $jml, 'harga' => $barang[$id]->harga_jual, 'subtotal' => $sub]);
            }
            $retur->update(['total_refund' => $total]);
            return $retur;
        });
        return redirect()->route('retur.show', $retur)->with('sukses', 'Retur ke supplier dicatat. Menunggu persetujuan admin.');
    }

    public function show(Retur $retur)
    {
        $retur->load('pengaju', 'pemroses', 'detail.barang');
        return view('retur.show', [
            'retur' => $retur, 'bisaUbah' => $this->bisaUbah($retur), 'bisaHapus' => $this->bisaHapus($retur),
        ]);
    }

    public function edit(Retur $retur)
    {
        abort_unless($this->bisaUbah($retur), 403, 'Retur ini tidak dapat diubah.');
        $retur->load('detail.barang');
        $nota = null;
        $items = collect();
        $barang = collect();
        if ($retur->jenis === 'supplier') {
            $barang = Barang::orderBy('nama_barang')->get(['id', 'kode_barang', 'nama_barang', 'harga_jual', 'stok']);
        } elseif ($retur->nota_id) {
            $nota = Nota::find($retur->nota_id);
            $items = $nota ? $nota->itemRetur($retur->id) : collect();
        }
        $jumlahLama = $retur->detail->pluck('jumlah', 'barang_id');
        return view('retur.edit', compact('retur', 'nota', 'items', 'barang', 'jumlahLama'));
    }

    // Edit retur yang masih menunggu: barang, jumlah, alasan, kondisi, dan catatan
    public function update(Request $r, Retur $retur)
    {
        abort_unless($this->bisaUbah($retur), 403, 'Retur ini tidak dapat diubah.');
        $dasar = $r->validate([
            'alasan'  => ['required', Rule::in(self::ALASAN)],
            'kondisi' => 'nullable|in:layak_jual,rusak',
            'catatan' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($r, $retur, $dasar) {
            $retur = Retur::lockForUpdate()->findOrFail($retur->id);
            abort_unless($retur->status === 'diajukan', 422, 'Retur ini sudah diproses.');
            $data = ['alasan' => $dasar['alasan'], 'catatan' => $dasar['catatan'] ?? null];
            $baris = null;

            if ($retur->jenis === 'supplier') {
                $d = $r->validate([
                    'supplier'          => 'required|string|max:100',
                    'items'             => 'required|array|min:1',
                    'items.*.barang_id' => 'required|exists:tb_barang,id',
                    'items.*.jumlah'    => 'required|integer|min:1|max:999',
                ], ['items.required' => 'Tambahkan minimal satu barang.']);
                $gabung = [];
                foreach ($d['items'] as $it) {
                    $gabung[$it['barang_id']] = ($gabung[$it['barang_id']] ?? 0) + (int) $it['jumlah'];
                }
                $barang = Barang::whereIn('id', array_keys($gabung))->lockForUpdate()->get()->keyBy('id');
                $baris = [];
                foreach ($gabung as $id => $jml) {
                    if ($jml > $barang[$id]->stok) {
                        throw ValidationException::withMessages(['items' => $barang[$id]->nama_barang . ': stok hanya ' . $barang[$id]->stok . ', tidak cukup untuk dikembalikan ke supplier.']);
                    }
                    $baris[] = [$id, $jml, $barang[$id]->harga_jual];
                }
                $data['supplier'] = $d['supplier'];
                $data['nama_pelanggan'] = $d['supplier'];
            } else {
                if (! empty($dasar['kondisi'])) {
                    $data['kondisi'] = $dasar['kondisi'];
                }
                if ($retur->nota_id && $r->has('jumlah')) {
                    $r->validate(['jumlah' => 'required|array', 'jumlah.*' => 'nullable|integer|min:0|max:99']);
                    $nota = Nota::lockForUpdate()->findOrFail($retur->nota_id);
                    $baris = [];
                    foreach (self::pilihDariNota($nota, $r->input('jumlah'), $retur->id) as [$it, $n]) {
                        $baris[] = [$it->barang_id, $n, $it->harga];
                    }
                }
            }

            if ($baris !== null) {
                $retur->detail()->delete();
                $total = 0;
                foreach ($baris as [$barangId, $jml, $harga]) {
                    $total += $harga * $jml;
                    $retur->detail()->create(['barang_id' => $barangId, 'jumlah' => $jml, 'harga' => $harga, 'subtotal' => $harga * $jml]);
                }
                $data['total_refund'] = $total;
            }
            $retur->update($data);
        });
        return redirect()->route('retur.show', $retur)->with('sukses', 'Data retur berhasil diperbarui.');
    }

    // Hapus retur. Admin boleh menghapus retur yang sudah selesai: efek ke stok dibatalkan otomatis.
    public function destroy(Retur $retur)
    {
        abort_unless($this->bisaHapus($retur), 403, 'Retur ini tidak dapat dihapus.');
        DB::transaction(function () use ($retur) {
            $retur = Retur::with('detail')->lockForUpdate()->findOrFail($retur->id);
            if ($retur->status === 'selesai') {
                foreach ($retur->detail as $x) {
                    $b = Barang::lockForUpdate()->find($x->barang_id);
                    if ($retur->jenis === 'supplier') {
                        $b->increment('stok', $x->jumlah);          // barang yang tadinya keluar, kembali ke stok
                    } elseif ($retur->stok_kembali) {
                        if ($b->stok < $x->jumlah) {
                            throw ValidationException::withMessages(['stok' => $b->nama_barang . ': stok tinggal ' . $b->stok . ', tidak cukup untuk membatalkan retur ini.']);
                        }
                        $b->decrement('stok', $x->jumlah);          // stok yang tadinya bertambah, dikurangi lagi
                    }
                }
            }
            $retur->detail()->delete();
            $retur->delete();
        });
        return redirect()->route('retur.index')->with('sukses', 'Data retur berhasil dihapus.');
    }

    // Admin: setujui -> stok kembali (jika layak jual) + catat refund -> selesai
    public function setujui(Request $r, Retur $retur)
    {
        if ($retur->jenis === 'supplier') {
            return $this->setujuiSupplier($r, $retur);
        }
        $d = $r->validate([
            'metode_refund' => 'required|in:' . implode(',', self::METODE),
            'kondisi'       => 'required|in:layak_jual,rusak',
        ]);
        DB::transaction(function () use ($retur, $d) {
            $retur = Retur::with('detail')->lockForUpdate()->findOrFail($retur->id);
            abort_unless($retur->status === 'diajukan', 422, 'Retur ini sudah diproses.');
            $kembali = $d['kondisi'] === 'layak_jual';
            if ($kembali) {
                foreach ($retur->detail as $x) {
                    Barang::whereKey($x->barang_id)->increment('stok', $x->jumlah);
                }
            }
            $retur->update(['status' => 'selesai', 'kondisi' => $d['kondisi'], 'metode_refund' => $d['metode_refund'],
                'stok_kembali' => $kembali, 'diproses_oleh' => auth()->id(), 'tanggal_proses' => now()]);
        });
        return back()->with('sukses', 'Retur disetujui dan refund dicatat' . ($r->kondisi === 'layak_jual' ? ', stok bertambah.' : '.'));
    }

    // Retur ke supplier disetujui -> stok barang berkurang (barang keluar dari toko)
    private function setujuiSupplier(Request $r, Retur $retur)
    {
        $d = $r->validate(['metode_refund' => ['required', Rule::in(self::METODE_SUPPLIER)]]);
        DB::transaction(function () use ($retur, $d) {
            $retur = Retur::with('detail')->lockForUpdate()->findOrFail($retur->id);
            abort_unless($retur->status === 'diajukan', 422, 'Retur ini sudah diproses.');
            foreach ($retur->detail as $x) {
                $b = Barang::lockForUpdate()->find($x->barang_id);
                if ($b->stok < $x->jumlah) {
                    throw ValidationException::withMessages(['stok' => $b->nama_barang . ': stok tinggal ' . $b->stok . ', tidak cukup untuk dikembalikan ke supplier.']);
                }
                $b->decrement('stok', $x->jumlah);
            }
            $retur->update(['status' => 'selesai', 'metode_refund' => $d['metode_refund'], 'stok_kembali' => false,
                'diproses_oleh' => auth()->id(), 'tanggal_proses' => now()]);
        });
        return back()->with('sukses', 'Retur ke supplier disetujui, stok barang berkurang.');
    }

    public function tolak(Request $r, Retur $retur)
    {
        $d = $r->validate(['catatan_admin' => 'required|string|max:300']);
        abort_unless($retur->status === 'diajukan', 422, 'Retur ini sudah diproses.');
        $retur->update(['status' => 'ditolak', 'catatan_admin' => $d['catatan_admin'], 'diproses_oleh' => auth()->id(), 'tanggal_proses' => now()]);
        return back()->with('sukses', 'Pengajuan retur ditolak.');
    }
}
