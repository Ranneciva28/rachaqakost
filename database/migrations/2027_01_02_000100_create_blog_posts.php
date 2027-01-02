<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('blog_posts', function (Blueprint $table) {
            $table->id();
            $table->string('title',160);
            $table->string('slug',140)->unique();
            $table->string('excerpt',350);
            $table->mediumText('body');
            $table->string('seo_title',80)->nullable();
            $table->string('seo_description',180)->nullable();
            $table->foreignId('cover_media_id')->nullable()->constrained('media_files')->nullOnDelete();
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['is_published','published_at']);
        });

        // Seed one useful launch article; it remains editable through the Owner panel.
        DB::table('blog_posts')->insert([
            'title'=>'Penginapan Dekat RS Krakatau Medika Cilegon: Panduan untuk Keluarga Pasien',
            'slug'=>'penginapan-dekat-rs-krakatau-medika-cilegon',
            'excerpt'=>'Sedang mendampingi keluarga berobat atau menjenguk pasien di RSKM? Simak cara memilih tempat menginap di Kotabumi, Purwakarta, Cilegon, dan cara memesan kamar Rachaqa Kost.',
            'seo_title'=>'Penginapan Dekat RS Krakatau Medika Cilegon | Rachaqa Kost',
            'seo_description'=>'Cari kost atau penginapan untuk keluarga pasien RS Krakatau Medika Cilegon? Kenali area Kotabumi, pilihan sewa harian dan mingguan, serta cara reservasi.',
            'body'=><<<'MARKDOWN'
Ketika harus mendampingi anggota keluarga yang dirawat atau melakukan kunjungan ke rumah sakit di Cilegon, mencari tempat istirahat yang sesuai bisa mengurangi kerepotan sehari-hari. Terutama bagi keluarga yang datang dari luar kota dan perlu berada di sekitar rumah sakit lebih dari satu hari.

Jika tujuan Anda adalah Rumah Sakit Krakatau Medika (RSKM), salah satu area yang layak dipertimbangkan untuk menginap adalah Kotabumi, Kecamatan Purwakarta. Di area ini, Rachaqa Kost menyediakan pilihan kamar dengan periode sewa harian, mingguan, dan bulanan.

## Di mana lokasi RS Krakatau Medika?

Menurut [website resmi RS Krakatau Medika](https://rskm.ihc.id/tentang-kami.html), rumah sakit berada di Jl. Semang Raya No. 1, Kotabumi, Kecamatan Purwakarta, Kota Cilegon, Banten. Rachaqa Kost berada di area Kotabumi yang sama, sebagaimana dapat diperiksa pada [peta lokasi Rachaqa Kost](https://www.google.com/maps/search/?api=1&query=Rachaqa+Kost+Cilegon).

Sebelum berangkat, lihat rute dan kondisi lalu lintas terkini melalui [Google Maps menuju RSKM](https://www.google.com/maps/search/?api=1&query=RS+Krakatau+Medika+Cilegon). Waktu tempuh dapat berbeda menurut titik keberangkatan, kendaraan, serta kondisi jalan. Untuk jadwal kunjungan atau ketentuan pendamping pasien, hubungi rumah sakit melalui kanal resminya.

## Kapan sebaiknya mencari penginapan di sekitar RSKM?

- **Kunjungan satu atau dua hari.** Sewa harian dapat membantu ketika Anda memerlukan tempat mandi, menyimpan barang, dan beristirahat sebelum kembali ke rumah sakit.
- **Pendampingan beberapa hari.** Pertimbangkan sewa harian atau mingguan sesuai perkiraan kebutuhan dan bandingkan total biayanya.
- **Keperluan yang lebih panjang.** Apabila Anda akan berada di Cilegon dalam waktu lama, tanyakan pilihan bulanan dan ketersediaan kamar kepada pengelola.

Durasi kunjungan rumah sakit tidak selalu bisa dipastikan sebelumnya. Pilih periode sewa berdasarkan kebutuhan Anda, dan tanyakan kemungkinan perpanjangan sebelum melakukan pembayaran.

## Apa yang perlu diperiksa sebelum memilih kost harian?

Tidak semua penginapan memiliki fasilitas atau aturan yang sama. Daripada hanya melihat tarif terendah, perhatikan beberapa hal ini:

- Lokasi: periksa rute ke rumah sakit, akses kendaraan, dan pilihan transportasi.
- Fasilitas kamar: pastikan tipe tempat tidur, kamar mandi, pendingin ruangan, dan fasilitas lain sesuai kebutuhan Anda.
- Biaya: konfirmasi tarif akhir, ketentuan tambahan, serta jam masuk dan keluar kamar.
- Ketersediaan: pastikan tanggal menginap masih tersedia, khususnya apabila Anda perlu datang pada tanggal tertentu.
- Komunikasi: simpan kontak pengelola jika jadwal kunjungan berubah.

Jika Anda datang bersama anak, orang lanjut usia, atau seseorang yang memerlukan akses khusus, sampaikan kebutuhan tersebut kepada admin sebelum memesan. Rachaqa Kost merupakan tempat menginap, bukan fasilitas perawatan medis.

## Mengenal Rachaqa Kost di Kotabumi, Cilegon

Rachaqa Kost dapat menjadi pilihan bagi keluarga pasien, pengunjung rumah sakit, maupun tamu yang memiliki keperluan lain di Cilegon. Tersedia beberapa kategori kamar dengan fasilitas dan tarif berbeda, sehingga pengunjung dapat memilih berdasarkan kebutuhan dan anggaran.

Anda dapat melihat foto asli kamar dan rincian fasilitas pada [katalog kamar Rachaqa Kost](/#pilihan-kamar). Harga harian, mingguan, dan bulanan tercantum pada website dan dapat berubah mengikuti kategori dan kebijakan pengelola. Tidak perlu menebak harga dari artikel lama: cek langsung informasi terkini di katalog.

## Cara reservasi kamar sebelum mengunjungi RSKM

1. Buka [pilihan kamar Rachaqa Kost](/#pilihan-kamar) dan bandingkan kategori serta tarif.
2. Untuk menginap harian, pilih tombol Reservasi Harian dan tentukan tanggal check-in serta check-out pada kalender.
3. Ikuti instruksi pembayaran dan konfirmasi melalui admin. Pemesanan belum dianggap lunas sebelum pembayaran dikonfirmasi.
4. Untuk durasi mingguan, kebutuhan khusus, atau sewa bulanan, hubungi admin untuk konfirmasi tarif, fasilitas, dan ketersediaan.

Jika kamar bulanan sedang penuh, Anda dapat mengisi waiting list melalui website. Ketersediaan kamar harian ditentukan berdasarkan tanggal yang dipilih.

## Pertanyaan yang sering diajukan

**Apakah Rachaqa Kost menyediakan sewa harian?** Ya, pilihan harian ditampilkan berdasarkan kategori dan tanggal yang masih tersedia melalui kalender reservasi.

**Berapa biaya menginap?** Tarif terbaru tersedia pada halaman pilihan kamar. Total menginap harian mengikuti kategori dan jumlah malam yang dipilih; tanyakan kepada admin apabila memerlukan tarif khusus mingguan atau durasi lebih panjang.

**Apakah Rachaqa Kost bagian dari RS Krakatau Medika?** Tidak. Rachaqa Kost adalah penginapan independen. Untuk informasi pelayanan, jadwal, dan ketentuan rumah sakit, gunakan kanal resmi RSKM.

Sedang menyiapkan perjalanan ke Cilegon? [Lihat kamar yang tersedia](/#pilihan-kamar) dan hubungi admin Rachaqa Kost untuk menyesuaikan rencana menginap Anda.
MARKDOWN,
            'is_published'=>true,
            'published_at'=>now(),
            'created_at'=>now(),
            'updated_at'=>now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_posts');
    }
};
