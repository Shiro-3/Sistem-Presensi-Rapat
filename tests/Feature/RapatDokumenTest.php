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
        $this->get(route('admin.rapat.show', $rapat->id))
            ->assertOk()->assertSee('Unduh Dokumen Rapat')
            ->assertSee('aria-label="Unduh Undangan"', false)
            ->assertDontSee('aria-label="Unduh Notulensi"', false)
            ->assertSee('Belum diunggah');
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

    public function test_notulensi_dan_foto_dapat_diunggah_terpisah(): void
    {
        Storage::fake('local');
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'Password123']);
        $admin->forceFill(['role' => User::ADMIN, 'aktif' => 1, 'wajib_ganti_password' => 0])->save();
        $rapat = Rapat::create([
            'judul_rapat' => 'Rapat uji terpisah',
            'tanggal_rapat' => '2030-01-01',
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'tipe_lokasi' => 'Luring',
            'detail_lokasi' => 'Ruang rapat',
            'status' => 'aktif',
        ]);
        $url = route('admin.rapat.dokumen.upload', [$rapat->id, 'notulensi']);
        $this->actingAs($admin)->post($url, ['jenis_dokumen' => 'notulensi'])
            ->assertSessionHasErrors(['dokumen', 'foto_rapat']);

        $this->post($url, [
            'jenis_dokumen' => 'notulensi',
            'foto_rapat' => UploadedFile::fake()->image('foto.png'),
        ])->assertRedirect(route('admin.rapat.show', $rapat->id))->assertSessionHasNoErrors();
        $fotoPath = $rapat->fresh()->foto_rapat_path;
        $this->assertNotNull($fotoPath);
        $this->assertNull($rapat->fresh()->notulensi_path);

        $pdf = "%PDF-1.4\nNotulensi";
        $this->post($url, [
            'jenis_dokumen' => 'notulensi',
            'dokumen' => UploadedFile::fake()->createWithContent('notulensi.pdf', $pdf),
        ])->assertRedirect(route('admin.rapat.show', $rapat->id))->assertSessionHasNoErrors();
        $notulensiPath = $rapat->fresh()->notulensi_path;
        $this->assertSame($fotoPath, $rapat->fresh()->foto_rapat_path);
        $this->get(route('admin.rapat.dokumen.download', [$rapat->id, 'notulensi']))
            ->assertOk()->assertContent($pdf);
        $this->get(route('admin.rapat.dokumen.download', [$rapat->id, 'foto']))->assertOk();

        $this->post($url, [
            'jenis_dokumen' => 'notulensi',
            'foto_rapat' => UploadedFile::fake()->image('foto-baru.png'),
        ])->assertRedirect(route('admin.rapat.show', $rapat->id))->assertSessionHasNoErrors();
        $this->assertNotSame($fotoPath, $rapat->fresh()->foto_rapat_path);
        $this->assertSame($notulensiPath, $rapat->fresh()->notulensi_path);
        $this->assertSame(2, RapatDokumen::where('rapat_id', $rapat->id)->count());
    }

    public function test_kelola_dokumen_menyimpan_hanya_file_yang_dipilih(): void
    {
        Storage::fake('local');
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'Password123']);
        $admin->forceFill(['role' => User::ADMIN, 'aktif' => 1, 'wajib_ganti_password' => 0])->save();
        $rapat = Rapat::create([
            'judul_rapat' => 'Rapat dokumen',
            'tanggal_rapat' => '2030-01-01',
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'tipe_lokasi' => 'Luring',
            'detail_lokasi' => 'Ruang rapat',
            'status' => 'aktif',
        ]);
        $url = route('admin.rapat.dokumen.simpan', $rapat->id);
        $this->actingAs($admin)->get(route('admin.rapat.show', $rapat->id))
            ->assertOk()->assertSee('Kelola Dokumen')->assertSee('bi-repeat')
            ->assertDontSee('Unduh Dokumen Rapat');
        $this->post($url, [])->assertSessionHasErrors(['notulensi', 'foto_rapat', 'undangan']);

        $this->post($url, [
            'notulensi' => UploadedFile::fake()->createWithContent('notulensi.pdf', "%PDF-1.4\nNotulensi"),
            'foto_rapat' => UploadedFile::fake()->image('foto.png'),
            'undangan' => UploadedFile::fake()->createWithContent('undangan.pdf', "%PDF-1.4\nUndangan"),
        ])->assertSessionHasNoErrors();
        $awal = $rapat->fresh();
        $this->assertSame(3, RapatDokumen::where('rapat_id', $rapat->id)->count());
        $this->get(route('admin.rapat.show', $rapat->id))
            ->assertOk()->assertSee('aria-label="Unduh Undangan"', false)
            ->assertSee('aria-label="Unduh Notulensi"', false)
            ->assertSee('aria-label="Unduh Foto Bukti Rapat"', false);

        $this->post($url, [
            'undangan' => UploadedFile::fake()->createWithContent('baru.pdf', "%PDF-1.4\nUndangan baru"),
        ])->assertSessionHasNoErrors();
        $baru = $rapat->fresh();
        $this->assertNotSame($awal->undangan_path, $baru->undangan_path);
        $this->assertSame($awal->notulensi_path, $baru->notulensi_path);
        $this->assertSame($awal->foto_rapat_path, $baru->foto_rapat_path);

        $this->post($url, ['foto_rapat' => UploadedFile::fake()->image('foto-baru.png')])
            ->assertSessionHasNoErrors();
        $fotoBaru = $rapat->fresh();
        $this->assertNotSame($baru->foto_rapat_path, $fotoBaru->foto_rapat_path);
        $this->assertSame($baru->undangan_path, $fotoBaru->undangan_path);
        $this->assertSame($baru->notulensi_path, $fotoBaru->notulensi_path);

        $this->post($url, [
            'notulensi' => UploadedFile::fake()->createWithContent('notulensi-baru.pdf', "%PDF-1.4\nNotulensi baru"),
        ])->assertSessionHasNoErrors();
        $akhir = $rapat->fresh();
        $this->assertNotSame($fotoBaru->notulensi_path, $akhir->notulensi_path);
        $this->assertSame($fotoBaru->foto_rapat_path, $akhir->foto_rapat_path);
        $this->assertSame($fotoBaru->undangan_path, $akhir->undangan_path);
        $this->get(route('admin.rapat.dokumen.download', [$rapat->id, 'notulensi']))
            ->assertOk()->assertContent("%PDF-1.4\nNotulensi baru");
    }
}
