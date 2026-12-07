<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';

type GuideId = 'dahua' | 'hikvision' | 'onvif' | 'rtsp';

interface DeviceGuide {
    title: string;
    brands: string;
    adapter: string;
    overview: string;
    managementPort: string;
    streamPort: string;
    requirements: string[];
    steps: string[];
    troubleshooting: string[];
    limitations: string[];
}

const route = useRoute();
const router = useRouter();

const guides: Record<GuideId, DeviceGuide> = {
    dahua: {
        title: 'Dahua',
        brands: 'Dahua DVR, XVR, NVR, dan IP camera',
        adapter: 'Dahua CGI',
        overview:
            'Aplikasi memilih adapter Dahua berdasarkan nama manufacturer. Adapter memakai HTTP CGI untuk memeriksa perangkat dan membaca channel; RTSP dipakai terpisah untuk video.',
        managementPort: 'HTTP API: 80 (atau port HTTP yang dikonfigurasi, mis. 8080)',
        streamPort: 'RTSP: biasanya 554',
        requirements: [
            'Pastikan alamat IP recorder stabil dan bisa dijangkau dari server aplikasi.',
            'Aktifkan layanan HTTP/CGI dan RTSP pada recorder jika firmware menyediakan pengaturannya.',
            'Buat akun perangkat khusus untuk aplikasi dengan izin melihat live view dan membaca konfigurasi/channel. Jangan gunakan akun installer bersama.',
        ],
        steps: [
            'Di form, isi Manufacturer dengan “Dahua”, pilih tipe DVR/NVR, lalu masukkan IP dan port HTTP/API perangkat.',
            'Pilih protokol Vendor. Port di data perangkat adalah port manajemen HTTP/API; port RTSP tetap perlu dapat dijangkau server.',
            'Masukkan akun perangkat yang sudah dibuat, simpan, lalu tekan Test. Setelah sukses, pilih Find cameras.',
            'Pastikan queue worker Laravel aktif. Channel yang ditemukan akan muncul di menu Cameras setelah job selesai.',
        ],
        troubleshooting: [
            'Connection refused atau timeout: cek IP, port HTTP/API, VLAN, firewall, dan jalur jaringan dari server aplikasi—not hanya dari laptop.',
            '401/403 atau tes gagal dengan password yang benar: cek izin akun, CGI/HTTP API, dan metode autentikasi firmware. Adapter saat ini menggunakan HTTP Basic; beberapa firmware memerlukan konfigurasi autentikasi berbeda.',
            'Tes berhasil tetapi channel tidak muncul: cek queue worker dan izin baca konfigurasi video pada akun.',
        ],
        limitations: [
            'Nama menu dan dukungan CGI berbeda menurut seri dan firmware; panduan web resmi untuk model adalah sumber konfigurasi final.',
            'Jika port API diubah, masukkan port HTTP itu pada form. Jangan memasukkan kredensial ke dalam RTSP URL.',
        ],
    },
    hikvision: {
        title: 'Hikvision',
        brands: 'Hikvision DVR, Turbo HD/XVR, NVR, dan IP camera',
        adapter: 'Hikvision ISAPI',
        overview:
            'Aplikasi memilih adapter Hikvision berdasarkan nama manufacturer. Adapter menggunakan ISAPI untuk memeriksa perangkat dan membaca daftar streaming channel.',
        managementPort: 'HTTP/ISAPI: biasanya 80 (atau port HTTP yang dikonfigurasi, mis. 8080)',
        streamPort: 'RTSP: biasanya 554',
        requirements: [
            'Gunakan IP recorder yang tetap/reserved dan pastikan server aplikasi dapat mencapai perangkat.',
            'Pastikan ISAPI/akses API aktif dan akun memiliki izin konfigurasi serta live view.',
            'Buat user perangkat khusus aplikasi dengan hak minimum yang dibutuhkan. Perangkat dapat memiliki akun ONVIF terpisah.',
        ],
        steps: [
            'Di form, tulis Manufacturer “Hikvision”, pilih tipe DVR/NVR, lalu masukkan IP dan port HTTP/ISAPI.',
            'Pilih protokol Vendor. Port perangkat yang disimpan dipakai adapter ISAPI; RTSP biasanya tetap melalui port 554.',
            'Isi kredensial perangkat, simpan, jalankan Test, lalu pilih Find cameras.',
            'Tunggu worker Laravel memproses discovery. Setelah selesai, periksa channel di menu Cameras.',
        ],
        troubleshooting: [
            'Tes timeout: pastikan HTTP/ISAPI port benar dan aplikasi berjalan pada jaringan/VLAN yang dapat mencapai recorder.',
            '401/403: periksa status akun, hak ISAPI, autentikasi API, dan apakah HTTP API dibatasi oleh konfigurasi keamanan.',
            'Daftar channel kosong: cek izin baca channel dan queue worker. Untuk firmware/model yang tidak kompatibel, gunakan ONVIF atau RTSP manual.',
        ],
        limitations: [
            'Adapter memakai endpoint ISAPI standar dengan HTTP Digest. Menu serta kompatibilitas berbeda antar model/firmware.',
            'HiLook dan perangkat OEM tidak selalu memakai API yang sama; jika ISAPI gagal, coba ONVIF bila tersedia, atau panduan RTSP umum.',
        ],
    },
    onvif: {
        title: 'ONVIF',
        brands: 'Uniview/UNV, Axis, Hanwha/Wisenet, Bosch, VIGI, Reolink, HiLook, dan brand lain — jika model mendukung ONVIF',
        adapter: 'ONVIF Device + Media',
        overview:
            'ONVIF adalah standar lintas merek, bukan jaminan semua model/fitur kompatibel. Model dan firmware harus menyediakan layanan Device dan Media serta profil stream yang bisa dibaca.',
        managementPort: 'ONVIF HTTP service: sering 80 atau 8080; gunakan port layanan yang ditampilkan perangkat',
        streamPort: 'RTSP: biasanya 554; URI dapat berbeda per profil',
        requirements: [
            'Aktifkan ONVIF di konfigurasi recorder/camera. Pada beberapa brand, layanan ini mati secara default.',
            'Buat akun ONVIF khusus. Akun web perangkat belum tentu otomatis menjadi akun ONVIF.',
            'Pastikan endpoint standar ONVIF tersedia dari server aplikasi; periksa manual model jika memakai port/path khusus.',
        ],
        steps: [
            'Di form, isi nama manufacturer sebenarnya, pilih protokol ONVIF, dan aktifkan ONVIF Supported.',
            'Masukkan IP dan port layanan ONVIF yang benar, lalu isi akun ONVIF.',
            'Simpan perangkat dan jalankan Test. Jika berhasil, pilih Find cameras untuk membaca profil media dan RTSP URI.',
            'Pastikan queue worker aktif sebelum menunggu channel muncul di menu Cameras.',
        ],
        troubleshooting: [
            'Device tidak merespons: cek ONVIF enable, port service, URL service standar, firewall, dan apakah aplikasi berada pada subnet/VPN yang tepat.',
            'Kredensial valid tetapi SOAP ditolak: adapter menggunakan HTTP Digest. Sebagian firmware mewajibkan WS-Security UsernameToken, yang belum didukung.',
            'Profil ditemukan tetapi video gagal: pastikan URI RTSP yang diberikan perangkat dapat dijangkau backend/MediaMTX dan codec didukung.',
        ],
        limitations: [
            'Endpoint ONVIF dan metode autentikasi bervariasi; adapter mendukung HTTP Digest, tetapi belum mendukung WS-Security UsernameToken.',
            'ONVIF discovery di aplikasi berjalan untuk perangkat yang sudah didaftarkan, bukan scan seluruh jaringan.',
        ],
    },
    rtsp: {
        title: 'RTSP manual',
        brands: 'Brand/model tanpa adapter langsung, atau perangkat yang menyediakan RTSP saja',
        adapter: 'Generic RTSP',
        overview:
            'Gunakan fallback ini jika perangkat menyediakan URL RTSP tetapi integrasi vendor/ONVIF tidak cocok. URL stream berbeda menurut brand, model, channel, dan firmware.',
        managementPort: 'Tidak ada port API vendor yang dipakai oleh fallback Generic RTSP',
        streamPort: 'RTSP: biasanya 554 atau port yang dikonfigurasi',
        requirements: [
            'Ambil URL RTSP persis dari manual resmi, antarmuka perangkat, atau administrator jaringan.',
            'Pastikan port RTSP bisa dijangkau dari server aplikasi dan MediaMTX.',
            'Simpan username/password pada field kredensial terpisah. RTSP URL tidak boleh berisi userinfo.',
        ],
        steps: [
            'Pilih manufacturer dan tipe perangkat yang sesuai, lalu pilih protokol RTSP.',
            'Masukkan IP perangkat dan port RTSP. Jika path standar tidak cocok, isi RTSP URL override.',
            'Pada URL override, gunakan format rtsp://IP:PORT/path tanpa username/password. Placeholder {channel} dan {subtype} tersedia untuk path yang mendukungnya.',
            'Simpan lalu Test. Untuk recorder multi-channel, cek channel satu per satu; fallback Generic tidak membaca daftar channel dari API vendor.',
        ],
        troubleshooting: [
            'Tes gagal: verifikasi URL/path dari manual, port RTSP, kredensial, transport TCP, dan akses jaringan backend.',
            'Video tersambung tapi tidak tampil: cek codec, stream profile, substream, serta kompatibilitas decoder/browser.',
            'Kamera hanya satu yang muncul: itu batas fallback Generic; gunakan ONVIF/adapter yang cocok atau daftarkan channel secara manual.',
        ],
        limitations: [
            'Generic RTSP hanya menghasilkan satu channel placeholder dan tidak mendukung pencarian recording/playback vendor.',
            'Tidak ada satu URL RTSP yang berlaku untuk semua brand. Jangan menebak path; gunakan dokumentasi model yang tepat.',
        ],
    },
};

