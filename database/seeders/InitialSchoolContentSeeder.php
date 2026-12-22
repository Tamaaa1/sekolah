<?php

namespace Database\Seeders;

use App\Models\AcademicAgenda;
use App\Models\Achievement;
use App\Models\Extracurricular;
use App\Models\Facility;
use App\Models\Gallery;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Post;
use App\Models\Setting;
use App\Models\StaffDirectory;
use App\Models\Taxonomy;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class InitialSchoolContentSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::first() ?? User::firstOrCreate(
            ['email' => 'admin@sekolah.sch.id'],
            [
                'name' => 'Tata Usaha (Super Admin)',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        // 1. Pengaturan Identitas Resmi Sekolah (berdasarkan Dokumen Drive 1, 2, 4, 6, 24)
        Setting::set('school_name', 'SMP Negeri 5 Sambas', 'general');
        Setting::set('npsn', '30100301', 'general');
        Setting::set('nss', '201130101005', 'general');
        Setting::set('accreditation', 'A', 'general');
        Setting::set('school_tagline', 'Berakhlak, Berprestasi, dan Terampil Menghadapi Tantangan Masa Depan', 'general');
        Setting::set('principal_name', 'Dr. Kaspullah, S.Ag., M.S.I', 'general');
        Setting::set(
            'principal_speech',
            "Selamat datang di Sekolah Menengah Pertama (SMP) Negeri 5 Sambas, tempat Anda untuk mengembangkan potensi diri secara menyeluruh. SMP Negeri 5 Sambas berupaya memfasilitasi generasi muda dengan pendidikan yang berkualitas untuk mempersiapkan hari esok lebih baik.\n\nKeunggulan SMP Negeri 5 Sambas memiliki guru yang berkualifikasi sarjana dan bersertifikasi, sarana dan prasarana yang memadai seperti laboratorium IPA, perpustakaan, komputer dan jaringan internet yang tersambungkan ke setiap kelas, serta jaringan kemitraan dengan Politeknik Negeri Sambas, Universitas Islam Sultan Muhammad Syafiuddin Sambas, Pemerintah Daerah, Puskesmas Semberang, dan IKM Sentra Tenun Songket Sambas.\n\nSekolah kami terletak di daerah Wisata Tenun Sambas, Dusun Semberang I, Desa Sumber Harapan, Kecamatan Sambas, Kabupaten Sambas, Provinsi Kalimantan Barat. Kami mengundang Anda untuk belajar di sekolah kami yang inklusif, nyaman, dan aman.",
            'general'
        );

        Setting::set('phone', '0852-5238-7071', 'contact');
        Setting::set('whatsapp', '0852-5238-7071', 'contact');
        Setting::set('email', 'smpn5sambas@gmail.com', 'contact');
        Setting::set('address', 'Jl. Raya Semberang RT 001 / RW 001, Dusun Semberang I, Desa Sumber Harapan, Kec. Sambas, Kab. Sambas, Prov. Kalimantan Barat 79462', 'contact');

        Setting::set('ppdb_is_open', true, 'ppdb');
        Setting::set('ppdb_year', '2026/2027', 'ppdb');
        Setting::set('ppdb_brochure_url', '/docs/informasi-spmb-2026-2027.pdf', 'ppdb');
        Setting::set('ppdb_portal_url', null, 'ppdb');

        // 2. Taksonomi (Kategori)
        $catBerita = Taxonomy::firstOrCreate(['slug' => 'berita-sekolah'], ['name' => 'Berita Sekolah', 'type' => 'category']);
        $catPrestasi = Taxonomy::firstOrCreate(['slug' => 'prestasi-siswa'], ['name' => 'Prestasi Siswa', 'type' => 'category']);
        $catPengumuman = Taxonomy::firstOrCreate(['slug' => 'pengumuman-resmi'], ['name' => 'Pengumuman Resmi', 'type' => 'category']);
        $catAkademik = Taxonomy::firstOrCreate(['slug' => 'kegiatan-akademik'], ['name' => 'Kegiatan Akademik', 'type' => 'category']);

        // Hapus konten dummy lama agar seeder selalu sinkron dengan data asli Drive
        Post::whereIn('slug', [
            'tim-robotik-smp-raih-emas-olimpiade-nasional-2026',
            'surat-edaran-jadwal-asesmen-akhir-semester-genap-2026',
        ])->delete();

        // 3. Konten Statis (Halaman Profil, Visi Misi, Sejarah, Struktur Organisasi)
        $pageProfil = Post::updateOrCreate(
            ['slug' => 'profil-sekolah'],
            [
                'author_id' => $admin->id,
                'title' => 'Profil Singkat & Identitas SMP Negeri 5 Sambas',
                'excerpt' => 'Gambaran umum, identitas resmi (NPSN 30100301 / NSS 201130101005), daya dukung pembelajaran, dan kemitraan SMP Negeri 5 Sambas.',
                'content' => [
                    ['type' => 'heading', 'content' => 'Gambaran Umum Sekolah'],
                    ['type' => 'paragraph', 'content' => 'SMP Negeri 5 Sambas berlokasi di Jalan Raya Semberang, Desa Sumber Harapan (Desa Wisata Tenun Sambas), Kecamatan Sambas, Kabupaten Sambas, Provinsi Kalimantan Barat. Sekolah ini mengusung budaya lokal sebagai distingsi dalam memberikan layanan pendidikan untuk menciptakan lulusan yang berakhlak, berprestasi, dan berdaya saing global tanpa meninggalkan akar budayanya.'],
                    ['type' => 'paragraph', 'content' => 'Dalam pembelajaran, nilai-nilai kearifan lokal diintegrasikan melalui pembiasaan maupun peneladanan di setiap kegiatan kurikuler, intrakurikuler, maupun kokurikuler. Daya dukung utama sekolah meliputi guru berkualifikasi sarjana dan bersertifikasi serta sarana memadai seperti laboratorium IPA, perpustakaan, komputer, dan jaringan internet yang tersambung ke setiap kelas.'],
                    ['type' => 'heading', 'content' => 'Kemitraan & Bidang Unggulan'],
                    ['type' => 'paragraph', 'content' => 'SMP Negeri 5 Sambas menjalin kerja sama dengan Komite Sekolah, Politeknik Negeri Sambas, Universitas Islam Sultan Muhammad Syafiuddin Sambas, Puskesmas Semberang, IKM Sentra Tenun Songket Sambas, serta PT. Sarana Esa Cita. Di bidang prestasi, sekolah mencatat capaian akademik melalui hasil Tes Kemampuan Akademik (TKA) di tingkat Kabupaten Sambas serta prestasi non-akademik di bidang sepak bola, bola voli, karate, dan seni tari.'],
                    ['type' => 'heading', 'content' => 'Identitas Resmi Sekolah'],
                    ['type' => 'paragraph', 'content' => "• Nama Sekolah: SMP Negeri 5 Sambas\n• NSS / NPSN: 201130101005 / 30100301\n• Status / Akreditasi: Negeri / A\n• SK Pendirian: Nomor 100/I.14/Kep/1994\n• Alamat: Jl. Raya Semberang RT 001 / RW 001, Dusun Semberang I, Desa Sumber Harapan, Kec. Sambas, Kab. Sambas, Kalimantan Barat\n• Kode Pos: 79462\n• Pos-el Resmi: smpn5sambas@gmail.com"],
                ],
                'type' => 'page',
                'status' => 'published',
                'published_at' => now(),
            ]
        );

        $pageVisiMisi = Post::updateOrCreate(
            ['slug' => 'visi-misi-sekolah'],
            [
                'author_id' => $admin->id,
                'title' => 'Visi, Misi, dan Tujuan Sekolah',
                'excerpt' => 'Visi, 9 indikator pencapaian, 5 misi, dan 5 tujuan resmi SMP Negeri 5 Sambas.',
                'content' => [
                    ['type' => 'heading', 'content' => 'Visi Sekolah'],
                    ['type' => 'paragraph', 'content' => '“Berakhlak, Berprestasi, dan Terampil menghadapi Tantangan Masa Depan”'],
                    ['type' => 'heading', 'content' => 'Indikator Visi'],
                    ['type' => 'paragraph', 'content' => "1. Murid taat menjalankan ibadah dan dapat menghargai perbedaan.\n2. Memiliki perilaku disiplin, jujur, sopan santun, dan bertanggung jawab.\n3. Saling menghargai antar sesama warga sekolah dan menolak tindakan perundungan (bullying).\n4. Memiliki peningkatan nilai di bidang akademik dan capaian prestasi non-akademik.\n5. Memiliki semangat berkompetisi yang tinggi dan sehat.\n6. Memiliki karya inovatif dengan menghasilkan produk ilmiah atau karya seni kreatif.\n7. Menguasai literasi digital dan komunikasi global.\n8. Memiliki jiwa wirausaha yang mandiri dan kreatif serta menciptakan peluang atau produk bernilai jual.\n9. Memiliki kemampuan adaptasi dan cepat menguasai keahlian baru yang relevan dengan perkembangan zaman dan transformasi digital."],
                    ['type' => 'heading', 'content' => 'Misi Sekolah'],
                    ['type' => 'paragraph', 'content' => "1. Menyelenggarakan pembelajaran yang kreatif, interaktif, inspiratif, inovatif, dan menyenangkan (joyful).\n2. Mengintegrasikan nilai-nilai iman, akhlak mulia, dan budaya lokal di sekolah.\n3. Mengembangkan potensi, bakat, dan minat belajar secara optimal dan terprogram.\n4. Mengembangkan inovasi dan transformasi digital pada tata kelola sekolah.\n5. Memperkuat kerja sama antara sekolah, keluarga, dan masyarakat."],
                    ['type' => 'heading', 'content' => 'Tujuan Sekolah'],
                    ['type' => 'paragraph', 'content' => "1. Menciptakan tenaga pendidik dan tenaga kependidikan yang berkualitas untuk mengoptimalkan potensi murid secara menyeluruh.\n2. Mewujudkan kegiatan sekolah yang terintegrasi dengan nilai-nilai iman, akhlak mulia, dan budaya lokal.\n3. Mengoptimalkan potensi diri dan meningkatkan motivasi belajar murid melalui latihan dan pengalaman belajar secara terprogram.\n4. Mewujudkan tata kelola sekolah berbasis digital untuk menciptakan layanan pendidikan yang efisien, transparan, dan akuntabel.\n5. Membangun dukungan positif dan produktif kerja sama antara sekolah, keluarga, dan masyarakat dalam peningkatan kualitas pembelajaran."],
                ],
                'type' => 'page',
                'status' => 'published',
                'published_at' => now(),
            ]
        );

        $pageSejarah = Post::updateOrCreate(
            ['slug' => 'sejarah-sekolah'],
            [
                'author_id' => $admin->id,
                'title' => 'Sejarah Singkat SMP Negeri 5 Sambas',
                'excerpt' => 'Perjalanan sejarah dari berdirinya SLTP Negeri 6 Sambas pada tahun 1994 hingga menjadi SMP Negeri 5 Sambas.',
                'content' => [
                    ['type' => 'heading', 'content' => 'Tahun 1994: Awal Berdiri sebagai SLTP Negeri 6 Sambas'],
                    ['type' => 'paragraph', 'content' => 'Berdirinya sekolah bermula dari niat baik masyarakat Semberang dan perantau Semberang di Pontianak untuk mendekatkan akses pendidikan tingkat SMP bagi masyarakat Desa Semberang (Desa Sumber Harapan), Desa Jirak, Desa Tengguli, dan Desa Mensemat. Sebelumnya, siswa harus menempuh jarak kurang lebih 10 km menuju Sambas menggunakan transportasi sungai (motor klotok atau dayung sampan).'],
                    ['type' => 'paragraph', 'content' => 'Atas dukungan tokoh masyarakat Semberang seperti Hamidi (Kepala Desa), H. Rofa’i, Rajini, Tarmizi, H. Usman, H. Muchalli Taufik, H. Samsudin Jahmat, dan Hendri Usman, sekolah berdiri pada tahun 1994 dengan nama SLTP Negeri 6 Sambas. Pada 14 Juli 1994 melalui SK Nomor 100/I.14/Kep/1994, SLTP Negeri 6 Sambas mulai menerima murid baru angkatan pertama, lalu diresmikan pada 15 Januari 1995 oleh Menteri Pendidikan dan Kebudayaan RI Prof. Dr. Ing. Wardiman Djojonegoro di Singkawang. Wahidin dipercaya sebagai ketua tim pengelola (kepala sekolah pertama) dibantu Amrin Ja’far, Darmadi AM, Farida, dan Shafinnur.'],
                    ['type' => 'heading', 'content' => 'Tahun 2005: Perubahan Nama Menjadi SMP Negeri 5 Sambas'],
                    ['type' => 'paragraph', 'content' => 'Seiring pemekaran Kabupaten Sambas, pada tanggal 8 Februari 2005 melalui SK Bupati Sambas (masa kepemimpinan Ir. Burhanuddin A. Rasyid) Nomor 17 Tahun 2005, nomenklatur SLTP Negeri 6 Sambas diubah menjadi SMP Negeri 5 Sambas. Sejak 2005 hingga 2009 sekolah berkembang pesat dengan penambahan ruang kelas, laboratorium IPA, ruang perpustakaan, serta capaian prestasi tingkat Kabupaten Sambas hingga Provinsi Kalimantan Barat.'],
                    ['type' => 'heading', 'content' => 'Daftar Kepala Sekolah'],
                    ['type' => 'paragraph', 'content' => "• Wahidin (1994 – 1997)\n• Nawawi, MA (1998 – 2005)\n• Djudju Sardjo (2005 – 2009)\n• Fitriana, S.Pd (2009 – 2013)\n• Karlan, S.Pd (2013 – 2016)\n• Tasrif, S.Sos (2016 – 2019)\n• Edi Erwan, S.Pd., M.Pd (2019 – 2022)\n• Mihraj, S.Pd (2022 – 2024)\n• Ermansyah, S.Pd.Ind (2024 – 2026)\n• Dr. Kaspullah, S.Ag., M.S.I (2026 – sekarang)"],
                ],
                'type' => 'page',
                'status' => 'published',
                'published_at' => now(),
            ]
        );

        $pageStruktur = Post::updateOrCreate(
            ['slug' => 'struktur-organisasi'],
            [
                'author_id' => $admin->id,
                'title' => 'Struktur Organisasi SMP Negeri 5 Sambas Tahun Ajaran 2026/2027',
                'excerpt' => 'Susunan pimpinan, wakil kepala sekolah, tata usaha, wali kelas, dan komite sekolah SMP Negeri 5 Sambas TA 2026/2027.',
                'content' => [
                    ['type' => 'heading', 'content' => 'Pimpinan & Komite Sekolah'],
                    ['type' => 'paragraph', 'content' => "• Kepala Sekolah: Dr. Kaspullah, S.Ag., M.S.I (NIP 197112091997021002)\n• Ketua Komite Sekolah: Andri Hidayat, S.T., M.Kom\n• Bendahara Sekolah: Munziah, A.Ma"],
                    ['type' => 'heading', 'content' => 'Wakil Kepala Sekolah'],
                    ['type' => 'paragraph', 'content' => "• Waka Kurikulum: Nur Aini, S.Pd\n• Waka Kesiswaan: Antomi Wisnuwardi, S.Pd\n• Waka Sarana & Prasarana: Riki Rikardo, A.Md.Kom\n• Waka Humas: Rita Heryanti, S.Pd"],
                    ['type' => 'heading', 'content' => 'Staf Administrasi & Layanan Sekolah'],
                    ['type' => 'paragraph', 'content' => "• Staf Kesiswaan: Munziah, A.Ma\n• Staf Kepegawaian: Adriani\n• Staf Pengarsipan: Candra Kirana, S.Tr.Ak\n• Staf Inventaris: Riki Rikardo, A.Md.Kom\n• Tenaga Kebersihan: Efendi"],
                    ['type' => 'heading', 'content' => 'Wali Kelas TA 2026/2027'],
                    ['type' => 'paragraph', 'content' => "• Kelas VII A–D: Hera Witriana, S.Pd\n• Kelas VII B–C: Nur Aini, S.Pd\n• Kelas VIII A–D: Antomi Wisnuwardi, S.Pd\n• Kelas VIII B: Ida Martini, S.Pd.Ina\n• Kelas VIII C: Rita Heryanti, S.Pd\n• Kelas IX A: Maria, S.Pd\n• Kelas IX B: Utar Hidayat, S.Pd\n• Kelas IX C: Sapuri, S.Pd.Ing"],
                ],
                'file_attachment' => '/docs/struktur-organisasi-2026-2027.pdf',
                'type' => 'page',
                'status' => 'published',
                'published_at' => now(),
            ]
        );

        // 4. Berita & Pengumuman Resmi (dari data Google Drive)
        $beritaSpmb = Post::updateOrCreate(
            ['slug' => 'spmb-smpn-5-sambas-tahun-ajaran-2026-2027-resmi-dibuka-gratis'],
            [
                'author_id' => $admin->id,
                'title' => 'Penerimaan Murid Baru (SPMB) SMP Negeri 5 Sambas Tahun Ajaran 2026/2027 Gratis',
                'excerpt' => 'Informasi resmi jadwal Gelombang 1 dan 2, persyaratan berkas, serta kontak panitia Sistem Penerimaan Murid Baru (SPMB) 2026/2027.',
                'content' => [
                    ['type' => 'paragraph', 'content' => 'SMP Negeri 5 Sambas membuka Sistem Penerimaan Murid Baru (SPMB) Tahun Ajaran 2026/2027 secara gratis bagi lulusan SD/MI sederajat di wilayah Sambas dan sekitarnya.'],
                    ['type' => 'heading', 'content' => 'Jadwal & Alur Pendaftaran'],
                    ['type' => 'paragraph', 'content' => "• Gelombang 1: 22 – 25 Juni 2026\n• Gelombang 2: 30 Juni – 2 Juli 2026\n• Waktu Layanan: 08.00 – 12.00 WIB (Pendaftaran ditutup lebih cepat jika kuota terpenuhi)"],
                    ['type' => 'heading', 'content' => 'Persyaratan Pendaftaran'],
                    ['type' => 'paragraph', 'content' => "1. Mengisi formulir pendaftaran\n2. Fotokopi Kartu Keluarga (KK) 1 lembar\n3. Fotokopi Akta Kelahiran 1 lembar\n4. Pas foto terbaru 3x4 (3 lembar) dan 2x3 (2 lembar)\n5. Fotokopi Ijazah (2 lembar)\n6. Fotokopi dan Asli Surat Keterangan Lulus (1 lembar)\n7. Fotokopi SKHPASP (1 lembar)\n8. Fotokopi Kartu Identitas Anak (KIA) 1 lembar\n9. Fotokopi Kartu PKH (bagi yang memiliki) 1 lembar\n10. Fotokopi KIP (bagi yang memiliki) 1 lembar\n11. Fotokopi Kartu NISN 1 lembar"],
                    ['type' => 'heading', 'content' => 'Kontak Panitia SPMB'],
                    ['type' => 'paragraph', 'content' => 'Informasi lebih lanjut dapat menghubungi panitia melalui WhatsApp: +62-852-5238-7071, +62-858-2266-4897, atau +62-858-2247-5778.'],
                ],
                'file_attachment' => '/docs/informasi-spmb-2026-2027.pdf',
                'type' => 'post',
                'status' => 'published',
                'is_pinned' => true,
                'published_at' => now(),
            ]
        );
        $beritaSpmb->taxonomies()->sync([$catBerita->id, $catPengumuman->id]);

        $beritaKemitraan = Post::updateOrCreate(
            ['slug' => 'sinergi-kemitraan-dan-kearifan-lokal-tenun-sambas'],
            [
                'author_id' => $admin->id,
                'title' => 'Penguatan Pembelajaran Berbasis Kearifan Lokal Tenun Sambas & Kemitraan Daerah',
                'excerpt' => 'SMP Negeri 5 Sambas mengintegrasikan budaya Wisata Tenun Sambas dan kolaborasi perguruan tinggi serta dunia usaha dalam pembelajaran.',
                'content' => [
                    ['type' => 'paragraph', 'content' => 'Berada di kawasan Desa Wisata Tenun Sambas, Desa Sumber Harapan, SMP Negeri 5 Sambas berkomitmen menghadirkan pendidikan yang tidak terpisah dari akar budaya masyarakat sekitar. Nilai kearifan lokal diinternalisasikan melalui pembiasaan di kegiatan intrakurikuler maupun kokurikuler.'],
                    ['type' => 'paragraph', 'content' => 'Untuk memperkaya pengalaman belajar peserta didik, sekolah menjalin kemitraan aktif bersama Politeknik Negeri Sambas, Universitas Islam Sultan Muhammad Syafiuddin Sambas, Puskesmas Semberang, IKM Sentra Tenun Songket Sambas, serta PT. Sarana Esa Cita.'],
                ],
                'type' => 'post',
                'status' => 'published',
                'is_pinned' => false,
                'published_at' => now()->subDay(),
            ]
        );
        $beritaKemitraan->taxonomies()->sync([$catBerita->id, $catAkademik->id]);

        $pengumumanKalender = Post::updateOrCreate(
            ['slug' => 'kalender-akademik-smpn-5-sambas-tahun-pelajaran-2026-2027'],
            [
                'author_id' => $admin->id,
                'title' => 'Pengumuman Resmi: Kalender Akademik Tahun Pelajaran 2026/2027',
                'excerpt' => 'Ringkasan jadwal awal masuk, MPLS, Sumatif Akhir Semester Ganjil & Genap, TKA, hingga pembagian rapor TA 2026/2027.',
                'content' => [
                    ['type' => 'paragraph', 'content' => 'Berikut jadwal utama kegiatan akademik SMP Negeri 5 Sambas Tahun Pelajaran 2026/2027 sesuai kalender pendidikan resmi sekolah:'],
                    ['type' => 'paragraph', 'content' => "• Awal Masuk & MPLS TA 2026/2027: 13 – 17 Juli 2026\n• Sumatif Akhir Semester Ganjil: 30 November – 9 Desember 2026\n• Pembagian Rapor Semester Ganjil: 18 Desember 2026\n• Awal Masuk Semester Genap: 4 Januari 2027\n• Simulasi & Gladi Bersih TKA: 23 Februari – 1 Maret & 9 – 17 Maret 2027\n• Pelaksanaan TKA: 6 – 16 April 2027\n• Sumatif Akhir Semester / PASP Kelas IX: 3 – 10 Mei 2027\n• Sumatif Akhir Semester Kelas VII–VIII: 31 Mei 2027\n• Pembagian Rapor Semester Genap: 18 – 19 Juni 2027"],
                ],
                'file_attachment' => '/docs/kalender-akademik-2026-2027.pdf',
                'type' => 'announcement',
                'status' => 'published',
                'is_pinned' => false,
                'published_at' => now(),
            ]
        );
        $pengumumanKalender->taxonomies()->sync([$catPengumuman->id, $catAkademik->id]);

        // 5. Menu Builder Dinamis
        $headerPrimary = Menu::firstOrCreate(['location' => 'header_primary'], ['name' => 'Menu Utama Header']);
        MenuItem::where('menu_id', $headerPrimary->id)->delete();

        MenuItem::create(['menu_id' => $headerPrimary->id, 'label' => 'Beranda', 'link_type' => 'custom_url', 'custom_url' => '/', 'sort_order' => 1]);
        $mProfil = MenuItem::create(['menu_id' => $headerPrimary->id, 'label' => 'Profil Sekolah', 'link_type' => 'custom_url', 'custom_url' => '#', 'sort_order' => 2]);
        MenuItem::create(['menu_id' => $headerPrimary->id, 'parent_id' => $mProfil->id, 'label' => 'Profil & Identitas', 'link_type' => 'internal_post', 'target_id' => $pageProfil->id, 'sort_order' => 1]);
        MenuItem::create(['menu_id' => $headerPrimary->id, 'parent_id' => $mProfil->id, 'label' => 'Visi, Misi & Tujuan', 'link_type' => 'internal_post', 'target_id' => $pageVisiMisi->id, 'sort_order' => 2]);
        MenuItem::create(['menu_id' => $headerPrimary->id, 'parent_id' => $mProfil->id, 'label' => 'Sejarah Sekolah', 'link_type' => 'internal_post', 'target_id' => $pageSejarah->id, 'sort_order' => 3]);
        MenuItem::create(['menu_id' => $headerPrimary->id, 'parent_id' => $mProfil->id, 'label' => 'Struktur Organisasi', 'link_type' => 'internal_post', 'target_id' => $pageStruktur->id, 'sort_order' => 4]);
        MenuItem::create(['menu_id' => $headerPrimary->id, 'parent_id' => $mProfil->id, 'label' => 'Direktori Guru & Staf', 'link_type' => 'custom_url', 'custom_url' => '/guru-dan-staf', 'sort_order' => 5]);
        MenuItem::create(['menu_id' => $headerPrimary->id, 'parent_id' => $mProfil->id, 'label' => 'Sarana & Fasilitas', 'link_type' => 'custom_url', 'custom_url' => '/fasilitas', 'sort_order' => 6]);

        MenuItem::create(['menu_id' => $headerPrimary->id, 'label' => 'Berita', 'link_type' => 'custom_url', 'custom_url' => '/berita', 'sort_order' => 3]);
        MenuItem::create(['menu_id' => $headerPrimary->id, 'label' => 'Ekstrakurikuler', 'link_type' => 'custom_url', 'custom_url' => '/ekstrakurikuler', 'sort_order' => 4]);
        MenuItem::create(['menu_id' => $headerPrimary->id, 'label' => 'Prestasi', 'link_type' => 'custom_url', 'custom_url' => '/prestasi', 'sort_order' => 5]);
        MenuItem::create(['menu_id' => $headerPrimary->id, 'label' => 'Agenda', 'link_type' => 'custom_url', 'custom_url' => '/agenda', 'sort_order' => 6]);
        MenuItem::create(['menu_id' => $headerPrimary->id, 'label' => 'Galeri', 'link_type' => 'custom_url', 'custom_url' => '/galeri', 'sort_order' => 7]);

        Cache::forget('school_menu_header_primary');

        // 6. Direktori Guru & Staf (18 personel asli dari PDF 8 & 9)
        StaffDirectory::whereIn('name', [
            'Drs. H. Mulyadi, M.Pd.',
            'Siti Rahmawati, S.Pd., M.Si.',
            'Ahmad Fauzi, S.Pd.',
            'Budi Santoso, S.Kom.',
        ])->delete();

        $staffList = [
            ['name' => 'Dr. Kaspullah, S.Ag., M.S.I', 'nip' => '197112091997021002', 'position' => 'Kepala Sekolah', 'subject' => 'PADBP', 'category' => 'kepsek', 'photo' => '/images/seed/kepala-sekolah-kaspullah.jpg', 'sort_order' => 1],
            ['name' => 'Nur Aini, S.Pd', 'nip' => null, 'position' => 'Wakil Kepala Sekolah Bidang Kurikulum / Wali Kelas VII B-C', 'subject' => 'IPA & Prakarya', 'category' => 'guru', 'photo' => null, 'sort_order' => 2],
            ['name' => 'Antomi Wisnuwardi, S.Pd', 'nip' => null, 'position' => 'Wakil Kepala Sekolah Bidang Kesiswaan / Wali Kelas VIII A-D', 'subject' => 'Penjas & Pendidikan', 'category' => 'guru', 'photo' => null, 'sort_order' => 3],
            ['name' => 'Rita Heryanti, S.Pd', 'nip' => null, 'position' => 'Wakil Kepala Sekolah Bidang Humas / Wali Kelas VIII C', 'subject' => 'IPS', 'category' => 'guru', 'photo' => null, 'sort_order' => 4],
            ['name' => 'Utar Hidayat, S.Pd', 'nip' => null, 'position' => 'Guru / Wali Kelas IX B', 'subject' => 'IPA', 'category' => 'guru', 'photo' => null, 'sort_order' => 5],
            ['name' => 'Nurul Aini Umi, S.Pd', 'nip' => null, 'position' => 'Guru', 'subject' => 'Bahasa Inggris', 'category' => 'guru', 'photo' => null, 'sort_order' => 6],
            ['name' => 'Ida Martini, S.Pd.Ina', 'nip' => null, 'position' => 'Guru / Wali Kelas VIII B', 'subject' => 'Bahasa Indonesia', 'category' => 'guru', 'photo' => null, 'sort_order' => 7],
            ['name' => 'Sapuri, S.Pd.Ing', 'nip' => null, 'position' => 'Guru / Wali Kelas IX C', 'subject' => 'Bahasa Inggris', 'category' => 'guru', 'photo' => null, 'sort_order' => 8],
            ['name' => 'Maria, S.Pd', 'nip' => null, 'position' => 'Guru / Wali Kelas IX A', 'subject' => 'Matematika', 'category' => 'guru', 'photo' => null, 'sort_order' => 9],
            ['name' => 'Hera Witriana, S.Pd', 'nip' => null, 'position' => 'Guru / Wali Kelas VII A-D', 'subject' => 'PADBP', 'category' => 'guru', 'photo' => null, 'sort_order' => 10],
            ['name' => 'Riza Sahputra, S.Pd', 'nip' => null, 'position' => 'Guru', 'subject' => 'Matematika', 'category' => 'guru', 'photo' => null, 'sort_order' => 11],
            ['name' => 'Feni Ansari, S.Pd', 'nip' => null, 'position' => 'Guru', 'subject' => 'Bahasa Indonesia', 'category' => 'guru', 'photo' => null, 'sort_order' => 12],
            ['name' => 'Amalia Khairunisa, S.Pd', 'nip' => null, 'position' => 'Guru', 'subject' => 'Bahasa Inggris & Informatika', 'category' => 'guru', 'photo' => null, 'sort_order' => 13],
            ['name' => 'Riki Rikardo, A.Md.Kom', 'nip' => null, 'position' => 'Waka Sarana / Staf Inventaris (TAS)', 'subject' => 'Sarana & Inventaris', 'category' => 'tendik', 'photo' => null, 'sort_order' => 14],
            ['name' => 'Munziah, A.Ma', 'nip' => null, 'position' => 'Bendahara & Staf Kesiswaan (TAS)', 'subject' => 'Keuangan & Kesiswaan', 'category' => 'tendik', 'photo' => null, 'sort_order' => 15],
            ['name' => 'Adriani', 'nip' => null, 'position' => 'Staf Kepegawaian (TAS)', 'subject' => 'Kepegawaian', 'category' => 'tendik', 'photo' => null, 'sort_order' => 16],
            ['name' => 'Candra Kirana, S.Tr.Ak', 'nip' => null, 'position' => 'Staf Pengarsipan (TAS)', 'subject' => 'Kearsipan', 'category' => 'tendik', 'photo' => null, 'sort_order' => 17],
            ['name' => 'Efendi', 'nip' => null, 'position' => 'Tenaga Kebersihan', 'subject' => 'Kebersihan Sekolah', 'category' => 'tendik', 'photo' => null, 'sort_order' => 18],
        ];

        foreach ($staffList as $staff) {
            StaffDirectory::updateOrCreate(
                ['name' => $staff['name']],
                array_merge($staff, ['is_active' => true])
            );
        }

        // 7. Ekstrakurikuler (7 cabang resmi dari poster SPMB 2026/2027 & Profil Sekolah)
        Extracurricular::whereIn('slug', [
            'pramuka-gudep-sambas',
            'palang-merah-remaja-pmr',
            'klub-robotik-dan-koding',
        ])->delete();

        $extracurriculars = [
            [
                'slug' => 'paskibra',
                'name' => 'Paskibra',
                'description' => 'Latihan baris-berbaris, kedisiplinan, kepemimpinan, serta penyiapan pasukan pengibar bendera pada upacara sekolah dan peringatan hari besar nasional.',
            ],
            [
                'slug' => 'karate',
                'name' => 'Karate',
                'description' => 'Pembinaan seni bela diri karate yang menanamkan sportivitas, ketangkasan fisik, serta kesiapan mengikuti kejuaraan pelajar.',
            ],
            [
                'slug' => 'volly-ball',
                'name' => 'Volly Ball (Bola Voli)',
                'description' => 'Pengembangan teknik dasar, kerja sama tim, dan pembinaan prestasi cabang olahraga bola voli putra dan putri.',
            ],
            [
                'slug' => 'sepakbola',
                'name' => 'Sepakbola',
                'description' => 'Latihan teknik permainan, kebugaran, serta kekompakan tim sepak bola pelajar SMP Negeri 5 Sambas.',
            ],
            [
                'slug' => 'tari',
                'name' => 'Seni Tari',
                'description' => 'Bidang unggulan seni budaya dalam melestarikan tari tradisional Melayu Sambas serta kreasi tari daerah.',
            ],
            [
                'slug' => 'badminton',
                'name' => 'Badminton (Bulu Tangkis)',
                'description' => 'Pembinaan minat dan bakat olahraga bulu tangkis melalui latihan teknik pukulan, kelincahan, dan pertandingan persahabatan.',
            ],
            [
                'slug' => 'pramuka',
                'name' => 'Pramuka',
                'description' => 'Pembentukan karakter kemandirian, gotong royong, kepemimpinan, kepedulian lingkungan, dan keterampilan kepramukaan penggalang.',
            ],
        ];

        foreach ($extracurriculars as $ekskul) {
            Extracurricular::updateOrCreate(
                ['slug' => $ekskul['slug']],
                [
                    'name' => $ekskul['name'],
                    'leader_name' => null,
                    'schedule_day' => null,
                    'schedule_time' => null,
                    'description' => $ekskul['description'],
                    'is_active' => true,
                ]
            );
        }

        // 8. Hapus data prestasi dummy lama (daftar prestasi asli siswa dari sekolah belum diunggah di Drive)
        Achievement::whereIn('title', [
            'Medali Emas Bidang Robotik Terapan',
            'Juara 1 Lomba Cipta & Baca Puisi',
        ])->delete();

        // 9. Agenda Akademik dari Kalender Akademik TA 2026/2027 (PDF 12)
        AcademicAgenda::whereIn('title', [
            'Asesmen Sumatif Akhir Semester Genap',
            'Pekan Class Meeting & Lomba Antar-Kelas',
            'Pembagian Rapor Semester Genap & Wisuda Kelas IX',
        ])->delete();

        $agendas = [
            [
                'title' => 'Awal Masuk & MPLS Tahun Pelajaran 2026/2027',
                'description' => 'Hari pertama masuk sekolah Tahun Pelajaran 2026/2027 dilanjutkan Masa Pengenalan Lingkungan Sekolah (MPLS) bagi murid baru.',
                'start_date' => '2026-07-13',
                'end_date' => '2026-07-17',
                'location' => 'SMP Negeri 5 Sambas',
            ],
            [
                'title' => 'Peringatan HUT Kemerdekaan RI ke-81',
                'description' => 'Upacara bendera dan rangkaian kegiatan peringatan Hari Ulang Tahun Republik Indonesia ke-81.',
                'start_date' => '2026-08-17',
                'end_date' => '2026-08-17',
                'location' => 'Lapangan Upacara SMP Negeri 5 Sambas',
            ],
            [
                'title' => 'Sumatif Akhir Semester Ganjil TA 2026/2027',
                'description' => 'Pelaksanaan evaluasi sumatif akhir semester ganjil Tahun Pelajaran 2026/2027.',
                'start_date' => '2026-11-30',
                'end_date' => '2026-12-09',
                'location' => 'Ruang Kelas SMP Negeri 5 Sambas',
            ],
            [
                'title' => 'Kegiatan Jeda Semester Ganjil TA 2026/2027',
                'description' => 'Kegiatan pengisian waktu jeda semester setelah ujian sebelum penerimaan rapor.',
                'start_date' => '2026-12-10',
                'end_date' => '2026-12-17',
                'location' => 'SMP Negeri 5 Sambas',
            ],
            [
                'title' => 'Pembagian Rapor Semester Ganjil TA 2026/2027',
                'description' => 'Penyerahan hasil belajar murid semester ganjil Tahun Pelajaran 2026/2027.',
                'start_date' => '2026-12-18',
                'end_date' => '2026-12-18',
                'location' => 'SMP Negeri 5 Sambas',
            ],
            [
                'title' => 'Awal Masuk Sekolah Semester Genap TA 2026/2027',
                'description' => 'Dimulainya kegiatan belajar mengajar semester genap Tahun Pelajaran 2026/2027.',
                'start_date' => '2027-01-04',
                'end_date' => '2027-01-04',
                'location' => 'SMP Negeri 5 Sambas',
            ],
            [
                'title' => 'Simulasi & Gladi Bersih TKA',
                'description' => 'Persiapan teknis dan uji coba pelaksanaan Tes Kemampuan Akademik (TKA): simulasi 23 Feb–1 Mar 2027 dan gladi bersih 9–17 Mar 2027.',
                'start_date' => '2027-02-23',
                'end_date' => '2027-03-17',
                'location' => 'SMP Negeri 5 Sambas',
            ],
            [
                'title' => 'Pelaksanaan Tes Kemampuan Akademik (TKA)',
                'description' => 'Pelaksanaan Tes Kemampuan Akademik Tahun Pelajaran 2026/2027.',
                'start_date' => '2027-04-06',
                'end_date' => '2027-04-16',
                'location' => 'SMP Negeri 5 Sambas',
            ],
            [
                'title' => 'Sumatif Akhir Semester / PASP Kelas IX',
                'description' => 'Penilaian Sumatif Akhir Semester / PASP bagi peserta didik kelas IX.',
                'start_date' => '2027-05-03',
                'end_date' => '2027-05-10',
                'location' => 'Ruang Ujian SMP Negeri 5 Sambas',
            ],
            [
                'title' => 'Sumatif Akhir Semester Kelas VII dan VIII',
                'description' => 'Pelaksanaan Sumatif Akhir Semester Genap bagi peserta didik kelas VII dan VIII.',
                'start_date' => '2027-05-31',
                'end_date' => '2027-05-31',
                'location' => 'Ruang Kelas SMP Negeri 5 Sambas',
            ],
            [
                'title' => 'Kegiatan Jeda Semester Genap TA 2026/2027',
                'description' => 'Rangkaian kegiatan siswa pada masa jeda semester genap.',
                'start_date' => '2027-06-09',
                'end_date' => '2027-06-17',
                'location' => 'SMP Negeri 5 Sambas',
            ],
            [
                'title' => 'Pembagian Rapor Semester Genap TA 2026/2027',
                'description' => 'Penyerahan laporan hasil belajar semester genap Tahun Pelajaran 2026/2027.',
                'start_date' => '2027-06-18',
                'end_date' => '2027-06-19',
                'location' => 'SMP Negeri 5 Sambas',
            ],
        ];

        foreach ($agendas as $agenda) {
            AcademicAgenda::updateOrCreate(
                ['title' => $agenda['title']],
                array_merge($agenda, ['is_active' => true])
            );
        }

        // 10. Fasilitas & Sarana Prasarana (placeholder visual lokal sampai foto fasilitas asli diunggah)
        $facilities = [
            [
                'name' => 'Laboratorium Komputer Modern',
                'slug' => 'laboratorium-komputer-modern',
                'category' => 'Ruang Pembelajaran',
                'description' => 'Fasilitas penunjang pembelajaran TIK, literasi digital, asesmen berbasis komputer, dan akses internet yang terhubung di lingkungan SMP Negeri 5 Sambas.',
                'image' => '/images/seed/fasilitas-lab-komputer.webp',
                'capacity' => null,
                'location' => 'Lingkungan SMP Negeri 5 Sambas',
                'features' => ['Perangkat Komputer Pembelajaran', 'Jaringan Internet Terhubung ke Kelas', 'Proyektor Pembelajaran'],
                'sort_order' => 1,
            ],
            [
                'name' => 'Perpustakaan Sekolah',
                'slug' => 'perpustakaan-digital-graha-pustaka',
                'category' => 'Fasilitas Penunjang',
                'description' => 'Pusat literasi penyedia buku pelajaran, bahan bacaan pengayaan, dan ruang membaca nyaman bagi warga sekolah.',
                'image' => '/images/seed/fasilitas-perpustakaan.webp',
                'capacity' => null,
                'location' => 'Lingkungan SMP Negeri 5 Sambas',
                'features' => ['Koleksi Buku Pelajaran & Bacaan', 'Ruang Baca Siswa', 'Layanan Peminjaman Buku'],
                'sort_order' => 2,
            ],
            [
                'name' => 'Laboratorium IPA',
                'slug' => 'laboratorium-ipa-dan-riset-sains',
                'category' => 'Ruang Pembelajaran',
                'description' => 'Ruang praktikum sains untuk mendukung kegiatan eksperimen mata pelajaran Ilmu Pengetahuan Alam.',
                'image' => '/images/seed/fasilitas-lab-ipa.webp',
                'capacity' => null,
                'location' => 'Lingkungan SMP Negeri 5 Sambas',
                'features' => ['Meja Praktikum Sains', 'Alat Peraga IPA', 'Perlengkapan Keselamatan Praktikum'],
                'sort_order' => 3,
            ],
            [
                'name' => 'Lapangan Olahraga Sekolah',
                'slug' => 'lapangan-olahraga-serbaguna',
                'category' => 'Sarana Olahraga',
                'description' => 'Sarana kegiatan olahraga luar ruang untuk pembelajaran Penjas serta pembinaan ekstrakurikuler sepak bola, bola voli, dan upacara sekolah.',
                'image' => '/images/seed/fasilitas-lapangan.webp',
                'capacity' => null,
                'location' => 'Halaman Utama SMP Negeri 5 Sambas',
                'features' => ['Area Upacara Bendera', 'Lapangan Bola Voli & Sepak Bola', 'Arena Aktivitas Ekstrakurikuler'],
                'sort_order' => 4,
            ],
            [
                'name' => 'Musholla Sekolah',
                'slug' => 'musholla-sekolah-nurul-ilmi',
                'category' => 'Tempat Ibadah',
                'description' => 'Sarana pembinaan keagamaan, ibadah berjamaah, dan penanaman nilai-nilai akhlak mulia bagi warga sekolah.',
                'image' => '/images/seed/fasilitas-musholla.webp',
                'capacity' => null,
                'location' => 'Lingkungan SMP Negeri 5 Sambas',
                'features' => ['Tempat Wudhu', 'Ruang Ibadah Berjamaah', 'Pembinaan Keagamaan Siswa'],
                'sort_order' => 5,
            ],
            [
                'name' => 'Ruang UKS',
                'slug' => 'ruang-uks-dan-konseling-kesehatan',
                'category' => 'Fasilitas Penunjang',
                'description' => 'Unit kesehatan sekolah untuk layanan pertolongan pertama dan bekerja sama dengan Puskesmas Semberang.',
                'image' => '/images/seed/fasilitas-uks.webp',
                'capacity' => null,
                'location' => 'Lingkungan SMP Negeri 5 Sambas',
                'features' => ['Tempat Istirahat Siswa', 'Perlengkapan P3K', 'Mitra Layanan Puskesmas Semberang'],
                'sort_order' => 6,
            ],
        ];

        foreach ($facilities as $fac) {
            Facility::updateOrCreate(['slug' => $fac['slug']], $fac);
        }

        // 11. Dokumentasi Galeri Kegiatan (menggunakan aset lokal aman; siap diperbarui saat foto kegiatan asli #22 diunggah)
        $galleries = [
            [
                'title' => 'Upacara Peringatan Hari Kemerdekaan RI ke-81',
                'slug' => 'upacara-peringatan-hari-kemerdekaan-ri-ke-81',
                'category' => 'Upacara & Peringatan',
                'description' => 'Dokumentasi upacara peringatan HUT Kemerdekaan RI ke-81 di SMP Negeri 5 Sambas.',
                'cover_image' => '/images/seed/galeri-upacara.webp',
                'event_date' => '2026-08-17',
                'images' => [
                    ['url' => '/images/seed/galeri-upacara.webp', 'caption' => 'Pelaksanaan upacara bendera di halaman sekolah'],
                ],
                'sort_order' => 1,
            ],
            [
                'title' => 'Pembelajaran Budaya Lokal & Tenun Sambas',
                'slug' => 'gelar-karya-p5-inovasi-kuliner-khas-sambas',
                'category' => 'Kegiatan Akademik',
                'description' => 'Integrasi kearifan lokal Desa Wisata Tenun Sambas dalam pembelajaran siswa.',
                'cover_image' => '/images/seed/galeri-p5-sambas.webp',
                'event_date' => '2026-10-24',
                'images' => [
                    ['url' => '/images/seed/galeri-p5-sambas.webp', 'caption' => 'Kegiatan pengenalan budaya lokal Sambas'],
                ],
                'sort_order' => 2,
            ],
            [
                'title' => 'Kegiatan Kepramukaan Penggalang',
                'slug' => 'kemah-bhakti-gugus-depan-pramuka-penggalang',
                'category' => 'Ekstrakurikuler',
                'description' => 'Pembinaan kemandirian, disiplin, dan kerja sama tim melalui ekstrakurikuler Pramuka.',
                'cover_image' => '/images/seed/galeri-pramuka.webp',
                'event_date' => '2026-09-12',
                'images' => [
                    ['url' => '/images/seed/galeri-pramuka.webp', 'caption' => 'Latihan rutin dan kegiatan kepramukaan'],
                ],
                'sort_order' => 3,
            ],
        ];

        Gallery::where('slug', 'pelepasan-dan-wisuda-siswa-angkatan-2026')->delete();

        foreach ($galleries as $gal) {
            Gallery::updateOrCreate(['slug' => $gal['slug']], $gal);
        }
    }
}
