<?php
$pageTitle  = 'Detail Turnamen';
$basePath   = '../../';
$activePage = 'tournaments';
require_once __DIR__ . '/../../include/header.php';
require_once __DIR__ . '/../../config/turnamen_helpers.php';

$trnKey   = isset($_GET['id']) ? trim((string) $_GET['id']) : '';
$pdo      = tryGetDB();
$turnamen = null;

if ($pdo instanceof PDO) {
    if ($trnKey !== '') {
        $turnamen = turnamenFindByKey($pdo, $trnKey);
    } else {
        $firstSlug = $pdo->query('SELECT slug FROM tournaments ORDER BY is_featured DESC, created_at DESC LIMIT 1')->fetchColumn();
        if ($firstSlug) {
            $turnamen = turnamenFindByKey($pdo, (string) $firstSlug);
        }
    }
}

if (!$turnamen) {
    ?>
    <div class="flex flex-1 overflow-hidden w-full max-w-[1600px] mx-auto px-4 lg:px-8 gap-6 items-start mt-8">
      <main class="flex-1 min-w-0 overflow-y-auto hide-scrollbar flex flex-col items-center justify-center mt-6 py-12 px-4">
        <div class="max-w-md w-full rounded-xl border border-border bg-card p-8 text-center shadow-xl">
          <div class="mx-auto mb-4 h-16 w-16 rounded-full bg-card-alt border border-border flex items-center justify-center text-3xl text-muted">
            <i class="ph ph-trophy"></i>
          </div>
          <h1 class="text-xl font-bold text-white mb-2">Turnamen Tidak Ditemukan</h1>
          <p class="text-xs text-muted leading-relaxed mb-6">
            Turnamen yang Anda cari mungkin sudah dibatalkan oleh penyelenggara atau tautannya tidak valid.
          </p>
          <a href="index.php" class="inline-flex items-center gap-2 px-5 h-10 rounded-md bg-red hover:bg-red-bright text-white text-xs font-bold transition-colors">
            <i class="ph-bold ph-arrow-left"></i>
            <span>Kembali ke Daftar Turnamen</span>
          </a>
        </div>
      </main>
      <?php require __DIR__ . '/../../pages/chat.php'; ?>
    </div>
    <?php
    require __DIR__ . '/../../include/footer.php';
    return;
}

$allTeams      = turnamenFetchTeams($pdo, (int) $turnamen['db_id']);
$currentUserId = currentUserId();

$myTeam        = null;
$verifiedTeams = [];
$pendingTeams  = [];

foreach ($allTeams as $tm) {
    if ($currentUserId !== null && $tm['user_id'] !== null && (int) $tm['user_id'] === $currentUserId) {
        $myTeam = $tm;
    }
    if ($tm['status'] === 'verified') {
        $verifiedTeams[] = $tm;
    } elseif ($tm['status'] === 'pending') {
        $pendingTeams[] = $tm;
    }
}

$isHost      = ($currentUserId !== null && $turnamen['creator_user_id'] !== null && $currentUserId === (int) $turnamen['creator_user_id']);
$isMember    = (!$isHost && $myTeam !== null);
$isVisitor   = !$isHost && !$isMember;
$canRegister = !empty($turnamen['can_register']);
$rosterSize  = max(1, (int) ($turnamen['roster_size'] ?? 5));
$activeRole  = $isHost ? 'host' : ($isMember ? 'member' : 'visitor');

$rosterTeams = $verifiedTeams;
if ($myTeam !== null && $myTeam['status'] === 'pending') {
    array_unshift($rosterTeams, $myTeam);
} elseif ($myTeam !== null) {
    usort($rosterTeams, fn($a, $b) => ((int)($b['id'] === $myTeam['id'])) - ((int)($a['id'] === $myTeam['id'])));
}

$isOlahraga = ($turnamen['kategori'] ?? '') === 'olahraga';
$themeColor = $isOlahraga ? '#19d66b' : '#ef233c';
$themeGlow  = $isOlahraga ? 'rgba(25, 214, 107, 0.15)' : 'rgba(239, 35, 60, 0.15)';

$posterRelative = ($turnamen['poster_path'] ?? '') !== '' ? $turnamen['poster_path'] : $turnamen['gameIcon'];
$posterSrc      = htmlspecialchars(resolveMediaUrl($posterRelative, $basePath), ENT_QUOTES, 'UTF-8');
?>
<?php
  $rawMaxTeams = (int) ($turnamen['max_teams'] ?? 16);
  $defaultBracketCount = $rawMaxTeams <= 4 ? 4 : ($rawMaxTeams <= 8 ? 8 : 16);
  $savedBracketCount = is_array($turnamen['bracket'] ?? null) ? (int) ($turnamen['bracket']['teamCount'] ?? 0) : 0;
  $initialBracketCount = in_array($savedBracketCount, [4, 8, 16], true) ? $savedBracketCount : $defaultBracketCount;