const options: Array<{ id: GuideId; label: string; description: string }> = [
    { id: 'dahua', label: 'Dahua', description: 'CGI API + RTSP' },
    { id: 'hikvision', label: 'Hikvision', description: 'ISAPI + RTSP' },
    { id: 'onvif', label: 'ONVIF brands', description: 'Cross-brand standard' },
    { id: 'rtsp', label: 'Other / RTSP', description: 'Manual stream path' },
];

function isGuideId(value: unknown): value is GuideId {
    return typeof value === 'string' && Object.hasOwn(guides, value);
}

const selectedBrand = ref<GuideId>(
    isGuideId(route.query.brand) ? route.query.brand : 'dahua',
);
const selectedGuide = computed(() => guides[selectedBrand.value]);

watch(
    () => route.query.brand,
    (brand) => {
        if (isGuideId(brand)) selectedBrand.value = brand;
    },
);
</script>

<template>
  <div class="mx-auto max-w-6xl space-y-6">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="mb-2 text-xs font-bold uppercase tracking-[0.2em] text-neutral-500">Setup handbook</p>
        <h1 class="text-3xl font-bold tracking-tight text-white sm:text-4xl">Panduan tambah DVR / NVR</h1>
        <p class="mt-2 max-w-3xl text-sm leading-6 text-neutral-400">
          Pilih keluarga integrasi yang sesuai, siapkan akses perangkat, lalu tes koneksi sebelum mencari channel.
        </p>
      </div>
      <button class="neo-button shrink-0" @click="router.push('/devices/new')">
        <font-awesome-icon icon="server" />
        Tambah perangkat
      </button>
    </header>

    <section class="neo-panel p-5 sm:p-6">
      <div class="flex items-start gap-3">
        <font-awesome-icon icon="shield-halved" class="mt-1 text-lg text-white" />
        <div>
          <h2 class="font-bold text-white">Sebelum mulai</h2>
          <p class="mt-1 max-w-4xl text-sm leading-6 text-neutral-400">
            Panduan ini mencakup adapter yang tersedia di aplikasi, bukan setiap kombinasi model dan firmware. Siapkan model/firmware perangkat dan gunakan dokumentasi resminya untuk menu yang berbeda. Hubungkan hanya perangkat yang memang berwenang kamu kelola.
          </p>
        </div>
      </div>
      <div class="mt-5 grid gap-3 sm:grid-cols-3">
        <div class="border border-white/15 bg-white/[0.03] p-4">
          <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">Jaringan</p>
          <p class="mt-2 text-sm leading-5 text-neutral-300">Server aplikasi dan MediaMTX harus punya route/firewall yang mengizinkan koneksi ke IP perangkat.</p>
        </div>
        <div class="border border-white/15 bg-white/[0.03] p-4">
          <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">Akun</p>
          <p class="mt-2 text-sm leading-5 text-neutral-300">Buat user khusus dengan hak minimum. Jangan gunakan password default atau akun bersama installer.</p>
        </div>
        <div class="border border-white/15 bg-white/[0.03] p-4">
          <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">Rahasia</p>
          <p class="mt-2 text-sm leading-5 text-neutral-300">Password disimpan terenkripsi. Jangan taruh username/password di RTSP URL atau screenshot tiket.</p>
        </div>
      </div>
    </section>

    <section class="grid gap-6 lg:grid-cols-[260px_minmax(0,1fr)]">
      <nav class="neo-panel h-fit p-3" aria-label="Pilih panduan brand">
        <p class="px-3 pb-2 pt-1 text-[10px] font-bold uppercase tracking-[0.18em] text-neutral-500">Jenis integrasi</p>
        <button
          v-for="option in options"
          :key="option.id"
          class="mb-2 flex w-full flex-col border-2 px-3 py-3 text-left transition"
          :class="selectedBrand === option.id
            ? 'border-white bg-white text-black shadow-[3px_3px_0_rgba(255,255,255,0.2)]'
            : 'border-transparent text-neutral-300 hover:border-white/40 hover:bg-white/5'"
          :aria-pressed="selectedBrand === option.id"
          @click="selectedBrand = option.id"
        >
          <span class="text-sm font-bold">{{ option.label }}</span>
          <span
            class="mt-1 text-xs"
            :class="selectedBrand === option.id ? 'text-neutral-700' : 'text-neutral-500'"
          >
            {{ option.description }}
          </span>
        </button>
        <p class="px-3 pt-2 text-[11px] leading-5 text-neutral-500">
          Brand yang tidak tercantum biasanya memakai ONVIF jika didukung modelnya, atau RTSP manual.
        </p>
      </nav>

      <article class="neo-panel min-w-0 p-5 sm:p-7">
        <div class="flex flex-col gap-3 border-b border-white/15 pb-5 sm:flex-row sm:items-start sm:justify-between">
          <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-neutral-500">{{ selectedGuide.adapter }}</p>
            <h2 class="mt-1 text-2xl font-bold text-white">{{ selectedGuide.title }}</h2>
            <p class="mt-2 text-sm leading-5 text-neutral-400">{{ selectedGuide.brands }}</p>
          </div>
          <span class="w-fit border border-white/30 bg-white/5 px-3 py-1 text-xs font-semibold text-neutral-200">
            Sesuai model &amp; firmware
          </span>
        </div>

        <p class="mt-5 text-sm leading-6 text-neutral-300">{{ selectedGuide.overview }}</p>

        <div class="mt-5 grid gap-3 sm:grid-cols-2">
          <div class="border border-white/20 bg-black/40 p-4">
            <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">Port manajemen</p>
            <p class="mt-2 text-sm font-semibold text-white">{{ selectedGuide.managementPort }}</p>
          </div>
          <div class="border border-white/20 bg-black/40 p-4">
            <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">Port video</p>
            <p class="mt-2 text-sm font-semibold text-white">{{ selectedGuide.streamPort }}</p>
          </div>
        </div>

        <div class="mt-7 grid gap-7 xl:grid-cols-2">
          <section>
            <h3 class="mb-3 flex items-center gap-2 text-sm font-bold uppercase tracking-wider text-white">
              <font-awesome-icon icon="list-check" />
              Persiapan
            </h3>
            <ul class="space-y-3">
              <li v-for="item in selectedGuide.requirements" :key="item" class="flex gap-3 text-sm leading-6 text-neutral-300">
                <font-awesome-icon icon="check" class="mt-1 shrink-0 text-neutral-200" />
                <span>{{ item }}</span>
              </li>
            </ul>
          </section>

          <section>
            <h3 class="mb-3 flex items-center gap-2 text-sm font-bold uppercase tracking-wider text-white">
              <font-awesome-icon icon="arrow-right" />
              Langkah di aplikasi
            </h3>
            <ol class="space-y-3">
              <li v-for="(item, index) in selectedGuide.steps" :key="item" class="flex gap-3 text-sm leading-6 text-neutral-300">
                <span class="flex h-6 w-6 shrink-0 items-center justify-center border border-white/30 text-[10px] font-bold text-white">
                  {{ String(index + 1).padStart(2, '0') }}
                </span>
                <span>{{ item }}</span>
              </li>
            </ol>
          </section>
        </div>

        <div class="mt-7 grid gap-7 border-t border-white/15 pt-6 xl:grid-cols-2">
          <section>
            <h3 class="mb-3 flex items-center gap-2 text-sm font-bold uppercase tracking-wider text-white">
              <font-awesome-icon icon="circle-exclamation" />
              Kalau gagal
            </h3>
            <ul class="space-y-3">
              <li v-for="item in selectedGuide.troubleshooting" :key="item" class="text-sm leading-6 text-neutral-400">
                {{ item }}
              </li>
            </ul>
          </section>
          <section>
            <h3 class="mb-3 flex items-center gap-2 text-sm font-bold uppercase tracking-wider text-white">
              <font-awesome-icon icon="circle-info" />
              Batas dukungan
            </h3>
            <ul class="space-y-3">
              <li v-for="item in selectedGuide.limitations" :key="item" class="text-sm leading-6 text-neutral-400">
                {{ item }}
              </li>
            </ul>
          </section>
        </div>

        <div class="mt-7 flex flex-col gap-3 border-t border-white/15 pt-5 sm:flex-row sm:items-center sm:justify-between">
          <p class="max-w-2xl text-xs leading-5 text-neutral-500">
            Jangan membuka port recorder ke internet. Untuk akses lintas lokasi, gunakan VPN atau jaringan privat yang dikelola kantor.
          </p>
          <button class="neo-button shrink-0" @click="router.push('/devices/new')">
            <font-awesome-icon icon="server" />
            Mulai tambah device
          </button>
        </div>
      </article>
    </section>
  </div>
</template>
