<?php

namespace Tests\Feature;

use App\Models\Rapat;
use App\Models\RapatDokumen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RapatDokumenTest extends TestCase
{
    use RefreshDatabase;

    public function test_undangan_dapat_diunduh_dari_database_dan_diganti(): void
    {
        Storage::fake('local');
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'Password123']);
        $admin->forceFill(['role' => User::SUPER_ADMIN, 'aktif' => 1, 'wajib_ganti_password' => 0])->save();
        $rapat = Rapat::create([
            'judul_rapat' => 'Rapat uji',
            'tanggal_rapat' => '2030-01-01',
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'tipe_lokasi' => 'Luring',
            'detail_lokasi' => 'Ruang rapat',
            'status' => 'aktif',
        ]);
        $pdf = "%PDF-1.4\nDokumen pertama";
        $this->actingAs($admin)->post(route('admin.rapat.dokumen.upload', [$rapat->id, 'undangan']), [
            'jenis_dokumen' => 'undangan',
            'dokumen' => UploadedFile::fake()->createWithContent('undangan.pdf', $pdf),
        ])->assertRedirect(route('admin.rapat.show', $rapat->id));

        $path = $rapat->fresh()->undangan_path;
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseHas('rapat_dokumen', ['rapat_id' => $rapat->id, 'jenis' => 'undangan']);
        $this->get(route('admin.rapat.dokumen.download', [$rapat->id, 'undangan']))
            ->assertOk()->assertContent($pdf);

        $baru = "%PDF-1.4\nDokumen pengganti";
        $this->post(route('admin.rapat.dokumen.upload', [$rapat->id, 'undangan']), [
            'jenis_dokumen' => 'undangan',
            'dokumen' => UploadedFile::fake()->createWithContent('baru.pdf', $baru),
        ])->assertRedirect(route('admin.rapat.show', $rapat->id));
        $this->assertNotSame($path, $rapat->fresh()->undangan_path);
        $this->assertSame(1, RapatDokumen::where('rapat_id', $rapat->id)->count());
        $this->get(route('admin.rapat.dokumen.download', [$rapat->id, 'undangan']))
            ->assertOk()->assertContent($baru);
    }
}