?>
<script>
  window.MABAR_TOURNAMENT_DATA = <?= json_encode([
      'slug'      => $turnamen['slug'],
      'isHost'    => $isHost,
      'isMember'  => $isMember,
      'maxTeams'  => $rawMaxTeams,
      'teamNames' => array_values(array_map(fn($t) => $t['nama'], $verifiedTeams)),
      'bracket'   => $turnamen['bracket'],
      'formatLabel' => $turnamen['format'] ?? 'Best of 3 (BO3)',
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
</script>

<div class="flex flex-1 overflow-hidden w-full max-w-[1600px] mx-auto px-4 lg:px-8 gap-6" id="tournament-detail-page" data-user-role="<?= htmlspecialchars($activeRole) ?>" data-kategori="<?= htmlspecialchars($turnamen['kategori'] ?? 'esports') ?>">
  
  <main class="flex-1 min-w-0 overflow-y-auto hide-scrollbar flex flex-col gap-6 py-6">
    
    <!-- Top Bar: Navigasi Kembali -->
    <div class="flex items-center justify-between gap-4 shrink-0">
      <a href="index.php" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-border bg-card hover:bg-card-alt text-muted hover:text-white text-xs font-semibold transition-all group shadow-sm">
        <i class="ph-bold ph-arrow-left text-sm transition-transform group-hover:-translate-x-1"></i>
        <span>Kembali ke Turnamen</span>
      </a>
    </div>

    <!-- Match Header Card (Menampilkan Poster & Detail Turnamen) -->
    <article
      class="relative shrink-0 overflow-hidden rounded-xl border p-6 shadow-xl"
      style="background-color: #0d1622; border-color: <?= $themeColor ?>; box-shadow: 0 4px 24px <?= $themeGlow ?>;"
    >
      <!-- Background Watermark -->
      <div style="position: absolute; right: 140px; top: 50%; transform: translateY(-50%); opacity: 0.08; pointer-events-none; user-select: none; z-index: 0;" class="hidden sm:block">
        <img src="<?= $basePath ?>asset/icon/Logo1.svg" alt="Mabar Lokal Watermark" style="width: 160px; height: 160px; object-fit: contain; display: block;" />
      </div>

      <!-- Content Row -->
      <div class="relative flex flex-col sm:flex-row items-start sm:items-center justify-between gap-5 w-full z-10">
        
        <!-- Left: Tampilan Poster / Banner Turnamen + Info -->
        <div class="flex items-center gap-5 min-w-0 flex-1">
          
          <!-- Poster Thumbnail Frame (Klik untuk Lightbox Penuh) -->
          <div
            id="detail-trn-poster-box"
            class="relative shrink-0 rounded-xl overflow-hidden border border-border group cursor-pointer shadow-lg"
            style="width: 130px; height: 95px; background-color: #080f18; border-color: <?= $themeColor ?>;"
            onclick="bukaModalPoster()"
            title="Klik untuk melihat poster penuh"
          >
            <img
              id="detail-trn-poster-img"
              src="<?= $posterSrc ?>"
              alt="Poster <?= htmlspecialchars($turnamen['judul']) ?>"
              class="poster-thumb-img"
            />
            <div class="poster-thumb-overlay">
              <i class="ph-bold ph-arrows-out-simple"></i>
              <span>Poster</span>
            </div>
            <div class="poster-thumb-badge">
              <i class="ph-fill ph-image"></i> Poster
            </div>
          </div>

          <div class="min-w-0 flex-1">
            <!-- Kategori Chip & Format -->
            <div class="flex items-center gap-2 mb-1.5 flex-wrap">
              <span
                class="rounded px-2 py-0.5 text-[9px] font-extrabold tracking-widest uppercase shadow-sm text-white"
                style="background-color: <?= $themeColor ?>;"
              >
                <?= $isOlahraga ? 'Olahraga' : 'Esports' ?>
              </span>
              <span class="text-[12px] font-semibold text-muted tracking-wide">
                <?= htmlspecialchars($turnamen['game']) ?>
              </span>
              <span class="text-muted text-[11px]">•</span>
              <span class="text-[11px] font-semibold text-white/80" id="header-trn-format">
                <?= htmlspecialchars($turnamen['format'] ?? 'BO3 Single Elimination') ?>
              </span>

              <?php if ($isHost): ?>
              <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold text-amber-300 bg-amber-500/15 border border-amber-500/30">
                <i class="ph-fill ph-crown"></i> Penyelenggara
              </span>
              <?php elseif ($isMember): ?>
              <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold text-emerald-400 bg-emerald-500/15 border border-emerald-500/30">
                <i class="ph-fill ph-check-circle"></i> Tim Terdaftar
              </span>
              <?php endif; ?>
            </div>

            <!-- Judul Turnamen -->
            <h1 id="header-trn-title" class="text-xl sm:text-[24px] font-bold tracking-tight text-white leading-tight truncate">
              <?= htmlspecialchars($turnamen['judul']) ?>
            </h1>

            <!-- Meta: Penyelenggara, Lokasi, Tanggal -->
            <div class="flex items-center gap-3 text-xs text-muted font-medium mt-1 mb-1 flex-wrap">
              <span class="flex items-center gap-1.5">
                <i class="ph-bold ph-shield-check text-sm" style="color: <?= $themeColor ?>;"></i>
                <span>Penyelenggara: <strong class="text-white font-medium"><?= htmlspecialchars($turnamen['penyelenggara'] ?? 'Mabar Lokal Official') ?></strong></span>
              </span>
              <span>•</span>
              <span class="flex items-center gap-1.5">
                <i class="ph-bold ph-map-pin text-sm" style="color: <?= $themeColor ?>;"></i>
                <span id="header-trn-lokasi"><?= htmlspecialchars($turnamen['kota']) ?> • <?= htmlspecialchars($turnamen['lokasi'] ?? 'Arena Komunitas') ?></span>
              </span>
              <span>•</span>
              <span class="flex items-center gap-1.5 text-white/90">
                <i class="ph-bold ph-calendar text-sm" style="color: <?= $themeColor ?>;"></i>
                <span id="header-trn-tanggal"><?= htmlspecialchars($turnamen['tanggal']) ?></span>
              </span>
            </div>
          </div>
        </div>

        <!-- Right: Prize Pool, Slot & Button Konsisten -->
        <div class="flex flex-col items-center sm:items-end justify-center shrink-0 sm:pl-6 border-t sm:border-t-0 sm:border-l border-border/50 pt-4 sm:pt-0 self-center">
          <div class="text-[10px] text-muted uppercase font-bold tracking-widest mb-0.5">TOTAL HADIAH</div>
          <div id="header-trn-prize" class="text-[26px] sm:text-[30px] font-bold leading-none text-[#F9A826] mb-1.5">
            <?= htmlspecialchars($turnamen['prize']) ?>
          </div>
          <div class="text-xs text-muted mb-3 flex items-center gap-1.5">
            <i class="ph ph-users text-sm"></i>
            <span>Slot: <strong id="detail-trn-slot-value" class="text-white"><?= htmlspecialchars($turnamen['tim']) ?></strong></span>
          </div>

          <!-- Tombol Aksi Otomatis Sesuai Peran -->
          <div class="flex flex-wrap items-center justify-center sm:justify-end gap-2">
            <?php if (!$isHost && !empty($turnamen['creator_user_id'])): ?>
              <button
                type="button"
                onclick="window.MabarChat && window.MabarChat.openWith('<?= addslashes($turnamen['creator_name']) ?>', 'Penyelenggara <?= addslashes($turnamen['judul']) ?>', <?= (int) $turnamen['creator_user_id'] ?>)"
                class="btn-trn-action inline-flex items-center justify-center h-10 px-4 rounded-md border border-border bg-card-alt text-white hover:border-red hover:text-red text-[12px] font-semibold leading-none transition-all active:scale-95 cursor-pointer gap-1.5"
                title="Hubungi penyelenggara turnamen melalui chat"
              >
                <i class="ph-bold ph-chat-circle-dots"></i>
                <span>Chat Penyelenggara</span>
              </button>
            <?php endif; ?>

            <?php if ($isHost): ?>
              <div class="flex items-center gap-2">
                <button
                  type="button"
                  onclick="switchDetailTab('pengaturan')"
                  class="btn-trn-action inline-flex items-center justify-center h-10 px-5 rounded-md border border-red text-red bg-red/10 text-[13px] font-bold tracking-wide leading-none transition-all active:scale-95 hover:bg-red hover:text-white hover:shadow-[0_0_16px_rgba(239,35,60,0.35)] text-center cursor-pointer gap-2"
                >
                  <i class="ph-bold ph-note-pencil"></i>
                  <span>Edit Turnamen</span>
                </button>
                <button
                  type="button"
                  onclick="batalTurnamenHost()"
                  class="btn-trn-action inline-flex items-center justify-center h-10 px-3.5 rounded-md border border-border bg-card-alt text-muted hover:border-red hover:text-red text-xs font-semibold leading-none transition-all cursor-pointer"
                  title="Batalkan turnamen ini"
                >
                  <i class="ph-bold ph-trash"></i>
                </button>
              </div>
            <?php elseif ($isMember): ?>
              <!-- Member registered -->
            <?php elseif ($canRegister): ?>
              <button
                type="button"
                onclick="switchDetailTab('daftar')"
                class="btn-trn-action <?= $isOlahraga ? 'btn-trn-olahraga' : 'btn-trn-esports' ?> inline-flex items-center justify-center h-10 px-6 rounded-md text-[13px] font-bold tracking-wide leading-none transition-all active:scale-95 text-center cursor-pointer gap-2"
              >
                <i class="ph-bold ph-ticket text-base"></i>
                <span>Daftar Tim Sekarang</span>
              </button>
            <?php else: ?>
              <span class="inline-flex items-center justify-center h-10 px-4 rounded-md border border-border bg-card-alt text-muted text-xs font-semibold gap-1.5">
                <i class="ph-bold ph-lock-simple"></i>
                <span>Pendaftaran Ditutup</span>
              </span>
            <?php endif; ?>
          </div>
        </div>

      </div>
    </article>

    <!-- Navigation Tabs Otomatis Sesuai Peran Pengguna -->
    <div class="relative z-10 flex shrink-0 gap-6 border-b border-border text-[13px] font-medium text-muted overflow-x-auto hide-scrollbar">
      <button
        type="button"
        id="tab-btn-bracket"
        class="trn-nav-tab active border-b-[3px] border-red text-white py-2 px-1 font-semibold whitespace-nowrap cursor-pointer flex items-center gap-2"
        onclick="switchDetailTab('bracket')"
      >
        <i class="ph-bold ph-tree-structure text-base"></i>
        <span>Bagan Pertandingan (Bracket)</span>
      </button>

      <?php if ($isHost): ?>
        <!-- Tab Khusus Host: Kelola Pendaftar & Pengaturan / Edit Informasi & Hadiah -->
        <button
          type="button"
          id="tab-btn-pendaftar"
          class="trn-nav-tab trn-pendaftar-tab border-b-[3px] border-transparent text-muted py-2 px-1 hover:text-white hover:border-muted transition-colors whitespace-nowrap cursor-pointer flex items-center gap-2"
          onclick="switchDetailTab('pendaftar')"
        >
          <i class="ph-bold ph-shield-check text-base"></i>
          <span>Kelola Pendaftar</span>
          <span id="badge-pending-count" class="trn-pending-count-badge px-1.5 py-0.2 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-400 border border-amber-500/30"><?= count($pendingTeams) ?></span>
        </button>

        <button
          type="button"
          id="tab-btn-teams"
          class="trn-nav-tab border-b-[3px] border-transparent text-muted py-2 px-1 hover:text-white hover:border-muted transition-colors whitespace-nowrap cursor-pointer flex items-center gap-2"
          onclick="switchDetailTab('teams')"
        >
          <i class="ph-bold ph-users text-base"></i>
          <span>Tim Peserta (Roster)</span>
        </button>

        <button
          type="button"
          id="tab-btn-pengaturan"
          class="trn-nav-tab border-b-[3px] border-transparent text-muted py-2 px-1 hover:text-white hover:border-muted transition-colors whitespace-nowrap cursor-pointer flex items-center gap-2"
          onclick="switchDetailTab('pengaturan')"
        >
          <i class="ph-bold ph-note-pencil text-base text-red"></i>
          <span>Pengaturan & Edit Turnamen</span>
        </button>

      <?php else: ?>
        <!-- Tab untuk Member & Visitor -->
        <button
          type="button"
          id="tab-btn-info"
          class="trn-nav-tab border-b-[3px] border-transparent text-muted py-2 px-1 hover:text-white hover:border-muted transition-colors whitespace-nowrap cursor-pointer flex items-center gap-2"
          onclick="switchDetailTab('info')"
        >
          <i class="ph-bold ph-info text-base"></i>
          <span>Informasi & Hadiah</span>
        </button>

        <button
          type="button"
          id="tab-btn-teams"
          class="trn-nav-tab border-b-[3px] border-transparent text-muted py-2 px-1 hover:text-white hover:border-muted transition-colors whitespace-nowrap cursor-pointer flex items-center gap-2"
          onclick="switchDetailTab('teams')"
        >
          <i class="ph-bold ph-users text-base"></i>
          <span>Tim Peserta (Roster)</span>
        </button>

        <button
          type="button"
          id="tab-btn-daftar"
          class="trn-nav-tab border-b-[3px] border-transparent text-muted py-2 px-1 hover:text-white hover:border-muted transition-colors whitespace-nowrap cursor-pointer flex items-center gap-2"
          onclick="switchDetailTab('daftar')"
        >
          <?php if ($isMember): ?>
            <i class="ph-bold ph-check-circle text-base"></i>
            <span>Status Pendaftaran</span>
          <?php else: ?>
            <i class="ph-bold ph-pencil-simple text-base"></i>
            <span>Formulir Pendaftaran</span>
          <?php endif; ?>
        </button>
      <?php endif; ?>
    </div>

    <!-- TAB 1: BAGAN PERTANDINGAN (CHALLONGE STYLE) -->
    <section id="view-tab-bracket" class="trn-tab-content flex flex-col gap-4">
      
      <!-- Generator Bar Bersih (Tanpa Badge Mode Penonton/Admin) -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 rounded-lg border border-border bg-card">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-lg flex items-center justify-center bg-red/10 border border-red/30 text-red text-xl shrink-0">
            <i class="ph-fill ph-tree-structure"></i>
          </div>
          <div>
            <h3 class="text-[14px] font-bold text-white leading-tight">Bagan Sistem Gugur</h3>
            <p class="text-[11.5px] text-muted mt-0.5">
              <?php if ($isHost): ?>
                Klik baris tim pada bagan untuk menentukan pemenang yang lolos ke babak selanjutnya.
              <?php else: ?>
                Bagan turnamen resmi diatur dan diperbarui oleh panitia penyelenggara.
              <?php endif; ?>
            </p>
          </div>
        </div>

        <div class="bracket-controls <?= $isHost ? 'bracket-controls-host' : '' ?> flex items-center gap-3 flex-wrap">
          <div class="bracket-capacity-filter flex items-center gap-2">
            <span class="text-xs text-muted font-medium">Kapasitas:</span>
            <select
              id="bracket-team-count-select"
              class="h-9 rounded-md border border-border bg-card-alt px-3 text-xs font-semibold text-white outline-none focus:border-red cursor-pointer"
              onchange="regenerateBracket(parseInt(this.value, 10))"
              <?= $isHost ? '' : 'disabled title="Hanya host yang dapat mengubah struktur bagan"' ?>
            >
              <option value="4" <?= $initialBracketCount === 4 ? 'selected' : '' ?>>4 Tim (Semifinal)</option>
              <option value="8" <?= $initialBracketCount === 8 ? 'selected' : '' ?>>8 Tim (Perempat Final)</option>
              <option value="16" <?= $initialBracketCount === 16 ? 'selected' : '' ?>>16 Tim (Babak 16 Besar)</option>
            </select>
          </div>

          <?php if ($isHost): ?>
          <button
            type="button"
            onclick="shuffleBracketTeams()"
            class="bracket-control-button h-9 px-3.5 rounded-md border border-border bg-card-alt text-muted hover:text-white text-xs font-semibold transition-all inline-flex items-center gap-1.5 cursor-pointer"
            title="Acak posisi tim dalam bagan"
          >
            <i class="ph-bold ph-shuffle"></i>
            <span>Acak Tim</span>
          </button>

          <button
            type="button"
            onclick="resetBracketScores()"
            class="bracket-control-button h-9 px-3.5 rounded-md border border-border bg-card-alt text-muted hover:text-white text-xs font-semibold transition-all inline-flex items-center gap-1.5 cursor-pointer"
            title="Reset seluruh skor pertandingan"
          >
            <i class="ph-bold ph-arrows-counter-clockwise"></i>
            <span>Reset Skor</span>
          </button>
          <?php endif; ?>
        </div>
      </div>

      <!-- Challonge Interactive Bracket Board -->
      <div class="challonge-container shadow-xl">
        <div id="challonge-board" class="challonge-bracket-wrapper">
          <!-- Injected dynamically by turnamen.js -->
        </div>
      </div>
    </section>

    <!-- TAB 2 (MEMBER & VISITOR): INFORMASI & HADIAH + SHOWCASE POSTER -->
    <?php if (!$isHost): ?>
    <section id="view-tab-info" class="trn-tab-content hidden flex flex-col gap-5">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        
        <!-- Showcase Poster Resmi Turnamen -->
        <div class="p-5 rounded-lg border border-border bg-card flex flex-col gap-3 md:col-span-2">
          <div class="flex items-center justify-between border-b border-border/50 pb-3">
            <h3 class="text-[14px] font-bold text-white uppercase tracking-wider flex items-center gap-2">
              <i class="ph-bold ph-image text-red text-base"></i>
              <span>Poster Resmi Turnamen</span>
            </h3>
            <button
              type="button"
              onclick="bukaModalPoster()"
              class="inline-flex items-center gap-1.5 text-xs font-semibold text-red hover:underline cursor-pointer"
            >
              <i class="ph-bold ph-arrows-out-simple"></i>
              <span>Lihat Ukuran Penuh</span>
            </button>
          </div>
          
          <div class="w-full rounded-xl overflow-hidden bg-[#080f18] border border-border/50 relative flex items-center justify-center p-4 cursor-pointer group" onclick="bukaModalPoster()">
            <img
              id="full-poster-preview-img"
              src="<?= $posterSrc ?>"
              alt="Poster Resmi <?= htmlspecialchars($turnamen['judul']) ?>"
              class="poster-preview-img shadow-md transition-transform duration-300"
            />
          </div>
        </div>

        <!-- Format & Aturan Tanding -->
        <div class="p-5 rounded-lg border border-border bg-card flex flex-col gap-3">
          <h3 class="text-[14px] font-bold text-white uppercase tracking-wider flex items-center gap-2">
            <i class="ph-bold ph-game-controller text-red text-base"></i>
            <span>Format Pertandingan</span>
          </h3>
          <p class="text-[12.5px] text-muted leading-relaxed" id="info-tab-desc">
            <?= htmlspecialchars($turnamen['deskripsi'] ?? 'Turnamen resmi komunitas Mabar Lokal dengan bagan eliminasi single elimination standard.') ?>
          </p>
          <ul class="text-[12px] text-muted flex flex-col gap-2.5 mt-2 pt-3 border-t border-border/50">
           
            <li class="flex items-center gap-2">
              <i class="ph-bold ph-check text-emerald-400"></i>
              <span>Best of 1 (BO1)</span>
            </li>
            <li class="flex items-center gap-2">
              <i class="ph-bold ph-check text-emerald-400"></i>
              <span>Best of 3 (BO3)</span>
            </li>
            <li class="flex items-center gap-2">
              <i class="ph-bold ph-check text-emerald-400"></i>
              <span>Best of 5 (BO5)</span>
            </li>

          </ul>
        </div>

        <!-- Distribusi Hadiah (Prize Pool) -->
        <div class="rounded-xl border p-5 sm:p-6 flex flex-col gap-4 shadow-lg" style="background-color: #0d1622; border-color: #233142;">
          <div class="flex items-center justify-between pb-3 border-b" style="border-color: rgba(255, 255, 255, 0.08);">
            <h3 class="text-[14px] font-bold text-white uppercase tracking-wider flex items-center gap-2">
              <i class="ph-fill ph-trophy text-[#F9A826] text-lg"></i>
              <span>Distribusi Hadiah (Prize Pool)</span>
            </h3>
            <span class="text-xs font-bold text-[#F9A826] px-3 py-1 rounded-md" style="background: rgba(249, 168, 38, 0.12); border: 1px solid rgba(249, 168, 38, 0.3);">
              <?= htmlspecialchars($turnamen['prize']) ?>
            </span>
          </div>

          <div class="flex flex-col gap-3 mt-1">
            <!-- Rank 1: Gold Champion -->
            <div class="rounded-xl flex items-center justify-between gap-4 transition-all hover:translate-x-1" style="padding: 16px 20px; border: 1px solid rgba(249, 168, 38, 0.35); background: linear-gradient(90deg, rgba(249, 168, 38, 0.09) 0%, #0d1622 100%);">
              <div class="flex items-center gap-4 min-w-0">
                <div class="shrink-0 flex items-center justify-center font-black text-[15px] text-[#080f18] rounded-full shadow-md" style="width: 42px; height: 42px; min-width: 42px; min-height: 42px; background: linear-gradient(135deg, #FFE259 0%, #FFA751 100%);">
                  1
                </div>
                <div class="min-w-0">
                  <div class="text-[14px] font-bold text-white flex items-center gap-2">
                    <span>Juara 1 (Champion)</span>
                    <i class="ph-fill ph-crown text-amber-400 text-sm"></i>
                  </div>
                  <div class="text-[12px] text-muted truncate mt-0.5">Trophy Fisik Resmi + E-Certificate Juara</div>
                </div>
              </div>
              <div class="text-right shrink-0 pr-1">
                <div class="text-[15px] sm:text-[16px] font-black text-[#F9A826]" id="info-prize-j1"><?= htmlspecialchars($turnamen['distribusi']['Juara 1'] ?? '60% Total Hadiah', ENT_QUOTES, 'UTF-8') ?></div>
              </div>
            </div>

            <!-- Rank 2: Silver Runner Up -->
            <div class="rounded-xl flex items-center justify-between gap-4 transition-all hover:translate-x-1" style="padding: 16px 20px; border: 1px solid rgba(148, 163, 184, 0.25); background: linear-gradient(90deg, rgba(148, 163, 184, 0.06) 0%, #0d1622 100%);">
              <div class="flex items-center gap-4 min-w-0">
                <div class="shrink-0 flex items-center justify-center font-black text-[15px] text-[#080f18] rounded-full shadow-md" style="width: 42px; height: 42px; min-width: 42px; min-height: 42px; background: linear-gradient(135deg, #F1F5F9 0%, #94A3B8 100%);">
                  2
                </div>
                <div class="min-w-0">
                  <div class="text-[14px] font-bold text-white flex items-center gap-2">
                    <span>Juara 2 (Runner Up)</span>
                    <i class="ph-fill ph-medal text-slate-300 text-sm"></i>
                  </div>
                  <div class="text-[12px] text-muted truncate mt-0.5">Medali Perak + E-Certificate</div>
                </div>
              </div>
              <div class="text-right shrink-0 pr-1">
                <div class="text-[15px] sm:text-[16px] font-bold text-slate-200" id="info-prize-j2"><?= htmlspecialchars($turnamen['distribusi']['Juara 2'] ?? '30% Total Hadiah', ENT_QUOTES, 'UTF-8') ?></div>
              </div>
            </div>

            <!-- Rank 3: Bronze 3rd Place -->
            <div class="rounded-xl flex items-center justify-between gap-4 transition-all hover:translate-x-1" style="padding: 16px 20px; border: 1px solid rgba(217, 119, 6, 0.3); background: linear-gradient(90deg, rgba(217, 119, 6, 0.06) 0%, #0d1622 100%);">
              <div class="flex items-center gap-4 min-w-0">
                <div class="shrink-0 flex items-center justify-center font-black text-[15px] text-white rounded-full shadow-md" style="width: 42px; height: 42px; min-width: 42px; min-height: 42px; background: linear-gradient(135deg, #D97706 0%, #78350F 100%);">
                  3
                </div>
                <div class="min-w-0">
                  <div class="text-[14px] font-bold text-white flex items-center gap-2">
                    <span>Juara 3</span>
                    <i class="ph-bold ph-medal text-amber-500 text-sm"></i>
                  </div>
                  <div class="text-[12px] text-muted truncate mt-0.5">E-Certificate Resmi</div>
                </div>
              </div>
              <div class="text-right shrink-0 pr-1">
                <div class="text-[15px] sm:text-[16px] font-bold text-amber-400" id="info-prize-j3"><?= htmlspecialchars($turnamen['distribusi']['Juara 3'] ?? '10% Total Hadiah', ENT_QUOTES, 'UTF-8') ?></div>
              </div>
            </div>
          </div>
        </div>

        <!-- Pedoman Fair Play -->
        <div class="p-5 rounded-lg border border-border bg-card flex flex-col gap-3 md:col-span-2">
          <h3 class="text-[14px] font-bold text-white uppercase tracking-wider flex items-center gap-2">
            <i class="ph-bold ph-shield-check text-[#ef233c] text-base"></i>
            <span>Pedoman Fair Play & Regulasi</span>
          </h3>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs text-muted">
            <div class="p-3 rounded-md bg-card-alt border border-border flex flex-col gap-1">
              <span class="text-white font-semibold flex items-center gap-1.5"><i class="ph-bold ph-clock text-amber-400"></i> Ketepatan Waktu</span>
              <span>Seluruh tim wajib hadir di room tanding 15 menit sebelum match dimulai. Toleransi keterlambatan 10 menit.</span>
            </div>
            <div class="p-3 rounded-md bg-card-alt border border-border flex flex-col gap-1">
              <span class="text-white font-semibold flex items-center gap-1.5"><i class="ph-bold ph-prohibit text-red"></i> Anti-Cheat & No Toxic</span>
              <span>Dilarang keras memakai script atau cheat engine. Segala bentuk kecurangan berakibat diskualifikasi langsung.</span>
            </div>
            <div class="p-3 rounded-md bg-card-alt border border-border flex flex-col gap-1">
              <span class="text-white font-semibold flex items-center gap-1.5"><i class="ph-bold ph-broadcast text-emerald-400"></i> Wasit & Live Stream</span>
              <span>Setiap match dipandu wasit resmi. Livestreaming diperbolehkan dengan delay 90 detik.</span>
            </div>
          </div>
        </div>

      </div>
    </section>
    <?php endif; ?>

    <!-- TAB 3: TIM PESERTA (ROSTER) -->
    <section id="view-tab-teams" class="trn-tab-content hidden flex flex-col gap-4">
      <div class="flex items-center justify-between">
        <h3 class="text-[15px] font-bold text-white uppercase tracking-wide">
          Daftar Roster Tim Terdaftar
        </h3>
        <span class="text-xs text-muted">Kapasitas: <strong id="detail-trn-capacity-value" class="text-white"><?= htmlspecialchars($turnamen['tim'] ?? '10 / 16 Tim') ?></strong></span>
      </div>

      <div id="trn-team-cards-grid" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <?php if (empty($rosterTeams)): ?>
          <div class="trn-empty-card">
            <i class="ph ph-users-three text-3xl text-muted mb-2 block"></i>
            <h4 class="text-sm font-bold text-white mb-1">Belum Ada Tim Terverifikasi</h4>
            <p class="text-xs text-muted">Jadilah tim pertama yang mendaftar pada turnamen ini!</p>
          </div>
        <?php else: ?>
        <?php foreach ($rosterTeams as $team):
          $isUser    = ($myTeam !== null && (int) $team['id'] === (int) $myTeam['id']);
          $isPending = ($team['status'] === 'pending');
          $cardBg    = $isUser
            ? 'background: linear-gradient(180deg, #0e1e17 0%, #08120d 100%); border: 1px solid rgba(25, 214, 107, 0.45); box-shadow: 0 4px 24px rgba(25, 214, 107, 0.12);'
            : 'background: linear-gradient(180deg, #0d1622 0%, #091018 100%); border: 1px solid #222f3e;';
          $capAvatar = resolveMediaUrl($team['captain_avatar'] ?? '', $basePath);
        ?>
        <div class="trn-team-card rounded-xl p-5 flex flex-col justify-between gap-4 transition-all duration-200 hover:-translate-y-1 hover:shadow-xl" style="<?= $cardBg ?>">
          <div class="flex flex-col gap-3.5">
            <div class="flex items-start justify-between gap-3">
              <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                  <h4 class="text-[17px] font-extrabold text-white tracking-tight truncate leading-tight"><?= htmlspecialchars($team['nama'], ENT_QUOTES, 'UTF-8') ?></h4>
                  <?php if (!$isPending): ?>
                  <i class="ph-fill ph-seal-check tournament-verification-icon text-base" title="Tim Resmi Terverifikasi"></i>
                  <?php endif; ?>
                </div>
                <div class="flex items-center gap-2 text-[12px] text-muted font-medium mt-1">
                  <span class="flex items-center gap-1">
                    <i class="ph-bold ph-map-pin text-red text-xs"></i>
                    <span><?= htmlspecialchars($team['kota'], ENT_QUOTES, 'UTF-8') ?></span>
                  </span>
                  <span class="text-white/20">&bull;</span>
                  <?php if ($isPending): ?>
                  <span class="tournament-verification-pending font-semibold flex items-center gap-1 text-[11px]">
                    <span class="tournament-verification-dot w-1.5 h-1.5 rounded-full"></span>
                    Menunggu Verifikasi
                  </span>
                  <?php else: ?>
                  <span class="tournament-verification-verified font-semibold flex items-center gap-1 text-[11px]">
                    <span class="tournament-verification-dot w-1.5 h-1.5 rounded-full"></span>
                    Terverifikasi
                  </span>
                  <?php endif; ?>
                </div>
              </div>

              <div class="flex flex-col items-end gap-1.5 shrink-0">
                <?php if ($isUser): ?>
                <span class="px-2 py-1 rounded text-[10px] font-black uppercase tracking-wider shadow-sm" style="background-color: #19d66b; color: #06160d;">
                  Tim Kamu
                </span>
                <?php endif; ?>
                <span class="px-2.5 py-1 rounded-md text-[11px] font-bold text-slate-300 shadow-sm px-2" style="background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1);">
                  <?= htmlspecialchars($team['seed'], ENT_QUOTES, 'UTF-8') ?>
                </span>
              </div>
            </div>

            <div class="flex items-center justify-between px-3.5 py-2.5 rounded-lg border transition-all cursor-pointer hover:border-amber-400/60 group"
                 style="background: rgba(245, 158, 11, 0.06); border: 1px solid rgba(245, 158, 11, 0.22);"
                 onclick="window.bukaProfilPemainTurnamen && window.bukaProfilPemainTurnamen('<?= addslashes($team['kapten']) ?>', 'Kapten Tim', true, '<?= addslashes($team['nama']) ?>', '<?= addslashes($team['kota']) ?>', <?= $isUser ? 'true' : 'false' ?>, '<?= addslashes($team['captain_avatar'] ?? '') ?>', <?= (int) ($team['user_id'] ?? 0) ?>, '<?= htmlspecialchars(addslashes($team['captain_banner'] ?? ''), ENT_QUOTES, 'UTF-8') ?>')"
                 title="Klik untuk melihat profil Kapten Tim">
              <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-7 h-7 rounded-full overflow-hidden flex items-center justify-center shrink-0 shadow-sm <?= $isUser ? 'lobby-self-avatar' : '' ?>" style="background: rgba(245, 158, 11, 0.2); color: #fbbf24;">
                  <?php if ($capAvatar !== ''): ?>
                    <img src="<?= htmlspecialchars($capAvatar, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($team['kapten'], ENT_QUOTES, 'UTF-8') ?>" class="w-full h-full object-cover" onerror="this.hidden = true; this.nextElementSibling.hidden = false;" />
                    <i class="ph-fill ph-user text-sm" style="color: #9ba5b4;" aria-hidden="true" hidden></i>
                  <?php else: ?>
                    <i class="ph-fill ph-user text-sm" style="color: #9ba5b4;" aria-hidden="true"></i>
                  <?php endif; ?>
                </div>
                <div class="min-w-0">
                  <div class="text-[10px] uppercase font-bold text-amber-400 tracking-wider">Kapten Tim</div>
                  <div class="text-[13px] font-bold text-white truncate leading-tight group-hover:text-amber-300 transition-colors <?= $isUser ? 'lobby-self-name' : '' ?>">
                    <?= htmlspecialchars($team['kapten'], ENT_QUOTES, 'UTF-8') ?>
                  </div>
                </div>
              </div>
              <span class="text-[11px] font-semibold text-amber-400/90 flex items-center gap-1 group-hover:translate-x-0.5 transition-transform">
                Lihat Profil <i class="ph-bold ph-arrow-up-right text-xs"></i>
              </span>
            </div>
          </div>

          <div class="pt-3 border-t py-2" style="border-color: rgba(255, 255, 255, 0.08);">
            <div class="flex items-center justify-between mb-2.5">
              <span class="text-[11px] text-muted font-bold uppercase tracking-wider flex items-center gap-1.5 py-2">
                <i class="ph-bold ph-users-three text-xs"></i>
                <span>Lineup Roster (<?= count($team['roster']) ?> Pemain)</span>
              </span>
              <span class="text-[11px] text-muted">Klik pemain untuk cek profil</span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
              <?php foreach ($team['roster'] as $idx => $player):
                $isCaptain = ($idx === 0);
              ?>
              <button
                type="button"
                class="flex items-center gap-2 px-2 py-2 rounded-lg border text-left transition-all hover:border-red hover:bg-[#141f2d] cursor-pointer group shadow-sm"
                style="background-color: #0b121b; border-color: #202b3a;"
                onclick="window.bukaProfilPemainTurnamen && window.bukaProfilPemainTurnamen('<?= addslashes($player) ?>', '<?= $isCaptain ? 'Kapten / Utama' : 'Roster Utama' ?>', <?= $isCaptain ? 'true' : 'false' ?>, '<?= addslashes($team['nama']) ?>', '<?= addslashes($team['kota']) ?>', <?= ($isUser && $isCaptain) ? 'true' : 'false' ?>, '<?= $isCaptain ? addslashes($team['captain_avatar'] ?? '') : '' ?>', <?= $isCaptain ? (int) ($team['user_id'] ?? 0) : 0 ?>, '<?= $isCaptain ? htmlspecialchars(addslashes($team['captain_banner'] ?? ''), ENT_QUOTES, 'UTF-8') : '' ?>')"
                title="Klik untuk melihat profil <?= htmlspecialchars($player, ENT_QUOTES, 'UTF-8') ?>"
              >
                <div class="w-6 h-6 rounded-full flex items-center justify-center shrink-0 text-[10px] font-black <?= $isCaptain ? 'bg-amber-400/20 text-amber-400 border border-amber-400/50' : 'bg-slate-800 text-slate-300 border border-slate-700' ?>">
                  <?= $isCaptain ? 'C' : ($idx + 1) ?>
                </div>
                <span class="text-[12px] font-bold text-white/90 truncate group-hover:text-white transition-colors" title="<?= htmlspecialchars($player, ENT_QUOTES, 'UTF-8') ?>">
                  <?= htmlspecialchars($player, ENT_QUOTES, 'UTF-8') ?>
                </span>
              </button>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>

    <!-- TAB KHUSUS HOST: KELOLA PENDAFTAR -->
    <?php if ($isHost): ?>
    <section id="view-tab-pendaftar" class="trn-tab-content hidden flex flex-col gap-4">
      <div class="p-6 rounded-lg border border-border bg-card flex flex-col gap-4">
        <div class="trn-pending-section-header flex items-center justify-between">
          <div>
            <h3 class="text-[17px] font-bold text-white flex items-center gap-2">
              <i class="ph-bold ph-shield-check text-amber-400"></i>
              <span>Kelola Verifikasi Pendaftar (Host Panel)</span>
            </h3>
            <p class="text-xs text-muted mt-1 leading-relaxed">
              Konfirmasi tim baru yang mendaftar pada turnamen <strong><?= htmlspecialchars($turnamen['judul'], ENT_QUOTES, 'UTF-8') ?></strong> sebelum dimasukkan ke bagan pertandingan.
            </p>
          </div>
          <span id="host-pending-pill" class="trn-host-pending-pill px-3 py-1 rounded-full text-xs font-bold bg-amber-500/15 text-amber-400 border border-amber-500/30">
            <?= count($pendingTeams) ?> Tim Menunggu Review
          </span>
        </div>

        <div class="flex flex-col gap-3 mt-2">
          <?php if (empty($pendingTeams)): ?>
          <div class="p-6 rounded-lg border border-dashed border-border bg-card-alt/40 text-center text-xs text-muted">
            Belum ada tim pendaftar yang menunggu verifikasi saat ini.
          </div>
          <?php else: ?>
          <?php foreach ($pendingTeams as $pt): ?>
          <div class="p-4 rounded-lg border border-border bg-card-alt flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="min-w-0 flex-1">
              <div class="flex items-center gap-2 mb-1">
                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500/15 text-amber-400 uppercase">Menunggu Review</span>
                <span class="text-xs text-muted"><?= htmlspecialchars($pt['kota'], ENT_QUOTES, 'UTF-8') ?></span>
                <span class="text-[11px] text-muted">• <?= htmlspecialchars($pt['seed'], ENT_QUOTES, 'UTF-8') ?></span>
              </div>
              <h4 class="text-[14px] font-bold text-white"><?= htmlspecialchars($pt['nama'], ENT_QUOTES, 'UTF-8') ?></h4>
              <p class="text-xs text-muted mt-0.5">Kapten: <strong class="text-white"><?= htmlspecialchars($pt['kapten'], ENT_QUOTES, 'UTF-8') ?></strong> (Kontak: <?= htmlspecialchars($pt['kontak'] ?: '-', ENT_QUOTES, 'UTF-8') ?>)</p>
              <div class="flex flex-wrap gap-1.5 mt-2">
                <?php foreach ($pt['roster'] as $rIdx => $rName): ?>
                  <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-[#080f18] border border-border text-[11px] text-white/90">
                    <span class="text-[10px] font-bold <?= $rIdx === 0 ? 'text-amber-400' : 'text-muted' ?>"><?= $rIdx === 0 ? 'C' : '#' . ($rIdx + 1) ?></span>
                    <?= htmlspecialchars($rName, ENT_QUOTES, 'UTF-8') ?>
                  </span>
                <?php endforeach; ?>
              </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
              <button
                type="button"
                onclick="verifikasiTimHost(this, <?= (int) $pt['id'] ?>, '<?= addslashes($pt['nama']) ?>', true)"
                class="trn-team-action-button trn-team-action-accept inline-flex items-center justify-center h-9 px-3 rounded-md border text-xs font-semibold transition-all cursor-pointer gap-1.5"
              >
                <i class="ph-bold ph-check"></i>
                <span>Terima Tim</span>
              </button>
              <button
                type="button"
                onclick="verifikasiTimHost(this, <?= (int) $pt['id'] ?>, '<?= addslashes($pt['nama']) ?>', false)"
                class="trn-team-action-button trn-team-action-reject inline-flex items-center justify-center h-9 px-3 rounded-md border text-xs font-semibold transition-all cursor-pointer gap-1.5"
              >
                <i class="ph-bold ph-x"></i>
                <span>Tolak</span>
              </button>
            </div>
          </div>
          <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <!-- TAB KHUSUS HOST: PENGATURAN & EDIT INFORMASI TURNAMEN & HADIAH -->
    <section id="view-tab-pengaturan" class="trn-tab-content hidden flex flex-col gap-5">
      <form id="form-edit-turnamen-host" onsubmit="simpanPengaturanTurnamenHost(event)" class="flex flex-col gap-5">
        
        <!-- SECTION 1: INFORMASI UTAMA TURNAMEN -->
        <div class="rounded-xl border p-5 flex flex-col gap-4 shadow-md bg-card border-border">
          <div class="trn-settings-section-header flex items-center justify-between border-b border-border/50 pb-3">
            <div class="flex items-center gap-2">
              <i class="ph-bold ph-note-pencil text-base text-red"></i>
              <h3 class="text-[13px] font-bold text-white uppercase tracking-wider">Edit Informasi Turnamen</h3>
            </div>
            <span class="trn-organizer-settings-badge text-[11px] font-semibold px-2.5 py-0.5 rounded bg-red/10 border border-red/30 text-red">
              Pengaturan Penyelenggara
            </span>
          </div>

          <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <!-- Nama Turnamen -->
            <div class="flex flex-col gap-1.5">
              <label for="edit-trn-nama" class="text-xs font-bold uppercase tracking-wider text-white">
                Nama Turnamen <span class="text-red">*</span>
              </label>
              <input
                type="text"
                id="edit-trn-nama"
                required
                value="<?= htmlspecialchars($turnamen['judul']) ?>"
                class="h-11 w-full rounded-md border border-border bg-card-alt px-3 text-[13px] text-white outline-none transition-colors focus:border-red"
               maxlength="50"/>
            </div>

            <!-- Tanggal Pelaksanaan -->
            <div class="flex flex-col gap-1.5">
              <label for="edit-trn-tanggal" class="text-xs font-bold uppercase tracking-wider text-white">
                Tanggal Pelaksanaan <span class="text-red">*</span>
              </label>
              <input
                type="text"
                id="edit-trn-tanggal"
                required
                value="<?= htmlspecialchars($turnamen['tanggal']) ?>"
                class="h-11 w-full rounded-md border border-border bg-card-alt px-3 text-[13px] text-white outline-none transition-colors focus:border-red"
               maxlength="60"/>
            </div>

            <!-- Kota -->
            <div class="flex flex-col gap-1.5">
              <label for="edit-trn-kota" class="text-xs font-bold uppercase tracking-wider text-white">
                Kota <span class="text-red">*</span>
              </label>
              <input
                type="text"
                id="edit-trn-kota"
                required
                value="<?= htmlspecialchars($turnamen['kota']) ?>"
                class="h-11 w-full rounded-md border border-border bg-card-alt px-3 text-[13px] text-white outline-none transition-colors focus:border-red"
               maxlength="60"/>
            </div>

            <!-- Lokasi Venue / Server -->
            <div class="flex flex-col gap-1.5">
              <label for="edit-trn-lokasi" class="text-xs font-bold uppercase tracking-wider text-white">
                Lokasi Venue / Server Discord
              </label>
              <input
                type="text"
                id="edit-trn-lokasi"
                value="<?= htmlspecialchars($turnamen['lokasi'] ?? 'Arena Komunitas') ?>"
                class="h-11 w-full rounded-md border border-border bg-card-alt px-3 text-[13px] text-white outline-none transition-colors focus:border-red"
               maxlength="60"/>
            </div>

            <!-- Deskripsi Turnamen -->
            <div class="flex flex-col gap-1.5 lg:col-span-2">
              <label for="edit-trn-desc" class="text-xs font-bold uppercase tracking-wider text-white">
                Deskripsi & Ketentuan Turnamen
              </label>
              <textarea
                id="edit-trn-desc"
                rows="3"
                class="w-full rounded-md border border-border bg-card-alt p-3 text-[13px] text-white outline-none transition-colors focus:border-red resize-none"
               maxlength="500"><?= htmlspecialchars($turnamen['deskripsi'] ?? '') ?></textarea>
            </div>
          </div>
        </div>

        <!-- SECTION 2: EDIT HADIAH (PRIZE POOL) & BIAYA -->
        <div class="rounded-xl border p-5 flex flex-col gap-4 shadow-md bg-card border-border">
          <div class="flex items-center gap-2 border-b border-border/50 pb-3">
            <i class="ph-fill ph-trophy text-base text-[#F9A826]"></i>
            <h3 class="text-[13px] font-bold text-white uppercase tracking-wider">Hadiah & Biaya Pendaftaran</h3>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="flex flex-col gap-1.5">
              <label for="edit-trn-prize" class="text-xs font-bold uppercase tracking-wider text-white">
                Total Hadiah (Prize Pool) <span class="text-red">*</span>
              </label>
              <input
                type="text"
                id="edit-trn-prize"
                required
                value="<?= htmlspecialchars($turnamen['prize']) ?>"
                class="h-11 w-full rounded-md border border-border bg-card-alt px-3 text-[13px] text-[#F9A826] font-bold outline-none transition-colors focus:border-red"
               maxlength="30"/>
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="edit-trn-biaya" class="text-xs font-bold uppercase tracking-wider text-white">
                Biaya Registrasi
              </label>
              <input
                type="text"
                id="edit-trn-biaya"
                value="<?= htmlspecialchars($turnamen['biaya'] ?? 'Gratis') ?>"
                class="h-11 w-full rounded-md border border-border bg-card-alt px-3 text-[13px] text-white outline-none transition-colors focus:border-red"
               maxlength="30"/>
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="edit-trn-j1" class="text-xs font-bold uppercase tracking-wider text-white">
                Hadiah Juara 1
              </label>
              <input
                type="text"
                id="edit-trn-j1"
                value="<?= htmlspecialchars($turnamen['distribusi']['Juara 1'] ?? '60% Total Hadiah + Trophy', ENT_QUOTES, 'UTF-8') ?>"
                class="h-11 w-full rounded-md border border-border bg-card-alt px-3 text-[13px] text-white outline-none transition-colors focus:border-red"
               maxlength="60"/>
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="edit-trn-j2" class="text-xs font-bold uppercase tracking-wider text-white">
                Hadiah Juara 2
              </label>
              <input
                type="text"
                id="edit-trn-j2"
                value="<?= htmlspecialchars($turnamen['distribusi']['Juara 2'] ?? '30% Total Hadiah + Medali', ENT_QUOTES, 'UTF-8') ?>"
                class="h-11 w-full rounded-md border border-border bg-card-alt px-3 text-[13px] text-white outline-none transition-colors focus:border-red"
               maxlength="60"/>
            </div>
          </div>
        </div>

        <!-- SECTION 3: UPLOAD / GANTI POSTER TURNAMEN -->
        <div class="rounded-xl border p-5 flex flex-col gap-4 shadow-md bg-card border-border">
          <div class="flex items-center justify-between border-b border-border/50 pb-3">
            <div class="flex items-center gap-2">
              <i class="ph-bold ph-image text-base text-red"></i>
              <h3 class="text-[13px] font-bold text-white uppercase tracking-wider">Poster / Banner Turnamen</h3>
            </div>
            <span class="text-[10px] text-muted">Format: JPG, PNG, WEBP (maks. 5MB)</span>
          </div>

          <div class="flex flex-col sm:flex-row items-center gap-5">
            <!-- Current Poster Preview -->
            <div class="relative shrink-0 rounded-xl overflow-hidden border border-border bg-[#080f18] flex items-center justify-center p-1" style="width: 140px; height: 105px;">
              <img
                id="edit-poster-preview"
                src="<?= $posterSrc ?>"
                alt="Poster Preview"
                class="poster-thumb-img rounded-lg"
              />
            </div>

            <!-- Dropzone Ganti Poster -->
            <label
              for="edit-poster-upload"
              class="flex-1 flex flex-col items-center justify-center gap-2 p-5 rounded-lg border-2 border-dashed border-border hover:border-red bg-card-alt cursor-pointer transition-colors w-full text-center group"
            >
              <i class="ph ph-upload-simple text-2xl text-muted group-hover:text-red transition-colors"></i>
              <div>
                <span class="text-xs font-semibold text-white group-hover:text-red transition-colors">Klik untuk upload / ganti poster turnamen</span>
                <span class="text-[11px] text-muted block mt-0.5">Poster ini akan langsung tampil di kartu header turnamen</span>
              </div>
              <input
                type="file"
                id="edit-poster-upload"
                accept="image/jpeg,image/png,image/webp"
                class="hidden"
              />
            </label>
          </div>
        </div>

        <!-- SECTION 4: FORMAT & ATURAN FAIR PLAY -->
        <div class="rounded-xl border p-5 flex flex-col gap-4 shadow-md bg-card border-border">
          <div class="flex items-center gap-2 border-b border-border/50 pb-3">
            <i class="ph-bold ph-shield-check text-base text-red"></i>
            <h3 class="text-[13px] font-bold text-white uppercase tracking-wider">Format & Aturan Pertandingan</h3>
          </div>

          <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <div class="flex flex-col gap-1.5">
              <label for="edit-trn-format" class="text-xs font-bold uppercase tracking-wider text-white">
                Format Pertandingan
              </label>
              <select
                id="edit-trn-format"
                class="h-11 w-full rounded-md border border-border bg-card-alt px-3 text-[13px] text-white outline-none cursor-pointer focus:border-red"
              >
                <?php
                  $storedFormat = (string) ($turnamen['format'] ?? '');
                  $storedFormatUpper = strtoupper($storedFormat);
                  $selectedBestOf = str_contains($storedFormatUpper, 'BO1')
                    ? 'BO1'
                    : ((str_contains($storedFormatUpper, 'BO5') && !str_contains($storedFormatUpper, 'BO3')) ? 'BO5' : 'BO3');
                ?>
                <option value="Best of 1 (BO1)" <?= $selectedBestOf === 'BO1' ? 'selected' : '' ?>>Best of 1 (BO1)</option>
                <option value="Best of 3 (BO3)" <?= $selectedBestOf === 'BO3' ? 'selected' : '' ?>>Best of 3 (BO3)</option>
                <option value="Best of 5 (BO5)" <?= $selectedBestOf === 'BO5' ? 'selected' : '' ?>>Best of 5 (BO5)</option>
              </select>
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="edit-trn-rules" class="text-xs font-bold uppercase tracking-wider text-white">
                Aturan Khusus (1 Aturan per Baris)
              </label>
              <textarea
                id="edit-trn-rules"
                rows="3"
                class="w-full rounded-md border border-border bg-card-alt p-3 text-[13px] text-white outline-none transition-colors focus:border-red resize-none"
               maxlength="500">No Toxic & No Blaming&#10;Hadir di room tanding 15 menit sebelum match&#10;Dilarang menggunakan cheat / engine ilegal</textarea>
            </div>
          </div>
        </div>

        <!-- ACTION BAR HOST -->
        <div class="flex items-center justify-between pt-2">
          <button
            type="button"
            onclick="batalTurnamenHost()"
            class="inline-flex items-center justify-center h-10 px-5 rounded-md border border-red text-red bg-transparent text-[13px] font-bold transition-all hover:bg-red/10 cursor-pointer gap-2"
          >
            <i class="ph-bold ph-trash"></i>
            <span>Batalkan Turnamen</span>
          </button>

          <button
            type="submit"
            id="btn-simpan-pengaturan-trn"
            class="btn-trn-action inline-flex items-center justify-center h-10 px-6 rounded-md border border-red text-red bg-red/10 text-[13px] font-bold tracking-wide transition-all active:scale-95 hover:bg-red hover:text-white hover:shadow-[0_0_16px_rgba(239,35,60,0.35)] cursor-pointer gap-2"
          >
            <i class="ph-bold ph-check"></i>
            <span>Simpan Perubahan</span>
          </button>
        </div>

      </form>
    </section>
    <?php endif; ?>

    <!-- TAB 4 (MEMBER & VISITOR): FORMULIR / STATUS PENDAFTARAN -->
    <?php if (!$isHost): ?>
    <section id="view-tab-daftar" class="trn-tab-content hidden flex flex-col gap-4">
      
      <div id="panel-member-registered" class="<?= $isMember ? '' : 'hidden' ?> p-6 rounded-xl border border-emerald-500/40 bg-[#0c1c17] flex flex-col gap-4 shadow-xl" style="border-color: #232d39;">
        <?php $myIsPending = $myTeam && $myTeam['status'] === 'pending'; ?>
        <div class="flex items-center justify-between gap-3 flex-wrap">
          <div class="flex items-center gap-3">
            <div class="w-12 h-12 rounded-full flex items-center justify-center <?= $myIsPending ? 'bg-amber-500/20 text-amber-400' : 'bg-emerald-500/20 text-emerald-400' ?> text-2xl shrink-0">
              <i class="ph-fill <?= $myIsPending ? 'ph-clock' : 'ph-check-circle' ?>"></i>
            </div>
            <div>
              <h3 class="text-[18px] font-bold text-white">
                <?= $myIsPending ? 'Pendaftaran Tim Menunggu Verifikasi Panitia' : 'Tim Kamu Telah Terdaftar & Terverifikasi!' ?>
              </h3>
              <p class="text-xs text-muted mt-0.5">
                Pendaftaran untuk <strong id="reg-ticket-team-title" class="text-white"><?= htmlspecialchars($myTeam['nama'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
                <?= $myIsPending ? 'sudah diterima dan sedang ditinjau oleh penyelenggara.' : 'telah dikonfirmasi oleh panitia turnamen.' ?>
              </p>
            </div>
          </div>
          <button
            type="button"
            onclick="window.batalkanPendaftaranTim && window.batalkanPendaftaranTim()"
            class="text-xs font-semibold bg-transparent text-red px-3 py-2 rounded border border-red hover-fill-esports cursor-pointer transition-colors"
          >
            <i class="ph-bold ph-trash"></i> Batalkan / Daftar Ulang
          </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-3 border-t py-3 text-xs" style="color: #232d39;">
          <div class="p-3 rounded-md bg-[#08120f] border border-emerald-500/20">
            <span class="text-muted block text-[10px] uppercase font-bold">Nama Tim</span>
            <span id="reg-ticket-team-name" class="text-white font-bold text-[13px]"><?= htmlspecialchars($myTeam['nama'] ?? '-', ENT_QUOTES, 'UTF-8') ?></span>
          </div>
          <div class="p-3 rounded-md bg-[#08120f] border border-emerald-500/20">
            <span class="text-muted block text-[10px] uppercase font-bold">Kapten Tim</span>
            <span id="reg-ticket-captain-name" class="text-white font-bold text-[13px]"><?= htmlspecialchars(($myTeam['kapten'] ?? '-') . ' (You)', ENT_QUOTES, 'UTF-8') ?></span>
          </div>
          <div class="p-3 rounded-md bg-[#08120f] border border-emerald-500/20">
            <span class="text-muted block text-[10px] uppercase font-bold">Status Verifikasi</span>
            <span class="<?= $myIsPending ? 'tournament-verification-pending' : 'tournament-verification-verified' ?> font-bold text-[13px]">
              <?= $myIsPending ? 'Menunggu Review Panitia' : 'Terverifikasi Siap Tanding' ?>
            </span>
          </div>
        </div>

        <!-- Roster Pemain Terdaftar -->
        <div class="pt-3 border-t py-2" style="color: #232d39;">
          <span class="text-muted block text-[11px] uppercase font-bold mb-2">Roster Pemain Terdaftar:</span>
          <div id="reg-ticket-roster-list" class="flex flex-wrap gap-2">
            <?php foreach (($myTeam['roster'] ?? []) as $rIdx => $rPlayer): ?>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md bg-[#08120f] border border-border text-white text-xs font-semibold">
              <span class="<?= $rIdx === 0 ? 'text-amber-400 font-black' : 'text-muted font-bold' ?> text-[10px]"><?= $rIdx === 0 ? 'C' : '#' . ($rIdx + 1) ?></span>
              <?= htmlspecialchars($rPlayer, ENT_QUOTES, 'UTF-8') ?>
            </span>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="flex items-center gap-3 pt-2">
          <!-- <a
            href="https://discord.gg"
            target="_blank"
            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-md tournament-discord-link text-xs font-bold transition-all shadow-md"
          >
            <i class="ph-bold ph-discord-logo text-base"></i>
            <span>Masuk Discord Ruang Tanding</span>
          </a> -->
          <button
            type="button"
            onclick="switchDetailTab('bracket')"
            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-md border border-border bg-card-alt hover:text-white text-muted text-xs font-semibold transition-all cursor-pointer"
          >
            <i class="ph-bold ph-tree-structure"></i>
            <span>Lihat Lawan di Bagan</span>
          </button>
        </div>
      </div>

      <!-- Panel Visitor: Formulir Pendaftaran Tim Baru -->
      <?php if (!$isMember && !$canRegister): ?>
      <div class="max-w-[760px] p-6 rounded-xl border border-border bg-card flex flex-col items-center text-center gap-3 shadow-lg">
        <div class="w-12 h-12 rounded-full bg-red/10 border border-red/30 text-red flex items-center justify-center text-2xl">
          <i class="ph-bold ph-lock-simple"></i>
        </div>
        <h3 class="text-[17px] font-bold text-white">Pendaftaran Turnamen Telah Ditutup</h3>
        <p class="text-xs text-muted max-w-md leading-relaxed">
          <?php if (!empty($turnamen['is_expired'])): ?>
            Jadwal pelaksanaan turnamen <strong><?= htmlspecialchars($turnamen['judul'], ENT_QUOTES, 'UTF-8') ?></strong> sudah berlalu sehingga pendaftaran tim tidak lagi tersedia.
          <?php elseif (($turnamen['statusType'] ?? '') === 'live'): ?>
            Turnamen ini sedang berlangsung dan tidak lagi menerima pendaftaran peserta baru.
          <?php else: ?>
            Kuota tim peserta pada turnamen ini sudah penuh.
          <?php endif; ?>
        </p>
      </div>
      <?php else: ?>
      <div id="panel-visitor-registration" class="<?= $isMember ? 'hidden' : '' ?> max-w-[760px] p-6 rounded-xl border border-border bg-card flex flex-col gap-4 shadow-lg">
        <div>
          <h3 class="text-[18px] font-bold text-white flex items-center gap-2">
            <i class="ph-bold ph-note-pencil text-red"></i>
            <span>Formulir Pendaftaran Tim Turnamen</span>
          </h3>
          <p class="text-xs text-muted mt-1 leading-relaxed">
            Daftarkan tim kamu untuk mengikuti turnamen <strong class="text-white"><?= htmlspecialchars($turnamen['judul']) ?></strong>. Setelah didaftarkan, tim kamu akan langsung masuk ke daftar roster &amp; bagan pertandingan.
          </p>
        </div>

        <form id="form-daftar-turnamen-page" onsubmit="window.submitPendaftaranTurnamen(event)" class="flex flex-col gap-4 mt-2">
          <input type="hidden" id="page-trn-id" value="<?= htmlspecialchars($turnamen['id']) ?>" />

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="flex flex-col gap-2">
              <label for="reg-team-name" class="text-xs font-bold uppercase tracking-wider text-white">
                Nama Tim <span class="text-red">*</span>
              </label>
              <input
                type="text"
                id="reg-team-name"
                required
                placeholder="cth. Surabaya Wolves Alpha"
                class="h-11 w-full rounded-md border border-border bg-card-alt px-3 text-[13px] text-white outline-none transition-colors focus:border-red placeholder:text-muted"
               maxlength="40"/>
            </div>

            <div class="flex flex-col gap-2" id="reg-team-city-wrap">
              <label for="reg-team-city" class="text-xs font-bold uppercase tracking-wider text-white">
                Kota / Domisili Tim <span class="text-red">*</span>
              </label>
              <?php $cityComboboxNoOnline = true; require __DIR__ . '/../../include/city_combobox.php'; ?>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="flex flex-col gap-2">
              <label for="reg-captain-name" class="text-xs font-bold uppercase tracking-wider text-white">
                Nama Kapten / Manager <span class="text-red">*</span>
              </label>
              <input
                type="text"
                id="reg-captain-name"
                required
                placeholder="cth. Rian Pratama"
                class="h-11 w-full rounded-md border border-border bg-card-alt px-3 text-[13px] text-white outline-none transition-colors focus:border-red placeholder:text-muted"
               maxlength="50"/>
            </div>

            <div class="flex flex-col gap-2">
              <label for="reg-captain-contact" class="text-xs font-bold uppercase tracking-wider text-white">
                WhatsApp Kapten <span class="text-red">*</span>
              </label>
              <input
                type="text"
                id="reg-captain-contact"
                required
                placeholder="cth. 0812-3456-7890"
                class="h-11 w-full rounded-md border border-border bg-card-alt px-3 text-[13px] text-white outline-none transition-colors focus:border-red placeholder:text-muted"
               maxlength="16"/>
            </div>
          </div>

          <!-- Roster Slot Inputs Dinamis Mengikuti Kebutuhan Game / Cabor -->
          <div class="flex flex-col gap-3 pt-2">
            <div class="flex items-center justify-between">
              <label class="text-xs font-bold uppercase tracking-wider text-white flex items-center gap-1.5">
                <i class="ph-bold ph-users-three text-sm text-red"></i>
                <span>Susunan <?= $rosterSize ?> Pemain Roster (<?= htmlspecialchars($turnamen['game'], ENT_QUOTES, 'UTF-8') ?>)</span> <span class="text-red">*</span>
              </label>
              <span class="text-[11px] text-muted"><?= $isOlahraga ? 'Nama Lengkap Pemain' : 'Format: In-Game Name (IGN)' ?></span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <?php for ($rNum = 1; $rNum <= $rosterSize; $rNum++):
                $isCapSlot = ($rNum === 1);
                $isFullRow = ($rosterSize % 2 === 1 && $rNum === $rosterSize && $rosterSize > 1);
              ?>
              <div class="flex items-center gap-2.5 p-2 rounded-lg border <?= $isFullRow ? 'sm:col-span-2' : '' ?>" style="background-color: #0b121b; border-color: <?= $isCapSlot ? 'rgba(245, 158, 11, 0.35)' : '#202b3a' ?>;">
                <div class="w-7 h-7 rounded-md flex items-center justify-center shrink-0 font-bold text-xs <?= $isCapSlot ? 'font-black text-amber-400 bg-amber-400/20' : 'text-slate-400 bg-slate-800' ?>">
                  <?= $isCapSlot ? '<i class="ph-fill ph-crown"></i>' : ('#' . $rNum) ?>
                </div>
                <div class="flex-1 min-w-0 pr-1">
                  <input
                    type="text"
                    id="reg-roster-<?= $rNum ?>"
                    data-roster-input="1"
                    required
                    placeholder="<?= $isCapSlot ? 'Pemain 1 (Kapten)' : ('Pemain ' . $rNum . ($isOlahraga ? ' (Nama)' : ' (IGN)')) ?>"
                    class="w-full bg-transparent text-[13px] text-white <?= $isCapSlot ? 'font-semibold' : '' ?> outline-none placeholder:text-muted"
                   maxlength="24"/>
                </div>
              </div>
              <?php endfor; ?>
            </div>
          </div>

          <div class="flex flex-col gap-2">
            <label for="reg-notes" class="text-xs font-bold uppercase tracking-wider text-white">
              Catatan Tambahan untuk Panitia
            </label>
            <input
              type="text"
              id="reg-notes"
              placeholder="cth. Roster kami siap standby 30 menit sebelum jadwal match."
              class="h-11 w-full rounded-md border border-border bg-card-alt px-3 text-[13px] text-white outline-none transition-colors focus:border-red placeholder:text-muted"
             maxlength="300"/>
          </div>

          <div class="pt-3 border-t border-border/50 flex justify-end">
            <button
              type="submit"
              id="btn-submit-reg-trn"
              class="btn-trn-action <?= $isOlahraga ? 'btn-trn-olahraga' : 'btn-trn-esports' ?> inline-flex items-center justify-center h-10 px-6 rounded-md text-[13px] font-bold tracking-wide transition-all active:scale-95 text-center cursor-pointer gap-2"
            >
              <i class="ph-bold ph-paper-plane-tilt"></i>
              <span>Kirim Pendaftaran Tim</span>
            </button>
          </div>
        </form>
      </div>
      <?php endif; ?>

    </section>
    <?php endif; ?>

  </main>

  <?php require __DIR__ . '/../../pages/chat.php'; ?>
</div>

<!-- Modal Lightbox Poster Penuh -->
<div id="modal-poster-turnamen" class="poster-modal-overlay hidden" role="dialog" aria-modal="true" aria-labelledby="modal-poster-title">
  <div class="poster-modal-backdrop" onclick="tutupModalPoster()"></div>
  <div class="poster-modal-card" onclick="event.stopPropagation()">
    <div class="poster-modal-header">
      <div class="poster-modal-title-group">
        <i class="ph-bold ph-image text-red text-base"></i>
        <h3 id="modal-poster-title" class="poster-modal-title">Poster Resmi Turnamen</h3>
      </div>
      <button type="button" onclick="tutupModalPoster()" class="poster-modal-close" aria-label="Tutup Poster" title="Tutup Poster">
        <i class="ph-bold ph-x"></i>
      </button>
    </div>
    <div class="poster-modal-body">
      <img id="modal-poster-img" src="<?= $posterSrc ?>" alt="Poster Full" class="poster-modal-img" />
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../include/modal_profil_pemain.php'; ?>

<script src="<?= $basePath ?>asset/js/turnamen.js?v=<?= filemtime(__DIR__ . '/../../asset/js/turnamen.js') ?>"></script>

<?php require __DIR__ . '/../../include/footer.php'; ?>
