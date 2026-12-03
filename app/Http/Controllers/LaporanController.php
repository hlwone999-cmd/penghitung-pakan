<?php

namespace App\Http\Controllers;

use App\Exports\FormulasiExport;
use App\Models\Formulasi;
use App\Models\Laporan;
use App\Support\AuditLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class LaporanController extends Controller
{
    public function pdf(Request $request, Formulasi $formulasi)
    {
        $this->authorize('export', $formulasi);
        $formulasi->load('user');
        $pdf = Pdf::loadView('laporan.pdf', ['f' => $formulasi])->setPaper('a4');
        $nama = $this->namaFile($formulasi, 'pdf');
        $path = 'laporan/'.$nama;
        Storage::put($path, $pdf->output());
        $this->catat($request, $formulasi, 'PDF', $path);

        return Storage::download($path, $nama, ['Content-Type' => 'application/pdf']);
    }

    public function excel(Request $request, Formulasi $formulasi)
    {
        $this->authorize('export', $formulasi);
        $formulasi->load('user');
        $nama = $this->namaFile($formulasi, 'xlsx');
        $path = 'laporan/'.$nama;
        Excel::store(new FormulasiExport($formulasi), $path);
        $this->catat($request, $formulasi, 'EXCEL', $path);

        return Storage::download($path, $nama);
    }

    private function namaFile(Formulasi $f, string $ext): string
    {
        return 'formulasi-'.$f->id.'-'.Str::slug(Str::limit($f->nama, 40, '')).'-'.now()->format('Ymd-His').'.'.$ext;
    }

    private function catat(Request $request, Formulasi $f, string $tipe, string $path): void
    {
        Laporan::create(['user_id' => $request->user()->id, 'formulasi_id' => $f->id, 'tipe' => $tipe, 'path_file' => $path]);
        AuditLogger::log('ekspor '.$tipe, $f);
    }
}
