<?php

namespace App\Support;

use finfo;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/** Ijazah, NIB, dan bukti transfer: disimpan terenkripsi (Crypt, AES-256-CBC) di disk privat dan didekripsi hanya di memori saat dibuka. */
class BerkasPrivat
{
    /** Awalan berkas terenkripsi, untuk membedakannya dari berkas lama yang masih polos. */
    public const TANDA = "ALUMNIMAP-ENC-1\n";

    /** Folder di disk privat yang diperiksa perintah berkas:enkripsi. private/ijazah berasal dari versi lama. */
    private const FOLDER = ['ijazah', 'nib', 'bukti-transfer', 'private/ijazah'];

    private const JENIS = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];

    /** Panggil hanya setelah jenis dan ukuran berkas divalidasi. */
    public static function simpan(UploadedFile $berkas, string $folder): string
    {
        $path = $folder.'/'.$berkas->hashName();
        if (! Storage::disk('local')->put($path, self::enkripsi($berkas->getContent()))) {
            throw new RuntimeException('Berkas gagal disimpan.');
        }

        return $path;
    }

    public static function enkripsi(string $isi): string
    {
        return self::TANDA.Crypt::encryptString($isi);
    }

    /**
     * Isi asli berkas. Berkas lama yang belum terenkripsi dikembalikan apa adanya.
     *
     * @throws DecryptException jika berkas rusak, bukan dokumen, atau kuncinya tidak cocok
     */
    public static function buka(string $path): string
    {
        $isi = (string) Storage::disk('local')->get($path);
        if (self::terenkripsi($isi)) {
            return Crypt::decryptString(substr($isi, strlen(self::TANDA)));
        }

        return self::jenis($isi) ? $isi : throw new DecryptException('Isi berkas tidak dikenali.');
    }

    /** Pemanggil wajib memeriksa hak akses dan keberadaan berkas lebih dulu. */
    public static function tampilkan(string $path): Response
    {
        $ekstensi = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        try {
            $isi = self::buka($path);
        } catch (DecryptException $e) {
            Log::warning('Berkas privat tidak bisa dibuka.', ['berkas' => $path, 'sebab' => $e->getMessage()]);

            return response()->view('berkas-rusak', status: 422)->header('Cache-Control', 'private, no-store');
        }

        return response($isi, 200, [
            'Content-Type' => self::jenis($isi) ?? self::JENIS[$ekstensi] ?? 'application/octet-stream',
            'Content-Length' => strlen($isi),
            'Content-Disposition' => 'inline; filename="'.basename($path).'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Enkripsi berkas lama. Berkas asli baru diganti setelah salinannya terbukti bisa didekripsi menjadi isi yang sama.
     *
     * @return array{dienkripsi: int, sudah: int, asing: int, rusak: int, gagal: int}
     */
    public static function enkripsiLama(bool $cobaSaja): array
    {
        $disk = Storage::disk('local');
        $jumlah = ['dienkripsi' => 0, 'sudah' => 0, 'asing' => 0, 'rusak' => 0, 'gagal' => 0];

        foreach (self::FOLDER as $folder) {
            foreach ($disk->allFiles($folder) as $path) {
                if (str_ends_with($path, '.tmp') || basename($path) === '.gitignore') {
                    continue; // .tmp: sisa proses yang terputus, ditimpa saat berkas aslinya diproses ulang
                }
                $jumlah[self::enkripsiSatu($path, $cobaSaja)]++;
            }
        }

        return $jumlah;
    }

    private static function enkripsiSatu(string $path, bool $cobaSaja): string
    {
        $disk = Storage::disk('local');
        $isi = $disk->get($path);
        if ($isi === null) {
            return 'gagal';
        }
        if (self::terenkripsi($isi)) {
            try {
                self::buka($path);

                return 'sudah';
            } catch (DecryptException) {
                return 'rusak';
            }
        }
        if (! self::jenis($isi)) {
            return 'asing';
        }
        if ($cobaSaja) {
            return 'dienkripsi';
        }

        $sementara = $path.'.tmp';
        try {
            if ($disk->put($sementara, self::enkripsi($isi)) && self::buka($sementara) === $isi && $disk->move($sementara, $path)) {
                return 'dienkripsi';
            }
        } catch (DecryptException) {
            // salinannya tidak sama, berkas asli dibiarkan
        }
        $disk->delete($sementara);

        return 'gagal';
    }

    private static function terenkripsi(string $isi): bool
    {
        return str_starts_with($isi, self::TANDA);
    }

    /** Jenis berkas dari isinya, atau null jika bukan PDF, JPG, atau PNG. */
    private static function jenis(string $isi): ?string
    {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($isi);

        return in_array($mime, self::JENIS, true) ? $mime : null;
    }
}
