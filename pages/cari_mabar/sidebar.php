<!-- LEFT SIDEBAR -->
      <aside id="mobile-filter-sidebar" aria-label="Filter sesi mabar" class="w-[260px] shrink-0 flex flex-col gap-6 py-6 overflow-y-auto hide-scrollbar scrim-sidebar-fixed" style="width: 260px; min-width: 260px; max-width: 260px;">
        <div class="mobile-filter-drawer-header">
          <span>Filter dan buat sesi</span>
          <button type="button" data-close-mobile-filter aria-label="Tutup filter">
            <i class="ph ph-x" aria-hidden="true"></i>
            <span>Tutup</span>
          </button>
        </div>
        <div
          id="sidebar-cari-sesi"
          class="w-[260px] max-w-[260px] shrink-0 flex flex-col border-2 p-3 rounded-md box-border"
          style="border-color: #232d39; width: 260px; max-width: 260px;"
        >
          <h2
            class="text-[11px] font-bold tracking-[0.15em] text-white uppercase"
          >
            Temukan Pertandingan
          </h2>

          <!-- Categories -->
          <div class="flex flex-col gap-3 mt-4">
            <h2
              class="text-[11px] font-bold tracking-[0.15em] text-white uppercase"
            >
              Kategori
            </h2>
            <div class="flex flex-col gap-2">
              <button
                type="button"
                class="filter-tab flex h-9 items-center justify-center gap-2 rounded-md border border-red bg-card-alt text-[12px] font-semibold text-white transition-colors hover:border-red hover:text-white cursor-pointer"
                data-group="category"
                data-category="all"
              >
                <i class="ph-fill ph-squares-four text-base"></i>
                Semua Kategori
              </button>
              <div class="grid grid-cols-2 gap-2">
                <button
                  type="button"
                  class="filter-tab flex h-11 items-center justify-center gap-2 rounded-md border border-border text-[12px] font-semibold text-muted transition-colors hover:border-red hover:text-white cursor-pointer"
                  data-group="category"
                  data-category="esports"
                >
                  <i class="ph-fill ph-game-controller text-lg"></i>
                  Esports
                </button>
                <button
                  type="button"
                  class="filter-tab flex h-11 items-center justify-center gap-2 rounded-md border border-border text-[12px] font-semibold text-muted transition-colors hover:border-[#19d66b] hover:text-white cursor-pointer"
                  data-group="category"
                  data-category="olahraga"
                >
                  <i class="ph-fill ph-basketball text-lg"></i>
                  Olahraga
                </button>
              </div>
            </div>
          </div>

          <!-- Game Select Component -->
          <div class="game-dropdown-wrapper">
            <?php require __DIR__ . '/../../include/game_dropdown.php'; ?>
          </div>

          <!-- Sport Select Component -->
          <div class="sport-dropdown-wrapper hidden">
            <?php require __DIR__ . '/../../include/sport_dropdown.php'; ?>
          </div>

          <!-- City Combobox -->
          <div class="flex flex-col gap-3 mt-6">
            <h2 class="text-[11px] font-bold tracking-[0.15em] text-white uppercase">Kota</h2>
            <?php require __DIR__ . '/../../include/city_combobox.php'; ?>
          </div>

          <!-- Checkbox Filter Slot Tersedia (Custom Styled Dark Checkbox) -->
          <div class="mt-5 pt-3 " style="color: #232d39; padding: 5px;">
            <label class="custom-checkbox-label">
              <input
                type="checkbox"
                id="filter-slot-tersedia"
                class="custom-checkbox"
              />
              <span class="text-[11.5px] text-muted leading-tight hover:text-white transition-colors">
                Hanya sesi yang masih ada slot
              </span>
            </label>
          </div>

          <!-- CTA -->
          <button
            id="find-session"
            class="mt-3 flex w-full items-center justify-center gap-2 rounded-md border border-red bg-transparent py-3 text-[13px] font-semibold text-red transition-all active:scale-[0.98] hover-fill-esports cursor-pointer"
          >
            <!-- <i class="ph ph-plus text-lg font-bold"></i> -->
            Cari Sesi
          </button>
        </div>

        <!-- Buat Sesi -->
        <div id="sidebar-buat-sesi" class="w-[260px] max-w-[260px] shrink-0 flex flex-col border-2 p-3 rounded-md box-border" style="border-color: #232d39; width: 260px; max-width: 260px;">
          <div class="flex flex-col gap-3 mt-1">
            <h2
              class="text-[11px] font-bold tracking-[0.15em] text-white uppercase"
            >
              Buat Sesi
            </h2>
            <div class="grid grid-cols-2 gap-2">
              <button
                class="filter-tab flex h-11 items-center justify-center gap-2 rounded-md border border-red bg-card-alt text-[12px] font-semibold transition-color hover:border hover:border-red  hover:text-white"
                data-group="category"
                data-category="esports"
              >
                <i class="ph-fill ph-game-controller text-lg"></i>
                Esports
              </button>
              <button
                class="filter-tab flex h-11 items-center justify-center gap-2 rounded-md border border-border text-[12px] font-semibold text-muted transition-colors hover:border-[#19d66b] hover:text-white"
                data-group="category"
                data-category="olahraga"
              >
                <i class="ph-fill ph-basketball text-lg"></i>
                Olahraga
              </button>
            </div>
          </div>

          <div class="flex flex-col gap-3 mt-6">
            <h2
              class="text-[11px] font-bold tracking-[0.15em] text-white uppercase"
            >
              NAMA SESI
            </h2>
            <input
              id="buat-sesi-nama"
              type="text"
              placeholder="Masukkan nama sesi"
              class="h-11 w-full rounded-md border border-border bg-card-alt px-3 text-[13px] text-white outline-none transition-colors focus:border-red placeholder:text-muted"
             maxlength="50"/>
          </div>

          <!-- Kebutuhan Slot Pemain (Stepper Flexbox Anti-Overlap) -->
          <div class="flex flex-col gap-3 mt-6">
            <div class="flex items-center justify-between">
              <h2 class="text-[11px] font-bold tracking-[0.15em] text-white uppercase">
                Kebutuhan Slot
              </h2>
              <span id="buat-sesi-slot-hint" class="text-[10px] text-muted font-normal lowercase">(2 - 5 pemain)</span>
            </div>
            
            <div class="slot-stepper-wrapper">
              <button
                type="button"
                id="btn-slot-minus"
                class="slot-stepper-btn"
                title="Kurang 1 Slot"
              >
                <i class="ph-bold ph-minus"></i>
              </button>

              <div class="slot-stepper-display">
                <i class="ph ph-users slot-stepper-icon"></i>
                <input
                  id="buat-sesi-slot"
                  type="number"
                  min="2"
                  max="5"
                  value="5"
                  class="slot-stepper-input"
                />
                <span class="slot-stepper-unit">pemain</span>
              </div>

              <button
                type="button"
                id="btn-slot-plus"
                class="slot-stepper-btn"
                title="Tambah 1 Slot"
              >
                <i class="ph-bold ph-plus"></i>
              </button>
            </div>
          </div>

          <div class="flex flex-col gap-3 mt-6">
            <div class="flex items-center justify-between">
              <h2 class="text-[11px] font-bold tracking-[0.15em] text-white uppercase">Kota</h2>
              <span id="buat-sesi-kota-hint" class="text-[10px] text-muted font-normal lowercase">(opsional / online)</span>
            </div>
            <?php require __DIR__ . '/../../include/city_combobox.php'; ?>
          </div>

          <!-- Game Select Component -->
          <div class="game-dropdown-wrapper">
            <?php require __DIR__ . '/../../include/game_dropdown.php'; ?>
          </div>

          <!-- Sport Select Component -->
          <div class="sport-dropdown-wrapper hidden">
            <?php require __DIR__ . '/../../include/sport_dropdown.php'; ?>
          </div>

          <button
            id="btn-buat-sesi"
            class="mt-5 flex w-full items-center justify-center gap-2 rounded-md border border-red bg-transparent py-3 text-[13px] font-semibold text-red transition-all hover-fill-esports cursor-pointer"
          >
            <i class="ph ph-plus text-lg font-bold"></i> Buat Sesi
          </button>
        </div>
      </aside>
