<?php
?>
<!-- TAB CONTENT: LOBBY -->
<div id="tab-content-lobby" style="display: <?= $initialTab === 'lobby' ? 'flex' : 'none' ?>; flex-direction: column; gap: 20px;">

  <?php if ($isHost && !empty($pendingRequests)): ?>
  <div id="pending-join-card" class="rounded-xl border p-4 sm:p-5 flex flex-col gap-3 shadow-md" style="background-color: #0d1622; border-color: rgba(245, 158, 11, 0.4);">
    <div class="flex items-center justify-between border-b pb-2.5" style="border-color: #1e2a38;">
      <div class="flex items-center gap-2">
        <i class="ph-bold ph-user-plus text-amber-400 text-base"></i>
        <span class="text-xs sm:text-[13px] font-bold text-white uppercase tracking-wider">Permintaan Gabung (Ask For Join)</span>
      </div>
      <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/15 text-amber-400 border border-amber-500/30">
        <?= count($pendingRequests) ?> Menunggu
      </span>
    </div>

    <div class="flex flex-col gap-2.5">
      <?php foreach ($pendingRequests as $req):
        $reqAvatar = resolveMediaUrl($req['avatar'] ?? '', $basePath);
      ?>
      <div class="pending-req-row flex flex-wrap items-center justify-between gap-3 p-3.5 rounded-lg border" style="background-color: #111b28; border-color: #253142;">
        <div class="flex items-center gap-3 min-w-0">
          <div class="h-10 w-10 rounded-full overflow-hidden flex items-center justify-center shrink-0" style="background-color: #1a2636; color: #9ba5b4;">
            <?php if ($reqAvatar !== ''): ?>
              <img src="<?= htmlspecialchars($reqAvatar, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($req['nama'], ENT_QUOTES, 'UTF-8') ?>" class="w-full h-full object-cover" />
            <?php else: ?>
              <i class="ph-fill ph-user text-lg"></i>
            <?php endif; ?>
          </div>
          <div class="min-w-0">
            <div class="text-sm font-bold text-white truncate"><?= htmlspecialchars($req['nama'], ENT_QUOTES, 'UTF-8') ?></div>
            <div class="text-[11px] text-muted truncate"><?= htmlspecialchars($req['city'], ENT_QUOTES, 'UTF-8') ?> • Meminta izin bergabung</div>
          </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <button
            type="button"
            class="btn-approve-join inline-flex items-center gap-1 h-8 px-3.5 rounded-md border border-[#19d66b] text-[#19d66b] bg-[#19d66b]/10 hover:bg-[#19d66b] hover:text-[#06160d] text-xs font-bold transition-all cursor-pointer"
            data-user-id="<?= (int) $req['user_id'] ?>"
            data-name="<?= htmlspecialchars($req['nama'], ENT_QUOTES, 'UTF-8') ?>"
          >
            <i class="ph-bold ph-check"></i> Terima
          </button>
          <button
            type="button"
            class="btn-reject-join inline-flex items-center gap-1 h-8 px-3 rounded-md border border-border bg-card-alt text-muted hover:border-red hover:text-red text-xs font-semibold transition-all cursor-pointer"
            data-user-id="<?= (int) $req['user_id'] ?>"
            data-name="<?= htmlspecialchars($req['nama'], ENT_QUOTES, 'UTF-8') ?>"
          >
            <i class="ph-bold ph-x"></i> Tolak
          </button>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <!-- Daftar Anggota / Player List Card -->
  <div class="rounded-xl border p-4 sm:p-5 flex flex-col gap-3 shadow-md" style="background-color: #0d1622; border-color: #232d39;">

    <!-- Header Bar: Info Pemain & Indikator Kesiapan Tim -->
    <div class="lobby-roster-header flex items-center justify-between">
      <div class="flex items-center gap-2">
        <span class="text-xs sm:text-[13px] font-bold text-white uppercase tracking-wider">Daftar Pemain</span>
        <span class="text-[11px] font-medium text-muted">(<span id="player-count"><?= count($pesertaLobby) ?></span>/<span id="player-slot-max"><?= $sesi['total_slot'] ?></span>)</span>
      </div>
      <div class="flex items-center gap-2">
        <span class="text-[11px] font-medium text-muted">Kesiapan:</span>
        <span id="lobby-ready-summary" class="inline-flex items-center">
          <?php
            $slotTotal = (int) $sesi['total_slot'];
            if ($slotTotal > 0 && $initialReadyCount >= $slotTotal):
          ?>
            <span class="lobby-ready-pill is-all-ready">
              <span class="lobby-ready-dot" style="background-color: #19d66b;"></span>
              Semua Siap • <?= $initialReadyCount ?>/<?= $slotTotal ?>
            </span>
          <?php elseif ($initialReadyCount === 0): ?>
            <span class="lobby-ready-pill is-none">
              <span class="lobby-ready-dot" style="background-color: #ef233c;"></span>
              0/<?= $slotTotal ?> Siap
            </span>
          <?php else: ?>
            <span class="lobby-ready-pill is-waiting">
              <span class="lobby-ready-dot" style="background-color: #f9a826;"></span>
              <?= $initialReadyCount ?>/<?= $slotTotal ?> Siap
            </span>
          <?php endif; ?>
        </span>
      </div>
    </div>

    <!-- List Pemain -->
    <div id="player-roster-list" class="flex flex-col gap-3">
      <?php foreach ($pesertaLobby as $idx => $p):
        $isLeaderOrHost = !empty($p['isLeader']) || !empty($p['isHost']);
        $isSelf         = ($currentUserId !== null && (int) $p['user_id'] === $currentUserId);
        $avatarSrc      = resolveMediaUrl($p['avatar'] ?? '', $basePath);
        $displayName    = $p['nama'];
      ?>
      <div class="player-row flex items-center justify-between p-4 sm:p-4.5 rounded-xl border transition-colors hover:border-muted/50"
           data-player-row="1"
           data-user-id="<?= (int) $p['user_id'] ?>"
           data-player-id="<?= $idx ?>"
           data-player-name="<?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?>"
           data-player-rank="<?= htmlspecialchars($p['rank'], ENT_QUOTES, 'UTF-8') ?>"
           data-player-city="<?= htmlspecialchars($p['city'], ENT_QUOTES, 'UTF-8') ?>"
           data-player-is-host="<?= $isLeaderOrHost ? '1' : '0' ?>"
           data-player-avatar="<?= htmlspecialchars($p['avatar'], ENT_QUOTES, 'UTF-8') ?>"
           data-player-banner="<?= htmlspecialchars($p['banner'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
           data-player-ready="<?= !empty($p['isReady']) ? '1' : '0' ?>"
           data-player-is-self="<?= $isSelf ? '1' : '0' ?>"
           data-player-bio="<?= htmlspecialchars($p['bio'], ENT_QUOTES, 'UTF-8') ?>"
           data-player-games="<?= htmlspecialchars(json_encode($p['pref_games'], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>"
           style="background-color: #111b28; border-color: #253142;">

        <!-- Player Info -->
        <div class="flex items-center gap-4 sm:gap-5 min-w-0">
          <div class="btn-open-player-card relative h-12 w-12 shrink-0 rounded-full border cursor-pointer group transition-transform active:scale-95"
               style="background-color: #111b28; border-color: #253142;"
               title="Klik untuk melihat profil <?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?>">
            <div class="h-full w-full rounded-full overflow-hidden flex items-center justify-center <?= $isSelf ? 'lobby-self-avatar' : '' ?>" style="background-color: #1a2636; color: #9ba5b4;">
              <?php if ($avatarSrc !== ''): ?>
                <img src="<?= htmlspecialchars($avatarSrc, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?>" class="w-full h-full object-cover" />
              <?php else: ?>
                <i class="ph-fill ph-user text-2xl group-hover:text-white transition-colors"></i>
              <?php endif; ?>
            </div>
            <div class="absolute bottom-0 right-0 h-3 w-3 rounded-full border-2" style="background-color: #19d66b; border-color: #111b28;"></div>
          </div>
          <div class="min-w-0 flex flex-col justify-center">
            <h4 class="text-[15px] font-bold text-white leading-tight truncate flex items-center gap-2.5 mb-1.5">
              <span class="btn-open-player-card hover:underline cursor-pointer <?= $isSelf ? 'lobby-self-name' : '' ?>" title="Klik untuk melihat profil">
                <?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?>
              </span>
              <?php if ($isSelf): ?>
              <span class="text-[10px] font-semibold text-muted">(Anda)</span>
              <?php endif; ?>
              <?php if ($isLeaderOrHost): ?>
              <span class="badge-host player-host-tag" title="Host Sesi">Host</span>
              <?php endif; ?>
            </h4>
            <span class="text-[12px] font-medium" style="color: #9ba5b4;">
              <?= htmlspecialchars($p['rank'], ENT_QUOTES, 'UTF-8') ?>
            </span>
          </div>
        </div>

        <!-- Status Ready & Dropdown Titik Tiga -->
        <div class="flex items-center gap-3.5 shrink-0">
          <?php if ($isSelf): ?>
          <button
            type="button"
            class="btn-toggle-my-ready inline-flex items-center gap-2 px-3.5 py-1.5 rounded-md text-xs font-semibold border transition-all select-none cursor-pointer active:scale-95 shadow-sm"
            data-ready="<?= !empty($p['isReady']) ? '1' : '0' ?>"
            data-is-user="1"
            style="
              background-color: <?= !empty($p['isReady']) ? 'rgba(25, 214, 107, 0.1)' : 'rgba(35, 45, 57, 0.4)' ?>;
              color: <?= !empty($p['isReady']) ? '#19d66b' : '#9ba5b4' ?>;
              border-color: <?= !empty($p['isReady']) ? 'rgba(25, 214, 107, 0.35)' : '#253142' ?>;
            "
            title="Klik untuk mengubah status kesiapan Anda"
          >
            <span class="ready-dot lobby-ready-dot" style="background-color: <?= !empty($p['isReady']) ? '#19d66b' : '#526071' ?>;"></span>
            <span class="ready-label"><?= !empty($p['isReady']) ? 'Saya Siap' : 'Belum Siap' ?></span>
          </button>
          <?php else: ?>
          <div class="inline-flex items-center gap-2 text-xs font-medium">
            <span class="lobby-ready-dot" style="background-color: <?= !empty($p['isReady']) ? '#19d66b' : '#526071' ?>;"></span>
            <span class="ready-label" style="color: <?= !empty($p['isReady']) ? '#19d66b' : '#7e8c9f' ?>;">
              <?= !empty($p['isReady']) ? 'Siap' : 'Menunggu' ?>
            </span>
          </div>
          <?php endif; ?>

          <?php if (!$isSelf): ?>
          <div class="relative player-dropdown-container">
            <button
              type="button"
              class="btn-player-menu"
              title="Opsi Pemain"
            >
              <i class="ph-bold ph-dots-three-vertical text-lg"></i>
            </button>

            <div class="player-dropdown-menu hidden">
              <button type="button" class="player-dropdown-item btn-view-profile-menu">
                <i class="ph ph-user"></i>
                <span>Lihat Profil</span>
              </button>

              <button
                type="button"
                class="player-dropdown-item btn-send-dm-menu"
                data-name="<?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?>"
              >
                <i class="ph ph-chat-circle-dots"></i>
                <span>Kirim Pesan</span>
              </button>

              <?php if ($isHost): ?>
              <div class="player-dropdown-divider"></div>

              <button
                type="button"
                class="player-dropdown-item btn-transfer-host-menu"
                data-user-id="<?= (int) $p['user_id'] ?>"
                data-name="<?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?>"
              >
                <i class="ph ph-arrows-clockwise text-muted"></i>
                <span>Alihkan Host</span>
              </button>

              <button
                type="button"
                class="player-dropdown-item danger btn-kick-player-menu"
                data-user-id="<?= (int) $p['user_id'] ?>"
                data-name="<?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?>"
              >
                <i class="ph ph-user-minus"></i>
                <span>Keluarkan dari Tim</span>
              </button>
              <?php endif; ?>
            </div>
          </div>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>

      <?php
        $totalSlotCount   = (int) $sesi['total_slot'];
        $currentFilled    = count($pesertaLobby);
        $emptySlotsNeeded = max(0, $totalSlotCount - $currentFilled);
      ?>
      <div id="empty-slots-container" class="flex flex-col gap-3">
        <?php for ($s = 0; $s < $emptySlotsNeeded; $s++): ?>
        <div class="empty-slot-row flex items-center justify-between p-4 sm:p-4.5 rounded-xl border border-dashed" style="border-color: #1e2a38; background-color: rgba(13, 22, 34, 0.3);">
          <div class="flex items-center gap-4 sm:gap-5 min-w-0">
            <div class="h-12 w-12 shrink-0 rounded-full border border-dashed flex items-center justify-center" style="border-color: #263547; background-color: #101824; color: #475569;">
              <i class="ph ph-user text-xl"></i>
            </div>
            <div class="min-w-0">
              <span class="text-sm font-semibold" style="color: #64748b;">Slot Kosong</span>
            </div>
          </div>
          <span class="lobby-slot-avail-badge">Tersedia</span>
        </div>
        <?php endfor; ?>
      </div>
    </div>
  </div>

  <!-- 3 Bottom Cards -->
  <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <!-- Card 1: Pengaturan Sesi -->
    <div class="rounded-xl border p-4 sm:p-5 flex flex-col gap-3 shadow-md" style="background-color: #0d1622; border-color: #232d39;">
      <h3 class="text-[12px] font-bold text-white tracking-wider uppercase">Pengaturan Sesi</h3>
      <ul class="flex flex-col gap-2.5 text-[12px]">
        <li class="flex items-center justify-between">
          <span style="color: #9ba5b4;" class="font-medium">Join</span>
          <span id="lobby-join-rule" class="text-white font-semibold"><?= htmlspecialchars($sesi['join_rule'] ?: '-', ENT_QUOTES, 'UTF-8') ?></span>
        </li>
        <li class="flex items-center justify-between">
          <span style="color: #9ba5b4;" class="font-medium">Jam Mulai</span>
          <span id="lobby-jam-mulai" class="<?= $sesi['jam_mulai'] !== '' ? 'text-white font-semibold' : 'text-muted italic' ?>"><?= htmlspecialchars($sesi['jam_mulai'] !== '' ? $sesi['jam_mulai'] : 'Belum diatur', ENT_QUOTES, 'UTF-8') ?></span>
        </li>
        <li class="flex items-center justify-between">
          <span style="color: #9ba5b4;" class="font-medium">Jam Selesai</span>
          <span id="lobby-jam-selesai" class="<?= $sesi['jam_selesai'] !== '' ? 'text-white font-semibold' : 'text-muted italic' ?>"><?= htmlspecialchars($sesi['jam_selesai'] !== '' ? $sesi['jam_selesai'] : 'Belum diatur', ENT_QUOTES, 'UTF-8') ?></span>
        </li>
        <li class="flex items-center justify-between">
          <span style="color: #9ba5b4;" class="font-medium">Host</span>
          <span id="lobby-leader" class="text-white font-semibold <?= $isHost ? 'lobby-self-name' : '' ?>"><?= htmlspecialchars($sesi['host'] ?? '-', ENT_QUOTES, 'UTF-8') ?></span>
        </li>
      </ul>
    </div>

    <!-- Card 2: Aturan Sesi -->
    <div class="rounded-xl border p-4 sm:p-5 flex flex-col gap-3 shadow-md" style="background-color: #0d1622; border-color: #232d39;">
      <h3 class="text-[12px] font-bold text-white tracking-wider uppercase">Aturan Sesi</h3>
      <ul id="lobby-aturan-list" class="flex flex-col gap-2 text-[12px] font-medium" style="color: #9ba5b4;">
        <?php if (empty($sesi['aturan_sesi'])): ?>
          <li class="flex items-center gap-2 italic text-[12px]" style="color: #64748b;">
            <span class="h-1.5 w-1.5 rounded-full shrink-0" style="background-color: #475569;"></span>
            <span>Tidak ada aturan khusus</span>
          </li>
        <?php else: ?>
          <?php foreach ($sesi['aturan_sesi'] as $aturan): ?>
          <li class="flex items-center gap-2">
            <span class="h-1.5 w-1.5 rounded-full shrink-0" style="background-color: <?= $themeColor ?>;"></span>
            <span class="text-white/90"><?= htmlspecialchars($aturan, ENT_QUOTES, 'UTF-8') ?></span>
          </li>
          <?php endforeach; ?>
        <?php endif; ?>
      </ul>
    </div>

    <!-- Card 3: Aturan Dinamis Game / Olahraga -->
    <div class="rounded-xl border p-4 sm:p-5 flex flex-col gap-3 shadow-md" style="background-color: #0d1622; border-color: #232d39;">
      <h3 class="text-[12px] font-bold text-white tracking-wider uppercase">
        Aturan <?= htmlspecialchars($sesi['game'], ENT_QUOTES, 'UTF-8') ?>
      </h3>
      <ul class="flex flex-col gap-2.5 text-[12px]">
        <?php foreach ($currentGameFields as $f):
          $fname = (string) $f['name'];
          $val   = $savedSpecs[$fname] ?? '';
          if ($val === '' && in_array($fname, ['kebutuhan_slot', 'jumlah_pemain'], true)) {
            $val = (string) $sesi['total_slot'];
          }
          $displayVal = ($val !== '' && $val !== null) ? (string) $val : 'Bebas';
        ?>
        <li class="flex items-center justify-between gap-3">
          <span style="color: #9ba5b4;" class="font-medium truncate"><?= htmlspecialchars($f['label'], ENT_QUOTES, 'UTF-8') ?></span>
          <span id="lobby-spec-<?= htmlspecialchars($fname, ENT_QUOTES, 'UTF-8') ?>" class="text-white font-semibold truncate text-right">
            <?= htmlspecialchars($displayVal, ENT_QUOTES, 'UTF-8') ?>
          </span>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>

</div>
