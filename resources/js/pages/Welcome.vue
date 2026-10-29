<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { dashboard, login, register } from '@/routes';

interface Feature {
  title: string;
  desc: string;
}

defineProps<{
  canLogin?: boolean;
  canRegister?: boolean;
  appVersion?: string;
  features?: Feature[];
}>();
</script>

<template>
  <Head title="SI-PRESENSI - Smart School Attendance System" />

  <div class="min-h-screen bg-[#F8FAFC] dark:bg-[#0B1120] text-slate-800 dark:text-slate-100 font-sans selection:bg-emerald-400 selection:text-slate-900 overflow-x-hidden relative">
    
    <!-- ==========================================
         PAGE 1: HERO & BANNER GELOMBANG UTAMA
    =========================================== -->
    <section id="hero" class="relative bg-gradient-to-br from-blue-600 via-indigo-600 to-indigo-700 text-white pb-32 lg:pb-48">
      
      <!-- Top Wave Background -->
      <div class="absolute bottom-0 left-0 right-0 w-full overflow-hidden leading-none pointer-events-none z-10">
        <svg class="relative block w-full h-20 sm:h-32 lg:h-44 text-[#F8FAFC] dark:text-[#0B1120]" viewBox="0 0 1200 120" preserveAspectRatio="none">
          <path d="M0,0 C150,90 350,-40 500,60 C650,160 900,10 1200,40 L1200,120 L0,120 Z" fill="currentColor"></path>
        </svg>
      </div>

      <!-- Navigation Header -->
      <header class="max-w-7xl mx-auto px-6 lg:px-12 py-6 flex justify-between items-center relative z-20">
        <div class="flex items-center gap-3">
          <div class="h-10 w-10 rounded-xl bg-white/10 backdrop-blur-md border border-white/20 flex items-center justify-center text-white font-black text-xl shadow-inner">
            S
          </div>
          <span class="font-bold text-xl tracking-tight text-white">SI-PRESENSI</span>
        </div>

        <nav class="hidden md:flex items-center gap-8 text-sm font-medium text-blue-100">
          <a href="#about" class="hover:text-white transition">Tentang</a>
          <a href="#fitur" class="hover:text-white transition">Fitur Utama</a>
          <a href="#permission" class="hover:text-white transition">Hak Akses</a>
          <a href="#portal" class="hover:text-white transition">Portal</a>
        </nav>

        <div v-if="canLogin" class="flex gap-4 items-center relative z-20">
          <Link
            v-if="$page.props.auth.user"
            :href="dashboard()"
            class="px-6 py-2.5 rounded-full bg-emerald-500 text-slate-950 font-bold text-sm shadow-lg shadow-emerald-500/30 hover:bg-emerald-400 transition-all duration-200"
          >
            Masuk Dasbor
          </Link>
          <template v-else>
            <Link :href="login()" class="px-5 py-2.5 text-sm font-semibold text-white/90 hover:text-white transition">
              Sign in
            </Link>
            <Link
              v-if="canRegister"
              :href="register()"
              class="px-6 py-2.5 rounded-full bg-emerald-400 hover:bg-emerald-300 text-slate-950 text-sm font-bold shadow-lg shadow-emerald-500/20 transition-all duration-200"
            >
              Get Started
            </Link>
          </template>
        </div>
      </header>

      <!-- Hero Content -->
      <div class="max-w-7xl mx-auto px-6 lg:px-12 pt-8 lg:pt-16 grid grid-cols-1 lg:grid-cols-12 gap-12 items-center relative z-10">
        <div class="lg:col-span-6 space-y-6 text-left">
          <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/20 text-xs font-semibold text-emerald-300">
            <span class="h-2 w-2 rounded-full bg-emerald-400 animate-pulse"></span>
            Smart School Attendance System
          </span>
          <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold leading-[1.12] tracking-tight text-white">
            Digitalisasi Presensi Siswa Terpadu
          </h1>
          <p class="text-base sm:text-lg text-blue-100 font-normal leading-relaxed max-w-xl">
            Sistem informasi pencatatan dan pengelolaan kehadiran siswa berbasis web. Menggabungkan pemindaian barcode cepat di gerbang dengan sistem rekapitulasi presensi otomatis.
          </p>
          <div class="flex flex-wrap items-center gap-3 pt-2">
            <Link
              href="/pemindai/masuk"
              class="px-6 py-3.5 rounded-xl bg-emerald-400 hover:bg-emerald-300 text-slate-950 font-bold text-sm shadow-xl shadow-emerald-500/25 transition-all duration-200 hover:-translate-y-0.5"
            >
              Buka Pemindai Masuk
            </Link>
            <Link
              href="/pemindai/pulang"
              class="px-6 py-3.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/30 backdrop-blur-md text-white font-bold text-sm transition-all duration-200 hover:-translate-y-0.5"
            >
              Buka Pemindai Pulang
            </Link>
            <a href="#about" class="px-5 py-3.5 rounded-xl text-blue-100 hover:text-white font-semibold text-sm transition">
              Pelajari Selengkapnya &darr;
            </a>
          </div>
        </div>

        <!-- Hero Card -->
        <div class="lg:col-span-6 relative">
          <div class="relative mx-auto max-w-md lg:max-w-none rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 p-6 shadow-2xl">
            <div class="bg-white dark:bg-slate-900 rounded-xl p-5 shadow-xl border border-slate-100 dark:border-slate-800 space-y-4">
              <div class="flex justify-between items-center pb-3 border-b border-slate-100 dark:border-slate-800">
                <div class="flex items-center gap-2">
                  <div class="h-3 w-3 rounded-full bg-rose-400"></div>
                  <div class="h-3 w-3 rounded-full bg-amber-400"></div>
                  <div class="h-3 w-3 rounded-full bg-emerald-400"></div>
                </div>
                <span class="text-[11px] font-bold text-slate-400 tracking-wider">LIVE PRESENSI GERBANG</span>
              </div>
              <div class="flex items-end gap-3 h-32 pt-4 px-2 justify-between border-b border-slate-100 dark:border-slate-800 pb-2">
                <div class="w-1/6 bg-blue-100 dark:bg-slate-800 rounded-t-md h-[40%]"></div>
                <div class="w-1/6 bg-blue-200 dark:bg-slate-700 rounded-t-md h-[65%]"></div>
                <div class="w-1/6 bg-blue-300 dark:bg-indigo-900/60 rounded-t-md h-[50%]"></div>
                <div class="w-1/6 bg-indigo-500 rounded-t-md h-[85%]"></div>
                <div class="w-1/6 bg-emerald-400 rounded-t-md h-[95%]"></div>
              </div>
              <div class="flex items-center justify-between text-xs font-semibold text-slate-500 dark:text-slate-400 pt-1">
                <span>Rata-rata Kehadiran Tepat Waktu</span>
                <span class="text-emerald-500 font-bold">98.4%</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ==========================================
         BACKGROUND DECORATIVE ORGANIC WAVES
    =========================================== -->
    <div class="absolute top-[28%] -right-20 w-[550px] h-[550px] bg-blue-500/10 dark:bg-blue-600/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute top-[52%] -left-20 w-[600px] h-[600px] bg-indigo-500/10 dark:bg-indigo-600/10 rounded-full blur-3xl pointer-events-none"></div>

    <!-- ==========================================
         PAGE 2: TENTANG SISTEM (BACKGROUND WAVE LAYER)
    =========================================== -->
    <section id="about" class="relative max-w-7xl mx-auto px-6 lg:px-12 py-20 z-10">
      
      <!-- Organic Floating Wave Element (Zenbu Concept) -->
      <div class="absolute -top-16 right-0 w-80 h-80 bg-gradient-to-br from-blue-400/20 to-indigo-500/20 rounded-[40%_60%_70%_30%/40%_50%_60%_50%] blur-xl pointer-events-none"></div>

      <div class="text-center max-w-3xl mx-auto mb-16 space-y-4 relative z-10">
        <h2 class="text-xs font-bold uppercase tracking-widest text-indigo-600 dark:text-indigo-400">Tentang Platform</h2>
        <h3 class="text-3xl sm:text-4xl font-extrabold text-slate-900 dark:text-white tracking-tight">
          Solusi Praktis Pencatatan Absensi Siswa
        </h3>
        <p class="text-slate-600 dark:text-slate-400 leading-relaxed text-sm sm:text-base">
          SI-PRESENSI mengubah mekanisme presensi konvensional menjadi terorganisir. Setiap data pemindaian siswa di gerbang akan langsung masuk ke database sistem secara real-time untuk mempermudah pemantauan kehadiran harian.
        </p>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-8 relative z-10">
        <div class="bg-white/80 dark:bg-slate-900/80 backdrop-blur-md p-8 rounded-2xl border border-slate-200/60 dark:border-slate-800 shadow-xl shadow-slate-200/40 dark:shadow-none">
          <div class="text-3xl mb-4">⚡</div>
          <h4 class="font-bold text-lg mb-2 text-slate-900 dark:text-white">Scan Cepat Gerbang</h4>
          <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
            Sistem pemindaian barcode kartu siswa yang langsung mencatat waktu kedatangan secara presisi.
          </p>
        </div>
        <div class="bg-white/80 dark:bg-slate-900/80 backdrop-blur-md p-8 rounded-2xl border border-slate-200/60 dark:border-slate-800 shadow-xl shadow-slate-200/40 dark:shadow-none">
          <div class="text-3xl mb-4">📋</div>
          <h4 class="font-bold text-lg mb-2 text-slate-900 dark:text-white">Pencatatan Terpusat</h4>
          <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
            Seluruh data absensi masuk dan tersimpan dalam satu sistem database terpadu tanpa rekapan kertas manual.
          </p>
        </div>
        <div class="bg-white/80 dark:bg-slate-900/80 backdrop-blur-md p-8 rounded-2xl border border-slate-200/60 dark:border-slate-800 shadow-xl shadow-slate-200/40 dark:shadow-none">
          <div class="text-3xl mb-4">⚙️</div>
          <h4 class="font-bold text-lg mb-2 text-slate-900 dark:text-white">Kemudahan Akses</h4>
          <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
            Petugas dan pihak berwenang dapat melihat serta mengelola data kehadiran secara langsung dari mana saja.
          </p>
        </div>
      </div>
    </section>

    <!-- ==========================================
         PAGE 3: FITUR UTAMA (STAGGERED CARDS & BLUE WAVE BACKGROUND)
    =========================================== -->
    <section id="fitur" class="relative max-w-7xl mx-auto px-6 lg:px-12 py-20 my-8">
      
      <!-- Blue Curved Organic Card Container Background -->
      <div class="absolute inset-0 bg-gradient-to-br from-blue-600/5 via-indigo-600/10 to-indigo-700/5 rounded-[40px] border border-blue-500/10 backdrop-blur-sm -z-10"></div>
      
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start relative z-10">
        <div class="lg:col-span-4 space-y-4 pt-4">
          <h2 class="text-xs font-bold uppercase tracking-widest text-blue-600 dark:text-blue-400">Modul Utama</h2>
          <h3 class="text-3xl font-extrabold text-slate-900 dark:text-white leading-tight tracking-tight">
            Fitur Unggulan SI-PRESENSI
          </h3>
          <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
            Fungsionalitas utama yang dirancang khusus untuk mempermudah proses absensi dan pengelolaan data siswa.
          </p>
        </div>

        <div class="lg:col-span-8 grid grid-cols-1 sm:grid-cols-2 gap-6">
          <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 p-8 rounded-2xl shadow-xl hover:-translate-y-1 transition duration-300">
            <div class="h-10 w-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold mb-4">01</div>
            <h4 class="font-bold text-base mb-2">Pemindai Barcode Gerbang</h4>
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
              Integrasi alat pemindai kartu siswa untuk mencatat jam masuk secara cepat di titik gerbang sekolah.
            </p>
          </div>

          <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 p-8 rounded-2xl shadow-xl hover:-translate-y-1 transition duration-300 sm:translate-y-6">
            <div class="h-10 w-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold mb-4">02</div>
            <h4 class="font-bold text-base mb-2">Kelola Status Kehadiran</h4>
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
              Fitur penyesuaian status absensi siswa (Hadir, Sakit, Izin, Alpha) oleh petugas berwenang.
            </p>
          </div>

          <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 p-8 rounded-2xl shadow-xl hover:-translate-y-1 transition duration-300">
            <div class="h-10 w-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold mb-4">03</div>
            <h4 class="font-bold text-base mb-2">Rekapitulasi & Ekspor Excel</h4>
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
              Generasi data absensi secara otomatis yang siap diunduh ke format Excel/spreadsheet kapan saja.
            </p>
          </div>

          <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 p-8 rounded-2xl shadow-xl hover:-translate-y-1 transition duration-300 sm:translate-y-6">
            <div class="h-10 w-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold mb-4">04</div>
            <h4 class="font-bold text-base mb-2">Monitoring Laporan Harian</h4>
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
              Tampilan dasbor ringkasan persentase kehadiran siswa harian dan bulanan yang transparan.
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- ==========================================
         PAGE 4: MANAJEMEN HAK AKSES & PERMISSION
    =========================================== -->
    <section id="permission" class="relative max-w-7xl mx-auto px-6 lg:px-12 py-20 z-10">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
        
        <div class="lg:col-span-6 space-y-6">
          <span class="text-xs font-bold uppercase tracking-widest text-emerald-600 dark:text-emerald-400">Fleksibilitas Sistem</span>
          <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 dark:text-white leading-tight">
            Manajemen Peran & UI Toggle Permission Dinamis
          </h2>
          <p class="text-sm sm:text-base text-slate-600 dark:text-slate-400 leading-relaxed">
            Sistem dilengkapi pengaturan hak akses pengguna berbasis peran (*Role-Based Access Control*). Admin dapat menyesuaikan wewenang setiap akun dengan sakelar (*UI Toggle Permission*) secara langsung.
          </p>

          <div class="space-y-3 pt-2">
            <div class="flex items-start gap-3">
              <div class="h-6 w-6 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center font-bold text-xs mt-0.5">✓</div>
              <div>
                <h4 class="font-bold text-sm text-slate-900 dark:text-white">Kustomisasi Peran (Custom Roles)</h4>
                <p class="text-xs text-slate-500">Buat peran khusus seperti *Operator Gerbang*, *Admin Sekolah*, atau *Petugas Absensi*.</p>
              </div>
            </div>
            <div class="flex items-start gap-3">
              <div class="h-6 w-6 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center font-bold text-xs mt-0.5">✓</div>
              <div>
                <h4 class="font-bold text-sm text-slate-900 dark:text-white">Ganti Akses Sekali Klik</h4>
                <p class="text-xs text-slate-500">Aktifkan atau nonaktifkan hak akses modul (edit, hapus, cetak) melalui tombol switch sederhana.</p>
              </div>
            </div>
          </div>
        </div>

        <!-- Simulated Interactive Switch UI -->
        <div class="lg:col-span-6">
          <div class="bg-white/90 dark:bg-slate-900/90 backdrop-blur-md border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-2xl space-y-4">
            <div class="flex justify-between items-center pb-4 border-b border-slate-100 dark:border-slate-800">
              <div>
                <div class="font-bold text-sm text-slate-900 dark:text-white">Role: Operator Gerbang</div>
                <div class="text-xs text-slate-400">Pengaturan Hak Akses Modul</div>
              </div>
              <span class="px-2.5 py-1 rounded-md bg-indigo-50 dark:bg-indigo-950 text-indigo-600 dark:text-indigo-400 text-xs font-bold">Custom Role</span>
            </div>

            <div class="space-y-3">
              <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                <span class="text-xs font-semibold">Pemindai Barcode Gerbang</span>
                <div class="w-10 h-6 bg-emerald-500 rounded-full flex items-center justify-end px-1 cursor-pointer">
                  <div class="w-4 h-4 bg-white rounded-full shadow-sm"></div>
                </div>
              </div>
              <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                <span class="text-xs font-semibold">Input Status Absensi Manual</span>
                <div class="w-10 h-6 bg-emerald-500 rounded-full flex items-center justify-end px-1 cursor-pointer">
                  <div class="w-4 h-4 bg-white rounded-full shadow-sm"></div>
                </div>
              </div>
              <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                <span class="text-xs font-semibold">Cetak & Ekspor Data Excel</span>
                <div class="w-10 h-6 bg-emerald-500 rounded-full flex items-center justify-end px-1 cursor-pointer">
                  <div class="w-4 h-4 bg-white rounded-full shadow-sm"></div>
                </div>
              </div>
              <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                <span class="text-xs font-semibold text-slate-400">Manajemen Pengguna (Admin Only)</span>
                <div class="w-10 h-6 bg-slate-300 dark:bg-slate-700 rounded-full flex items-center px-1 cursor-pointer">
                  <div class="w-4 h-4 bg-white rounded-full shadow-sm"></div>
                </div>
              </div>
            </div>
          </div>
        </div>

      </div>
    </section>

    <!-- ==========================================
         PAGE 5: CALL TO ACTION & FOOTER WITH BOTTOM WAVE
    =========================================== -->
    <section id="portal" class="relative max-w-7xl mx-auto px-6 lg:px-12 py-16 my-12 z-10">
      <div class="bg-gradient-to-br from-blue-600 via-indigo-600 to-indigo-700 rounded-3xl p-8 sm:p-12 text-white flex flex-col md:flex-row justify-between items-center gap-8 shadow-2xl relative overflow-hidden">
        
        <!-- Subtle Wave Inside Banner -->
        <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>

        <div class="max-w-xl text-left relative z-10">
          <h3 class="text-2xl sm:text-3xl font-extrabold tracking-tight mb-2">
            Akses Portal SI-PRESENSI
          </h3>
          <p class="text-sm text-blue-100 leading-relaxed">
            Masuk ke dalam aplikasi untuk mengakses modul pemindaian barcode gerbang dan pengelolaan data kehadiran siswa.
          </p>
        </div>
        <Link
          :href="$page.props.auth.user ? dashboard() : login()"
          class="px-8 py-3.5 rounded-full bg-emerald-400 hover:bg-emerald-300 text-slate-950 font-bold text-sm transition-all duration-200 shadow-xl whitespace-nowrap relative z-10"
        >
          Masuk Portal Petugas &rarr;
        </Link>
      </div>
    </section>

    <!-- Footer -->
    <footer class="max-w-7xl mx-auto px-6 lg:px-12 py-8 text-center text-xs text-slate-400 font-medium relative z-10">
      &copy; {{ new Date().getFullYear() }} SI-PRESENSI System. All rights reserved.
    </footer>

  </div>
</template>