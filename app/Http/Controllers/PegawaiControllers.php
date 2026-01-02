
<?php
use App\Models\Pegawai;
use Illuminate\Http\Request;

class PegawaiController extends Controller
{
    // ... method index, create, store, edit, update, dll.

    /**
     * Hapus data pegawai dari database.
     *
     * @param  string  $nip
     * @return \Illuminate\Http\Response
     */
    public function destroy($nip)
    {
        $pegawai = Pegawai::where('nip', $nip)->first();

        if (!$pegawai) {
            return back()->with('error', 'Pegawai tidak ditemukan.');
        }

        // Panggilan delete() ini akan memicu event 'deleting'
        // di model Pegawai, yang kemudian menghapus JatahCuti dan PengajuanCuti.
        $pegawai->delete(); 

        // Ganti 'pegawai.index' dengan nama rute yang benar jika berbeda
        return redirect()->route('pegawai.index')->with('success', 'Data pegawai berhasil dihapus secara keseluruhan.');
    }
}