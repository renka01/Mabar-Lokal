<?php
$profileLoggedIn = $isLoggedIn ?? false;
$profileUser     = $authUserPayload ?? null;

$profileName   = $profileLoggedIn ? $profileUser['name'] : 'Tamu Mabar';
$profileCity   = $profileLoggedIn ? ($profileUser['city'] ?: 'Kota Malang') : 'Jawa Timur';
$profileEmail  = $profileLoggedIn ? $profileUser['email'] : '';
$profilePhone  = $profileLoggedIn ? $profileUser['phone'] : '';
$profileBio    = $profileLoggedIn ? $profileUser['bio'] : '';
$profileBanner = $profileLoggedIn ? resolveMediaUrl($profileUser['banner_path'] ?? '', $basePath) : '';
$profileAvatar = $profileLoggedIn ? resolveMediaUrl($profileUser['avatar_path'] ?? '', $basePath) : '';
$profileTab    = (isset($_GET['tab']) && $_GET['tab'] === 'settings') ? 'settings' : 'profile';
?>
<!-- MAIN CONTENT: PROFIL -->
<main class="flex-1 overflow-y-auto hide-scrollbar py-6 flex flex-col gap-5">

  <!-- Sub-Tabs Profil <-> Pengaturan -->
  <div class="flex gap-6 border-b border-border text-[13px] font-medium text-muted shrink-0">
    <button
      type="button"
      id="profile-tab-btn-profile"
      onclick="window.switchProfileTab && window.switchProfileTab('profile')"
      class="py-2 px-1 border-b-[3px] relative top-[1px] cursor-pointer transition-colors <?= $profileTab === 'profile' ? 'border-red text-white font-semibold' : 'border-transparent text-muted hover:text-white' ?>"
    >
      Profil Saya
    </button>
    <button
      type="button"
      id="profile-tab-btn-settings"
      onclick="window.switchProfileTab && window.switchProfileTab('settings')"
      class="py-2 px-1 border-b-[3px] relative top-[1px] cursor-pointer transition-colors <?= $profileTab === 'settings' ? 'border-red text-white font-semibold' : 'border-transparent text-muted hover:text-white' ?>"
    >
      Pengaturan Akun
    </button>
  </div>

  <?php if (!$profileLoggedIn): ?>
  <div class="rounded-xl border bg-red/10 p-4 flex flex-wrap items-center justify-between gap-3" style="color: red;">
    <div class="flex items-center gap-3 text-xs sm:text-[13px] text-white">
      <i class="ph-fill ph-info text-red text-lg shrink-0"></i>
      <span>Anda sedang melihat dalam <strong>Mode Tamu</strong>. Masuk atau daftar akun agar perubahan profil &amp; foto tersimpan ke database.</span>
    </div>
    <a href="<?= $basePath ?>pages/auth.php" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-md bg-red hover:bg-red-bright text-white text-xs font-bold transition-colors shrink-0">
      <i class="ph-bold ph-sign-in"></i>
      <span>Masuk / Daftar</span>
    </a>
  </div>
  <?php endif; ?>

  <div id="profile-main-panel" class="<?= $profileTab === 'settings' ? 'hidden' : '' ?> flex flex-col gap-5">
  <!-- 1. Banner & Profil Card (Layout Sesuai Mockup) -->
  <div class="relative w-full rounded-xl border border-border bg-card overflow-hidden shadow-lg" style="height: 215px; min-height: 215px; max-height: 215px;">
    <!-- Default Banner Graphic when no custom banner is uploaded -->
    <div id="profile-banner-default-bg" class="<?= $profileBanner !== '' ? 'hidden ' : '' ?>absolute inset-0 pointer-events-none flex items-center justify-end pr-8 overflow-hidden select-none" style="background: radial-gradient(circle at 80% 20%, rgba(239, 35, 60, 0.16) 0%, rgba(13, 22, 34, 0.95) 60%), linear-gradient(135deg, #09111c 0%, #0d1622 50%, #152232 100%);">
      <i class="ph-fill ph-game-controller player-modal-banner-icon my-4" style="font-size: 230px; right: 24px;"></i>
    </div>

    <img
      id="profile-banner-img"
      src="<?= htmlspecialchars($profileBanner, ENT_QUOTES, 'UTF-8') ?>"
      alt="Profile Banner"
      style="position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; object-position: center;"
      class="transition-all duration-300 <?= $profileBanner !== '' ? '' : 'hidden' ?>"
    />
    <!-- Vignette Gradient Overlay agar teks & avatar di atas banner selalu kontras dan jelas -->
    <div
      class="absolute inset-0 pointer-events-none"
      style="background: linear-gradient(to right, rgba(8,15,24,0.92) 0%, rgba(8,15,24,0.6) 45%, rgba(0,0,0,0.15) 100%);"
    ></div>

    <!-- Ubah Banner Button (Top Right) -->
    <div style="position: absolute; top: 16px; right: 16px; z-index: 30;">
      <label
        for="banner-upload"
        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md border border-border p-2 bg-[#080f18]/85 text-white text-xs font-semibold backdrop-blur transition-all shadow-md hover-fill-esports cursor-pointer"
        title="Upload banner foto dari file kamu"
      >
        <i class="ph ph-camera text-white text-sm"></i>
        <span>Ubah Banner</span>
        <input type="file" id="banner-upload" class="hidden" accept="image/*" />
      </label>
    </div>

    <!-- User Avatar & Identity (Bottom Left di atas banner) -->
    <div
      style="position: absolute; bottom: 20px; left: 24px; display: flex; align-items: center; gap: 18px; z-index: 20;"
    >
      <!-- Avatar Wrapper -->
      <div class="relative shrink-0">
        <div id="profile-avatar-circle" class="profile-avatar-circle" style="width: 94px; height: 94px; min-width: 94px; min-height: 94px; border-radius: 50% !important; background-color: #dce3ed; border: 3px solid #0d1622 !important; overflow: hidden !important; display: flex !important; align-items: center !important; justify-content: center !important; box-shadow: 0 8px 24px rgba(0, 0, 0, 0.6) !important;">
          <img id="profile-avatar-img" src="<?= htmlspecialchars($profileAvatar, ENT_QUOTES, 'UTF-8') ?>" alt="Avatar" class="h-full w-full object-cover <?= $profileAvatar !== '' ? '' : 'hidden' ?>" />
          <i id="profile-avatar-icon" class="ph-fill ph-user text-5xl text-[#64748b] <?= $profileAvatar !== '' ? 'hidden' : '' ?>"></i>
        </div>
        <!-- Camera badge button for avatar -->
        <label
          for="avatar-upload"
          class="profile-avatar-badge"
          style="position: absolute !important; bottom: 0 !important; right: 0 !important; width: 28px !important; height: 28px !important; border-radius: 50% !important; background-color: #182332 !important; border: 2px solid #0d1622 !important; display: flex !important; align-items: center !important; justify-content: center !important; color: #fff !important; cursor: pointer !important; z-index: 25 !important;"
          title="Upload foto profil dari file kamu"
        >
          <i class="ph ph-camera text-xs"></i>
          <input type="file" id="avatar-upload" class="hidden" accept="image/*" />
        </label>
      </div>

      <!-- Name & Location Info -->
      <div>
        <h1 id="profile-display-name" class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight font-heading leading-tight drop-shadow-md">
          <?= htmlspecialchars($profileName, ENT_QUOTES, 'UTF-8') ?>
        </h1>
        <div class="flex items-center gap-1.5 text-xs text-muted font-medium mt-1">
          <i class="ph-fill ph-map-pin text-red text-xs"></i>
          <span id="profile-display-location"><?= htmlspecialchars($profileCity, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
      </div>
    </div>
  </div>

  <form id="profile-form" class="flex flex-col gap-5">
    <!-- 2. Edit Profil Card (Nama, Email, Lokasi, No HP) -->
    <div class="rounded-xl border border-border bg-card p-5 sm:p-6 flex flex-col gap-4 shadow-sm">
      <h2 class="text-[14px] font-bold text-white tracking-wide font-heading">Edit Profil</h2>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <!-- Field: Nama -->
        <div class="flex flex-col gap-1.5">
          <label class="text-[11px] font-medium text-muted">Nama</label>
          <div class="relative flex items-center">
            <input
              type="text"
              id="input-nama"
              name="nama"
              value="<?= htmlspecialchars($profileName, ENT_QUOTES, 'UTF-8') ?>"
              class="w-full h-11 rounded-md border border-border bg-card-alt px-3.5 pr-10 text-[13px] text-white outline-none transition-colors focus:border-muted placeholder:text-muted"
             maxlength="50"/>
            <button
              type="button"
              onclick="document.getElementById('input-nama').focus();"
              class="absolute right-3 text-muted hover:text-white transition-colors cursor-pointer"
              title="Edit Nama"
            >
              <i class="ph ph-pencil-simple text-sm"></i>
            </button>
          </div>
        </div>

        <!-- Field: Email -->
        <div class="flex flex-col gap-1.5">
          <label class="text-[11px] font-medium text-muted">Email</label>
          <div class="relative flex items-center">
            <input
              type="email"
              id="input-email"
              name="email"
              value="<?= htmlspecialchars($profileEmail, ENT_QUOTES, 'UTF-8') ?>"
              placeholder="nama@email.com"
              class="w-full h-11 rounded-md border border-border bg-card-alt px-3.5 pr-10 text-[13px] text-white outline-none transition-colors focus:border-muted placeholder:text-muted"
             maxlength="254"/>
            <button
              type="button"
              onclick="document.getElementById('input-email').focus();"
              class="absolute right-3 text-muted hover:text-white transition-colors cursor-pointer"
              title="Edit Email"
            >
              <i class="ph ph-pencil-simple text-sm"></i>
            </button>
          </div>
        </div>

        <!-- Field: Lokasi -->
        <div class="flex flex-col gap-1.5">
          <label class="text-[11px] font-medium text-muted">Lokasi</label>
          <div class="relative flex items-center">
            <input
              type="text"
              id="input-lokasi"
              name="lokasi"
              value="<?= htmlspecialchars($profileCity, ENT_QUOTES, 'UTF-8') ?>"
              class="w-full h-11 rounded-md border border-border bg-card-alt px-3.5 pr-10 text-[13px] text-white outline-none transition-colors focus:border-muted placeholder:text-muted"
             maxlength="60"/>
            <button
              type="button"
              onclick="document.getElementById('input-lokasi').focus();"
              class="absolute right-3 text-muted hover:text-white transition-colors cursor-pointer"
              title="Edit Lokasi"
            >
              <i class="ph ph-pencil-simple text-sm"></i>
            </button>
          </div>
          <p class="text-[10.5px] text-red/80 font-medium tracking-wide mt-0.5">*Awas No HP Dipake Judol Developer</p>
        </div>

        <!-- Field: No HP -->
        <div class="flex flex-col gap-1.5">
          <label class="text-[11px] font-medium text-muted">No HP</label>
          <div class="relative flex items-center">
            <input
              type="text"
              id="input-nohp"
              name="no_hp"
              value="<?= htmlspecialchars($profilePhone, ENT_QUOTES, 'UTF-8') ?>"
              placeholder="08123456789"
              class="w-full h-11 rounded-md border border-border bg-card-alt px-3.5 pr-10 text-[13px] text-white outline-none transition-colors focus:border-muted placeholder:text-muted"
             maxlength="16"/>
            <button
              type="button"
              onclick="document.getElementById('input-nohp').focus();"
              class="absolute right-3 text-muted hover:text-white transition-colors cursor-pointer"
              title="Edit No HP"
            >
              <i class="ph ph-pencil-simple text-sm"></i>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- 3. Deskripsi Profil Card (Sesuai Mockup & Icon Minat Kuesioner) -->
    <div class="rounded-xl border border-border bg-card p-5 sm:p-6 flex flex-col gap-4 shadow-sm">
      <h2 class="text-[14px] font-bold text-white tracking-wide font-heading">Deskripsi profil</h2>

      <div class="flex flex-col gap-1.5">
        <label class="text-[11px] font-medium text-muted">Deskripsi</label>
        <div class="relative flex items-center">
          <textarea
            id="input-bio"
            name="bio"
            rows="4"
            maxlength="100"
            placeholder="Tuliskan deskripsi profil atau gaya bermain kamu..."
            class="w-full rounded-md border border-border bg-card-alt p-4 text-[13px] text-white outline-none transition-colors focus:border-muted resize-none placeholder:text-muted"
          ><?= htmlspecialchars($profileBio, ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>
      </div>

      <!-- Icon-icon Minat Sesuai Hasil Kuesioner -->
      <div class="flex flex-col gap-2.5 pt-3 border-t border-border/50">
        <div class="flex items-center justify-between mt-2">
          <span class="text-[11px] font-semibold text-muted uppercase tracking-wider flex items-center gap-1.5">
            <i class="ph-fill ph-game-controller text-red text-sm"></i>
            <span>Minat Game & Olahraga</span>
          </span>
          <a
            href="<?= $basePath ?>pages/kuesioner.php?step=2"
            class="inline-flex items-center gap-1 text-[11px] font-semibold text-red hover:underline cursor-pointer"
            title="Ubah pilihan game dan olahraga kamu di kuesioner"
          >
            <i class="ph-bold ph-sliders-horizontal"></i>
            <span>Ubah di Kuesioner</span>
          </a>
        </div>

        <!-- Dynamic Interest Badges -->
        <div id="profile-interest-badges" class="flex flex-wrap gap-2.5 pt-1.5" style="margin-top: 4px;">
          <!-- Loaded dynamically by halaman_profil.js based on mabar_pref_games -->
        </div>
      </div>
    </div>

    <!-- 4. Action Buttons (Log Out & Save/Cancel) -->
    <div class="flex items-center justify-between pt-1 pb-6">
      <!-- Log Out / Masuk Button -->
      <?php if ($profileLoggedIn): ?>
      <a
        href="<?= $basePath ?>api/auth/logout.php?redirect=1"
        data-logout-confirm
        class="btn-profile-logout hover-fill-esports"
      >
        Log Out
      </a>
      <?php else: ?>
      <a
        href="<?= $basePath ?>pages/auth.php"
        class="btn-profile-logout hover-fill-esports"
      >
        Masuk Akun
      </a>
      <?php endif; ?>

      <!-- Right Buttons: Batal & Simpan Perubahan -->
      <div class="flex items-center gap-3">
        <button
          type="button"
          onclick="window.history.back();"
          class="btn-profile-cancel"
        >
          Batal
        </button>
        <button
          type="submit"
          id="btn-save-profile"
          class="btn-profile-save"
        >
          Simpan Perubahan
        </button>
      </div>
    </div>
  </form>
  </div>

  <!-- TAB SETTINGS: PENGATURAN AKUN & PREFERENSI -->
  <div id="profile-settings-panel" class="<?= $profileTab === 'settings' ? '' : 'hidden' ?> flex flex-col gap-5 pb-6">
    <!-- Card 1: Preferensi Game & Kategori -->
    <div class="rounded-xl border border-border bg-card p-5 sm:p-6 flex flex-col gap-4 shadow-sm">
      <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border/60 pb-3">
        <div>
          <h2 class="text-[14px] font-bold text-white tracking-wide font-heading flex items-center gap-2">
            <i class="ph-bold ph-sliders-horizontal text-red"></i>
            <span>Preferensi Game &amp; Olahraga</span>
          </h2>
          <p class="text-xs text-muted mt-0.5">Kelola kategori serta daftar game Esports dan Olahraga Fisik yang kamu mainkan.</p>
        </div>
        <a
          href="<?= $basePath ?>pages/kuesioner.php?step=2"
          class="inline-flex items-center gap-1.5 h-9 px-4 rounded-md border border-red bg-red/10 text-red hover:bg-red hover:text-white text-xs font-bold transition-all"
        >
          <i class="ph-bold ph-pencil-simple"></i>
          <span>Ubah Game &amp; Olahraga</span>
        </a>
      </div>

      <div class="flex flex-wrap items-center gap-3 text-xs">
        <span class="text-muted">Kategori aktif:</span>
        <span class="px-2.5 py-1 rounded bg-card-alt border border-border text-white font-semibold uppercase text-[11px]">
          <?= htmlspecialchars($profileLoggedIn ? ($profileUser['pref_category'] ?: 'Keduanya') : 'Mode Tamu', ENT_QUOTES, 'UTF-8') ?>
        </span>
      </div>
    </div>

    <!-- Card 2: Keamanan Kata Sandi -->
    <div class="rounded-xl border border-border bg-card p-5 sm:p-6 flex flex-col gap-4 shadow-sm">
      <div class="border-b border-border/60 pb-3">
        <h2 class="text-[14px] font-bold text-white tracking-wide font-heading flex items-center gap-2">
          <i class="ph-bold ph-lock-key text-red"></i>
          <span>Keamanan &amp; Kata Sandi</span>
        </h2>
        <p class="text-xs text-muted mt-0.5">Perbarui kata sandi akun Anda secara berkala untuk menjaga keamanan profil.</p>
      </div>

      <?php if ($profileLoggedIn): ?>
      <form id="settings-password-form" class="grid grid-cols-1 md:grid-cols-3 gap-4" onsubmit="window.handleChangePassword && window.handleChangePassword(event)">
        <div class="flex flex-col gap-1.5">
          <label for="setting-old-pass" class="text-[11px] font-medium text-muted">Kata Sandi Saat Ini</label>
          <input type="password" id="setting-old-pass" required maxlength="128" placeholder="Masukkan sandi lama" class="w-full h-11 rounded-md border border-border bg-card-alt px-3.5 text-[13px] text-white outline-none focus:border-red" />
        </div>
        <div class="flex flex-col gap-1.5">
          <label for="setting-new-pass" class="text-[11px] font-medium text-muted">Kata Sandi Baru</label>
          <input type="password" id="setting-new-pass" required minlength="6" maxlength="128" placeholder="Min. 6 karakter" class="w-full h-11 rounded-md border border-border bg-card-alt px-3.5 text-[13px] text-white outline-none focus:border-red" />
        </div>
        <div class="flex flex-col gap-1.5">
          <label for="setting-confirm-pass" class="text-[11px] font-medium text-muted">Ulangi Sandi Baru</label>
          <input type="password" id="setting-confirm-pass" required minlength="6" maxlength="128" placeholder="Ulangi sandi baru" class="w-full h-11 rounded-md border border-border bg-card-alt px-3.5 text-[13px] text-white outline-none focus:border-red" />
        </div>
        <div class="md:col-span-3 flex justify-end pt-1">
          <button type="submit" id="btn-save-password" class="btn-profile-save cursor-pointer">
            Simpan Kata Sandi Baru
          </button>
        </div>
      </form>
      <?php else: ?>
      <p class="text-xs text-muted">Silakan masuk ke akun Anda terlebih dahulu untuk mengganti kata sandi.</p>
      <?php endif; ?>
    </div>
  </div>

</main>

<!-- Skrip Interaktif Halaman Profil -->
<script src="<?= $basePath ?>asset/js/halaman_profil.js?v=<?= filemtime(__DIR__ . '/../../asset/js/halaman_profil.js') ?>"></script>
