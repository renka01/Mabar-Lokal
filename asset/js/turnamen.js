document.addEventListener("DOMContentLoaded", () => {
  const timeTabs = document.querySelectorAll(".tournament-time-tab");
  const tournamentCards = document.querySelectorAll(".tournament-card-item");
  const sidebar = document.getElementById("sidebar-cari-turnamen");
  const countEl = document.getElementById("turnamen-filtered-count");
  const filteredEmptyEl = document.getElementById("turnamen-filtered-empty");
  const searchInput = document.getElementById("search-input");
  let searchDebounce = null;

  if (timeTabs.length && tournamentCards.length && sidebar) {
    let activeCategory = sidebar.querySelector(".turnamen-filter.active")?.dataset.category || "all";
    let activeTab = document.querySelector(".tournament-time-tab.active")?.dataset.tab || "semua";
    const categoryButtons = sidebar.querySelectorAll('.turnamen-filter[data-filter-group="category"]');
    const gameWrapper = sidebar.querySelector(".game-dropdown-wrapper");
    const sportWrapper = sidebar.querySelector(".sport-dropdown-wrapper");
    const cityInput = sidebar.querySelector(".city-combobox-input");
    const tournamentSections = document.querySelectorAll("#section-unggulan, #section-akandatang, #section-berlangsung, #section-selesai");
    const statusByTab = { akandatang: "upcoming", berlangsung: "live", selesai: "done" };
    const gameAliases = {
      "basket ball": "basket",
      basket: "basket",
      billiard: "biliar",
      biliar: "biliar",
      running: "lari",
      lari: "lari",
      "bulu tangkis": "badminton",
      badminton: "badminton"
    };

    const normalizeGame = (value) => {
      const game = String(value || "").toLowerCase().replace(/\s+/g, " ").trim();
      return gameAliases[game] || game;
    };

    const normalizeCity = (value) => String(value || "")
      .toLowerCase()
      .replace(/^(kota|kab\.?)\s+/, "")
      .replace(/\s+/g, " ")
      .trim();

    const nilaiDropdown = (wrapper) => {
      const value = wrapper?.querySelector(".dropdown-value");
      if (!value || value.classList.contains("text-muted")) return "";
      const selected = value.textContent.trim();
      if (selected === "Game lainnya...") {
        return wrapper?.querySelector(".dropdown-other-input")?.value.trim() || "";
      }
      return selected.includes("Pilih") || selected.includes("--") ? "" : selected;
    };

    const resetDropdown = (wrapper) => {
      const value = wrapper?.querySelector(".dropdown-value");
      const toggle = wrapper?.querySelector(".dropdown-toggle");
      if (!value || !toggle) return;

      const isSport = wrapper?.classList.contains("sport-dropdown-wrapper");
      value.textContent = isSport ? "Pilih Olahraga..." : "Pilih Game...";
      value.classList.remove("text-white");
      value.classList.add("text-muted");
      toggle.setAttribute("aria-expanded", "false");
      wrapper?.querySelector(".dropdown-menu")?.classList.add("hidden");

      const iconWrapper = toggle.querySelector(".dropdown-icon-wrapper");
      const placeholderIcon = toggle.querySelector(".dropdown-placeholder-icon");
      iconWrapper?.classList.add("hidden");
      if (placeholderIcon) {
        placeholderIcon.classList.remove("hidden");
        placeholderIcon.className = placeholderIcon.className.replace(
          "ph-pencil-simple",
          isSport ? "ph-basketball" : "ph-game-controller"
        );
      }

      wrapper?.querySelectorAll(".dropdown-option").forEach((option) => {
        option.classList.remove("active", "bg-border", "text-white");
        option.classList.add("text-muted");
        option.setAttribute("aria-selected", "false");
      });
      const otherInput = wrapper?.querySelector(".dropdown-other-input");
      otherInput?.classList.add("hidden");
      if (otherInput) otherInput.value = "";
    };

    const filterTournaments = () => {
      const selectedGame = normalizeGame(nilaiDropdown(activeCategory === "olahraga" ? sportWrapper : gameWrapper));
      const cityValue = cityInput?.value.trim().toLowerCase() || "";
      const onlineOnly = cityValue.includes("online") || cityValue.includes("bebas");
      const selectedCity = onlineOnly ? "" : normalizeCity(cityValue);
      const searchQuery = searchInput?.value.trim().toLowerCase() || "";
      let visible = 0;

      tournamentCards.forEach((card) => {
        const cardGame = normalizeGame(card.dataset.game);
        const cardCity = normalizeCity(card.dataset.kota);
        const cardPlace = `${card.dataset.kota || ""} ${card.dataset.lokasi || ""}`.toLowerCase();
        const cardSearch = (card.dataset.search || "").toLowerCase();
        let match = true;

        if (statusByTab[activeTab] && card.dataset.status !== statusByTab[activeTab]) match = false;
        if (match && activeCategory !== "all" && card.dataset.kategori !== activeCategory) match = false;
        if (match && selectedGame && !cardGame.includes(selectedGame)) match = false;
        if (match && onlineOnly && !cardPlace.includes("online")) match = false;
        if (match && selectedCity && !cardCity.includes(selectedCity)) match = false;
        if (match && searchQuery && !cardSearch.includes(searchQuery)) match = false;

        card.classList.toggle("hidden", !match);
        if (match) visible++;
      });

      if (countEl) countEl.textContent = String(visible);
      tournamentSections.forEach((section) => {
        const hasVisibleCard = [...section.querySelectorAll(".tournament-card-item")]
          .some((card) => !card.classList.contains("hidden"));
        section.classList.toggle("hidden", !hasVisibleCard);
      });
      filteredEmptyEl?.classList.toggle("hidden", visible !== 0);
    };

    const resetFilters = () => {
      if (searchInput) searchInput.value = "";
      clearTimeout(searchDebounce);
      searchDebounce = null;
      activeCategory = "all";
      activeTab = "semua";
      resetDropdown(gameWrapper);
      resetDropdown(sportWrapper);

      if (cityInput) {
        cityInput.value = "";
        cityInput.classList.remove("text-white");
        cityInput.classList.add("text-muted");
      }
      sidebar.querySelectorAll(".city-combobox-list").forEach((list) => {
        list.classList.add("hidden");
        list.replaceChildren();
      });
      const cityCaret = sidebar.querySelector(".city-combobox-caret");
      if (cityCaret) cityCaret.style.transform = "";

      timeTabs.forEach((tab) => {
        const active = tab.dataset.tab === activeTab;
        tab.classList.toggle("active", active);
        tab.classList.toggle("border-red", active);
        tab.classList.toggle("text-white", active);
        tab.classList.toggle("border-transparent", !active);
        tab.classList.toggle("text-muted", !active);
      });

      const defaultCategory = sidebar.querySelector('.turnamen-filter[data-category="all"]') || sidebar.querySelector('.turnamen-filter[data-category="esports"]');
      if (defaultCategory) defaultCategory.click();
      else filterTournaments();

      if (typeof window.tampilkanNotifikasi === "function") {
        window.tampilkanNotifikasi("Filter turnamen telah direset.", "sukses");
      }
    };

    timeTabs.forEach((tab) => {
      tab.addEventListener("click", () => {
        activeTab = tab.dataset.tab || "semua";
        timeTabs.forEach((item) => {
          const active = item === tab;
          item.classList.toggle("active", active);
          item.classList.toggle("border-red", active);
          item.classList.toggle("text-white", active);
          item.classList.toggle("border-transparent", !active);
          item.classList.toggle("text-muted", !active);
        });
        filterTournaments();
      });
    });

    categoryButtons.forEach((button) => {
      button.addEventListener("click", () => {
        activeCategory = button.dataset.category || "esports";
        setTimeout(filterTournaments, 0);
      });
    });

    [gameWrapper, sportWrapper].forEach((wrapper) => {
      wrapper?.querySelector(".dropdown-other-input")?.addEventListener("input", () => {
        if (!wrapper.classList.contains("hidden")) filterTournaments();
      });
    });

    document.getElementById("btn-cari-turnamen")?.addEventListener("click", () => {
      filterTournaments();
      if (typeof window.tampilkanNotifikasi === "function") {
        window.tampilkanNotifikasi("Menampilkan daftar turnamen sesuai filter.", "info");
      }
    });

    if (searchInput) {
      searchInput.addEventListener("input", () => {
        clearTimeout(searchDebounce);
        searchDebounce = setTimeout(filterTournaments, 220);
      });
      searchInput.addEventListener("keydown", (event) => {
        if (event.key !== "Enter") return;
        event.preventDefault();
        clearTimeout(searchDebounce);
        searchDebounce = null;
        filterTournaments();
      });
    }

    document.getElementById("btn-reset-turnamen")?.addEventListener("click", resetFilters);
    filterTournaments();
  }

  // 4. BUAT TURNAMEN DARI SIDEBAR -> POSTGRESQL (MENDUKUNG UPLOAD POSTER)
  const btnBuatTurnamen = document.getElementById("btn-submit-buat-turnamen");
  if (btnBuatTurnamen) {
    btnBuatTurnamen.addEventListener("click", async (e) => {
      e.preventDefault();

      const basePath = typeof window.MABAR_BASE_PATH === "string"
        ? window.MABAR_BASE_PATH
        : (window.location.pathname.includes("/pages/") ? "../../" : "");
      const auth = window.MABAR_AUTH || {};

      if (!auth.authenticated) {
        if (typeof window.tampilkanNotifikasi === "function") {
          window.tampilkanNotifikasi("Silakan masuk akun terlebih dahulu untuk membuat turnamen!", "error");
        }
        setTimeout(() => { window.location.href = `${basePath}pages/auth.php`; }, 750);
        return;
      }

      const namaInput = document.getElementById("input-nama-turnamen");
      const prizeInput = document.getElementById("input-prize-turnamen");
      const cityInput = document.querySelector("#sidebar-buat-turnamen .city-combobox-input");
      const tglMulai = document.getElementById("tanggal-mulai");
      const tglSelesai = document.getElementById("tanggal-selesai");
      const posterFileInput = document.getElementById("poster-upload");

      const namaVal = namaInput ? namaInput.value.trim() : "";
      const prizeVal = prizeInput && prizeInput.value.trim() ? prizeInput.value.trim() : "Gratis";
      const kotaVal = cityInput && cityInput.value.trim() ? cityInput.value.trim() : "Malang";

      let tanggalVal = "Pekan Ini";
      if (tglMulai && tglMulai.value.trim()) {
        tanggalVal = tglMulai.value.trim() + (tglSelesai && tglSelesai.value.trim() ? " - " + tglSelesai.value.trim() : "");
      }

      const activeCreateCat = document.querySelector('#sidebar-buat-turnamen .turnamen-filter.active')?.dataset.category || "esports";
      const isOlahraga = activeCreateCat === "olahraga";
      const categoryWrapper = document.querySelector(
        `#sidebar-buat-turnamen .${isOlahraga ? "sport" : "game"}-dropdown-wrapper`
      );
      const selectedOption = categoryWrapper?.querySelector(".dropdown-option.active");
      const customGameInput = categoryWrapper?.querySelector(".dropdown-other-input");
      let gameVal = "";
      if (selectedOption?.dataset.name === "__other__") {
        gameVal = customGameInput?.value.trim() || "";
      } else if (selectedOption) {
        gameVal = selectedOption.dataset.name || selectedOption.textContent.trim();
      }

      if (!namaVal) {
        if (namaInput) {
          namaInput.style.borderColor = "#ef233c";
          namaInput.focus();
          setTimeout(() => (namaInput.style.borderColor = ""), 2000);
        }
        if (typeof window.tampilkanNotifikasi === "function") {
          window.tampilkanNotifikasi("Harap masukkan Nama Turnamen terlebih dahulu!", "error");
        }
        return;
      }

      if (!gameVal) {
        const dropdownToggle = categoryWrapper?.querySelector(".dropdown-toggle");
        dropdownToggle?.classList.add("border-red");
        dropdownToggle?.click();
        customGameInput?.classList.remove("hidden");
        customGameInput?.focus();
        if (typeof window.tampilkanNotifikasi === "function") {
          window.tampilkanNotifikasi("Silakan pilih game atau olahraga terlebih dahulu!", "error");
        }
        return;
      }
      categoryWrapper?.querySelector(".dropdown-toggle")?.classList.remove("border-red");

      const prevHtml = btnBuatTurnamen.innerHTML;
      btnBuatTurnamen.disabled = true;
      btnBuatTurnamen.innerHTML = `<i class="ph ph-circle-notch animate-spin text-base"></i><span>Membuat Turnamen...</span>`;

      try {
        const formData = new FormData();
        formData.append("category", activeCreateCat);
        formData.append("title", namaVal);
        formData.append("game", gameVal);
        formData.append("city", kotaVal);
        formData.append("schedule_text", tanggalVal);
        formData.append("prize_pool", prizeVal);
        if (posterFileInput && posterFileInput.files && posterFileInput.files[0]) {
          formData.append("poster", posterFileInput.files[0]);
        }

        const res = await fetch(`${basePath}api/tournaments/create.php`, {
          method: "POST",
          credentials: "same-origin",
          body: formData
        });
        const data = await res.json();
        if (!res.ok || !data || data.ok === false) {
          throw new Error((data && data.message) || "Gagal membuat turnamen baru.");
        }

        if (typeof window.tampilkanNotifikasi === "function") {
          window.tampilkanNotifikasi(data.message || "Turnamen berhasil dibuat!", "sukses");
        }

        const detailPrefix = window.location.pathname.includes("/pages/turnamen/") ? "" : "pages/turnamen/";
        window.location.href = detailPrefix + (data.redirect || ("detail.php?id=" + encodeURIComponent(data.slug)));
      } catch (err) {
        btnBuatTurnamen.disabled = false;
        btnBuatTurnamen.innerHTML = prevHtml;
        if (typeof window.tampilkanNotifikasi === "function") {
          window.tampilkanNotifikasi(err.message || "Gagal membuat turnamen.", "error");
        }
      }
    });
  }

  // 5. UPLOAD POSTER PREVIEW DI SIDEBAR BUAT TURNAMEN
  const posterInput = document.getElementById("poster-upload");
  const posterPreview = document.getElementById("poster-preview");
  const posterPlaceholder = document.getElementById("poster-placeholder");
  const posterRemove = document.getElementById("poster-remove");

  if (posterInput && posterPreview && posterPlaceholder) {
    posterInput.addEventListener("change", function () {
      const file = this.files && this.files[0];
      if (!file) return;

      if (file.size > 5 * 1024 * 1024) {
        if (typeof window.tampilkanNotifikasi === "function") {
          window.tampilkanNotifikasi("Ukuran file poster maksimal 5MB!", "error");
        }
        this.value = "";
        return;
      }

      const reader = new FileReader();
      reader.onload = function (e) {
        posterPreview.src = e.target.result;
        posterPreview.classList.remove("hidden");
        posterPlaceholder.classList.add("hidden");
        if (posterRemove) posterRemove.classList.remove("hidden");
      };
      reader.readAsDataURL(file);
    });

    if (posterRemove) {
      posterRemove.addEventListener("click", function (e) {
        e.preventDefault();
        e.stopPropagation();
        posterInput.value = "";
        posterPreview.src = "";
        posterPreview.classList.add("hidden");
        posterPlaceholder.classList.remove("hidden");
        posterRemove.classList.add("hidden");
      });
    }
  }

  const boardEl = document.getElementById("challonge-board");
  if (boardEl) {
    const trnData = window.MABAR_TOURNAMENT_DATA || {};
    if (trnData.bracket && Array.isArray(trnData.bracket.rounds) && trnData.bracket.rounds.length > 0) {
      currentBracketState = trnData.bracket;
      sanitizeAndSyncBracketState(currentBracketState.rounds);
      const tc = Number(currentBracketState.teamCount) || 8;
      const selectEl = document.getElementById("bracket-team-count-select");
      if (selectEl) selectEl.value = String(tc);
      renderBracketUI(getBracketRoundNames(tc));
    } else {
      const selectEl = document.getElementById("bracket-team-count-select");
      const rawMax = Number(trnData.maxTeams) || 16;
      const fallbackCount = rawMax <= 4 ? 4 : (rawMax <= 8 ? 8 : 16);
      const defaultCount = parseInt(selectEl?.value || String(fallbackCount), 10) || fallbackCount;
      if (selectEl) selectEl.value = String(defaultCount);
      window.regenerateBracket(defaultCount, false);
    }
  }

  // 7. UPLOAD / GANTI POSTER OLEH HOST DI TAB PENGATURAN -> SERVER (asset/uploads/posters/)
  const editPosterUpload = document.getElementById("edit-poster-upload");
  if (editPosterUpload) {
    editPosterUpload.addEventListener("change", async function () {
      const file = this.files && this.files[0];
      if (!file) return;

      if (file.size > 5 * 1024 * 1024) {
        if (typeof window.tampilkanNotifikasi === "function") {
          window.tampilkanNotifikasi("Ukuran file poster maksimal 5MB!", "error");
        }
        this.value = "";
        return;
      }

      const basePath = typeof window.MABAR_BASE_PATH === "string" ? window.MABAR_BASE_PATH : "../../";
      const slug = window.MABAR_TOURNAMENT_DATA?.slug || new URLSearchParams(window.location.search).get("id") || "";
      const previewUrl = URL.createObjectURL(file);

      const applyPosterSrc = (src) => {
        ["detail-trn-poster-img", "modal-poster-img", "full-poster-preview-img", "edit-poster-preview"].forEach((id) => {
          const el = document.getElementById(id);
          if (el) el.src = src;
        });
      };

      applyPosterSrc(previewUrl);

      try {
        const formData = new FormData();
        formData.append("tournament_id", slug);
        formData.append("poster", file);

        const res = await fetch(`${basePath}api/tournaments/update.php`, {
          method: "POST",
          credentials: "same-origin",
          body: formData
        });
        const data = await res.json();
        if (!res.ok || !data || data.ok === false) {
          throw new Error((data && data.message) || "Gagal memperbarui poster.");
        }

        if (data.poster_path) {
          applyPosterSrc(basePath + data.poster_path);
        }
        if (typeof window.tampilkanNotifikasi === "function") {
          window.tampilkanNotifikasi(data.message || "Poster turnamen berhasil diperbarui!", "sukses");
        }
      } catch (err) {
        if (typeof window.tampilkanNotifikasi === "function") {
          window.tampilkanNotifikasi(err.message || "Gagal mengunggah poster turnamen.", "error");
        }
      } finally {
        URL.revokeObjectURL(previewUrl);
        this.value = "";
      }
    });
  }
});

// Tab Switcher
window.switchDetailTab = function (tabKey) {
  document.querySelectorAll(".trn-nav-tab").forEach((tab) => {
    tab.classList.remove("active", "border-red", "text-white");
    tab.classList.add("border-transparent", "text-muted");
  });

  const activeBtn = document.getElementById(`tab-btn-${tabKey}`);
  if (activeBtn) {
    activeBtn.classList.add("active", "border-red", "text-white");
    activeBtn.classList.remove("border-transparent", "text-muted");
  }

  document.querySelectorAll(".trn-tab-content").forEach((view) => {
    view.classList.add("hidden");
  });

  const activeView = document.getElementById(`view-tab-${tabKey}`);
  if (activeView) {
    activeView.classList.remove("hidden");
  }
};

function getLiveBracketTeamPool(teamCount) {
  const realTeams = Array.isArray(window.MABAR_TOURNAMENT_DATA?.teamNames)
    ? [...window.MABAR_TOURNAMENT_DATA.teamNames]
    : [];
  const pool = [];
  for (let i = 0; i < teamCount; i++) {
    pool.push(realTeams[i] || `Slot Tim #${i + 1}`);
  }
  return pool;
}

async function persistBracketIfHost(rollbackState = null) {
  const trnData = window.MABAR_TOURNAMENT_DATA || {};
  if (!trnData.isHost || !trnData.slug) return true;
  const basePath = typeof window.MABAR_BASE_PATH === "string" ? window.MABAR_BASE_PATH : "../../";
  try {
    const res = await fetch(`${basePath}api/tournaments/update.php`, {
      method: "POST",
      headers: { "Content-Type": "application/json", Accept: "application/json" },
      credentials: "same-origin",
      body: JSON.stringify({
        tournament_id: trnData.slug,
        bracket: currentBracketState
      })
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
      if (typeof window.tampilkanNotifikasi === "function") {
        window.tampilkanNotifikasi(data.message || "Gagal menyimpan perubahan bagan.", "error");
      }
      if (rollbackState) {
        currentBracketState = rollbackState;
        const selectEl = document.getElementById("bracket-team-count-select");
        if (selectEl) selectEl.value = String(currentBracketState.teamCount);
        renderBracketUI(getBracketRoundNames(currentBracketState.teamCount));
      }
      return false;
    }

    if (data.data) {
      if (typeof data.data.max_teams === "number") {
        trnData.maxTeams = data.data.max_teams;
      }
      if (typeof data.data.tim === "string" && data.data.tim !== "") {
        const headerSlot = document.getElementById("detail-trn-slot-value");
        const tabCap = document.getElementById("detail-trn-capacity-value");
        if (headerSlot) headerSlot.textContent = data.data.tim;
        if (tabCap) tabCap.textContent = data.data.tim;
      }
    }
    return true;
  } catch (e) {
    return false;
  }
}

let currentBracketState = {
  teamCount: 8,
  rounds: []
};

// Generator Bagan Single Elimination (Challonge Engine)
window.regenerateBracket = function (teamCount = 8, shouldPersist = true) {
  const board = document.getElementById("challonge-board");
  if (!board) return;

  const previousState = shouldPersist ? JSON.parse(JSON.stringify(currentBracketState)) : null;
  currentBracketState.teamCount = teamCount;

  let roundNames = getBracketRoundNames(teamCount);

  const teams = getLiveBracketTeamPool(teamCount);
  const numRounds = roundNames.length;
  currentBracketState.rounds = [];

  let matchesInRound = teamCount / 2;
  for (let r = 0; r < numRounds; r++) {
    const roundMatches = [];
    for (let m = 0; m < matchesInRound; m++) {
      if (r === 0) {
        const t1 = teams[m * 2] || `Slot Tim #${m * 2 + 1}`;
        const t2 = teams[m * 2 + 1] || `Slot Tim #${m * 2 + 2}`;
        roundMatches.push({
          id: `r${r}-m${m}`,
          team1: t1,
          score1: 0,
          team2: t2,
          score2: 0,
          winner: null
        });
      } else {
        roundMatches.push({
          id: `r${r}-m${m}`,
          team1: `Pemenang M${m * 2 + 1}`,
          score1: 0,
          team2: `Pemenang M${m * 2 + 2}`,
          score2: 0,
          winner: null
        });
      }
    }
    currentBracketState.rounds.push(roundMatches);
    matchesInRound = matchesInRound / 2;
  }

  renderBracketUI(roundNames);
  if (shouldPersist) persistBracketIfHost(previousState);
};

function renderBracketUI(roundNames) {
  const board = document.getElementById("challonge-board");
  if (!board) return;

  const userRole = document.getElementById("tournament-detail-page")?.dataset?.userRole || 'visitor';
  const isHost = userRole === 'host';
  const isMember = userRole === 'member';
  const matchFormat = getTournamentMatchFormat();
  const winningScore = getTournamentWinningScore();

  board.innerHTML = "";

  currentBracketState.rounds.forEach((roundMatches, rIdx) => {
    const col = document.createElement("div");
    col.className = "challonge-round-col";

    const header = document.createElement("div");
    header.className = "challonge-round-header";
    header.innerHTML = `
      <span class="text-xs font-bold uppercase tracking-wider text-white">${roundNames[rIdx]}</span>
      <span class="text-[10px] text-muted block mt-0.5">${roundMatches.length} Pertandingan</span>
    `;
    col.appendChild(header);

    const matchesList = document.createElement("div");
    matchesList.className = "challonge-matches-list";

    roundMatches.forEach((match, mIdx) => {
      const matchNode = document.createElement("div");
      matchNode.className = "challonge-match-node";

      const isTeam1User = isMember && match.team1 === "Surabaya Wolves";
      const isTeam2User = isMember && match.team2 === "Surabaya Wolves";

      const team1UserClass = isTeam1User ? "user-team" : "";
      const team2UserClass = isTeam2User ? "user-team" : "";
      const readOnlyClass = !isHost ? "read-only" : "";
      const matchReady = isMatchReadyForScoring(match);
      const team1Title = isHost
        ? (!matchReady ? "Menunggu kedua tim terisi sebelum mengisi skor" : (match.winner === 1 ? "Menang • bisa koreksi skor" : `Atur poin untuk ${match.team1}`))
        : (isTeam1User ? "Tim Kamu (Surabaya Wolves)" : "");
      const team2Title = isHost
        ? (!matchReady ? "Menunggu kedua tim terisi sebelum mengisi skor" : (match.winner === 2 ? "Menang • bisa koreksi skor" : `Atur poin untuk ${match.team2}`))
        : (isTeam2User ? "Tim Kamu (Surabaya Wolves)" : "");

      matchNode.innerHTML = `
        <div class="challonge-match-meta">
          <span>Match ${mIdx + 1}</span>
          <span>${matchFormat}</span>
        </div>

        <div
          class="challonge-team-row ${match.winner === 1 ? 'winner' : ''} ${team1UserClass} ${readOnlyClass}"
          title="${team1Title}"
        >
          <span class="challonge-team-seed">${mIdx * 2 + 1}</span>
          <span class="challonge-team-name" title="${match.team1}">${match.team1} ${isTeam1User ? '<span class="text-[9px] px-1 rounded bg-emerald-500/20 text-emerald-400 font-bold ml-1">KITA</span>' : ''}</span>
      ${scoreControlHTML(match, rIdx, mIdx, 1, isHost, matchReady, winningScore)}
        </div>

        <div
          class="challonge-team-row ${match.winner === 2 ? 'winner' : ''} ${team2UserClass} ${readOnlyClass}"
          title="${team2Title}"
        >
          <span class="challonge-team-seed">${mIdx * 2 + 2}</span>
          <span class="challonge-team-name" title="${match.team2}">${match.team2} ${isTeam2User ? '<span class="text-[9px] px-1 rounded bg-emerald-500/20 text-emerald-400 font-bold ml-1">KITA</span>' : ''}</span>
      ${scoreControlHTML(match, rIdx, mIdx, 2, isHost, matchReady, winningScore)}
        </div>
      `;
      matchesList.appendChild(matchNode);
    });

    col.appendChild(matchesList);
    board.appendChild(col);
  });

  // Champion Column (Pemenang Akhir)
  const lastRound = currentBracketState.rounds[currentBracketState.rounds.length - 1];
  const finalMatch = lastRound ? lastRound[0] : null;
  const championTeam = finalMatch?.winner === 1 ? finalMatch.team1 : (finalMatch?.winner === 2 ? finalMatch.team2 : "Menunggu Hasil");

  const champCol = document.createElement("div");
  champCol.className = "challonge-round-col";
  champCol.innerHTML = `
    <div class="challonge-round-header">
      <span class="text-xs font-bold uppercase tracking-wider text-[#F9A826]">Pemenang Turnamen</span>
      <span class="text-[10px] text-muted block mt-0.5">Juara 1 Resmi</span>
    </div>
    <div class="challonge-matches-list">
      <div class="challonge-champion-card">
        <i class="ph-fill ph-trophy text-4xl text-[#F9A826]"></i>
        <span class="text-[11px] font-bold tracking-widest text-[#F9A826] uppercase">CHAMPION</span>
        <h4 class="text-[17px] font-extrabold text-white">${championTeam}</h4>
        <span class="text-xs text-muted">Juara 1</span>
      </div>
    </div>
  `;
  board.appendChild(champCol);
}

function isBracketPlaceholderTeam(teamName) {
  const clean = String(teamName || "").trim();
  return !clean || /^Slot Tim #\d+$/i.test(clean) || /^Pemenang M\d+$/i.test(clean);
}

function isMatchReadyForScoring(match) {
  return Boolean(match) && !isBracketPlaceholderTeam(match.team1) && !isBracketPlaceholderTeam(match.team2);
}

function getBracketRoundNames(teamCount) {
  if (teamCount === 16) return ["Babak 16 Besar", "Perempat Final", "Semifinal", "Grand Final"];
  if (teamCount === 8) return ["Perempat Final", "Semifinal", "Grand Final"];
  return ["Semifinal", "Grand Final"];
}

function getMaxScoreForTeam(match, teamNum, winningScore) {
  if (!isMatchReadyForScoring(match)) return 0;
  const opponentScore = teamNum === 1 ? (Number(match.score2) || 0) : (Number(match.score1) || 0);
  return opponentScore >= winningScore ? Math.max(0, winningScore - 1) : winningScore;
}

function sanitizeAndSyncBracketState(rounds) {
  if (!Array.isArray(rounds)) return;
  const winningScore = getTournamentWinningScore();

  for (let rIdx = 0; rIdx < rounds.length; rIdx++) {
    const round = rounds[rIdx];
    if (!Array.isArray(round)) continue;

    for (let mIdx = 0; mIdx < round.length; mIdx++) {
      const match = round[mIdx];
      if (!match) continue;

      if (!isMatchReadyForScoring(match)) {
        match.score1 = 0;
        match.score2 = 0;
        match.winner = null;
      } else {
        let s1 = Math.max(0, Math.min(winningScore, Math.trunc(Number(match.score1) || 0)));
        let s2 = Math.max(0, Math.min(winningScore, Math.trunc(Number(match.score2) || 0)));

        if (s1 >= winningScore && s2 >= winningScore) {
          if (match.winner === 2) {
            s2 = winningScore;
            s1 = Math.max(0, winningScore - 1);
          } else {
            s1 = winningScore;
            s2 = Math.max(0, winningScore - 1);
          }
        }

        match.score1 = s1;
        match.score2 = s2;
        match.winner = s1 >= winningScore ? 1 : (s2 >= winningScore ? 2 : null);
      }

      if (rIdx + 1 < rounds.length) {
        const nextMatchIdx = Math.floor(mIdx / 2);
        const nextMatch = rounds[rIdx + 1]?.[nextMatchIdx];
        if (nextMatch) {
          const slotKey = mIdx % 2 === 0 ? "team1" : "team2";
          const expectedTeam = match.winner === 1
            ? match.team1
            : (match.winner === 2 ? match.team2 : `Pemenang M${mIdx + 1}`);

          if (nextMatch[slotKey] !== expectedTeam) {
            nextMatch[slotKey] = expectedTeam;
            nextMatch.score1 = 0;
            nextMatch.score2 = 0;
            nextMatch.winner = null;
          }
        }
      }
    }
  }
}

function getTournamentMatchFormat() {
  const formatLabel = String(window.MABAR_TOURNAMENT_DATA?.formatLabel || 'Best of 3 (BO3)').toUpperCase();
  if (formatLabel.includes('BO1')) return 'BO1';
  if (formatLabel.includes('BO5') && !formatLabel.includes('BO3')) return 'BO5';
  return 'BO3';
}

function getTournamentWinningScore() {
  const matchFormat = getTournamentMatchFormat();
  return matchFormat === 'BO1' ? 1 : (matchFormat === 'BO5' ? 3 : 2);
}

function scoreControlHTML(match, roundIdx, matchIdx, teamNum, isHost, matchReady, winningScore) {
  const score = Number(teamNum === 1 ? match.score1 : match.score2) || 0;
  if (!isHost) return `<span class="challonge-team-score">${score}</span>`;
  const maxAllowed = getMaxScoreForTeam(match, teamNum, winningScore);
  const disabledMinus = !matchReady || score <= 0;
  const disabledPlus = !matchReady || score >= maxAllowed;
  return `
    <span class="challonge-score-controls">
      <button type="button" class="challonge-score-button" aria-label="Kurangi poin" title="${matchReady ? 'Kurangi poin' : 'Menunggu kedua tim terisi'}" ${disabledMinus ? 'disabled' : ''} onclick="adjustBracketScore(${roundIdx}, ${matchIdx}, ${teamNum}, -1)">−</button>
      <span class="challonge-team-score">${score}</span>
      <button type="button" class="challonge-score-button" aria-label="Tambah poin" title="${matchReady ? 'Tambah poin' : 'Menunggu kedua tim terisi'}" ${disabledPlus ? 'disabled' : ''} onclick="adjustBracketScore(${roundIdx}, ${matchIdx}, ${teamNum}, 1)">+</button>
    </span>
  `;
}

// Host mencatat tiap game; tim belum lengkap tidak bisa diskor, tim kalah tetap bisa diisi hingga target BO - 1.
window.adjustBracketScore = function (roundIdx, matchIdx, teamNum, delta) {
  const userRole = document.getElementById("tournament-detail-page")?.dataset?.userRole || 'visitor';
  if (userRole !== 'host') {
    if (typeof window.tampilkanNotifikasi === "function") {
      if (userRole === 'member') {
        window.tampilkanNotifikasi("Anda berada di mode tim peserta. Hanya Penyelenggara (Host) yang dapat menentukan pemenang.", "info");
      } else {
        window.tampilkanNotifikasi("Bagan resmi ini diperbarui langsung oleh panitia penyelenggara.", "info");
      }
    }
    return;
  }

  const round = currentBracketState.rounds[roundIdx];
  if (!round || !round[matchIdx]) return;

  const match = round[matchIdx];
  if (!isMatchReadyForScoring(match)) {
    if (typeof window.tampilkanNotifikasi === "function") {
      window.tampilkanNotifikasi("Skor baru dapat diisi setelah kedua slot tim terisi.", "info");
    }
    return;
  }
  if (teamNum !== 1 && teamNum !== 2) return;

  const scoreKey = teamNum === 1 ? 'score1' : 'score2';
  const winningScore = getTournamentWinningScore();
  const maxScore = getMaxScoreForTeam(match, teamNum, winningScore);
  const prevScore = Number(match[scoreKey] || 0);
  const nextScore = Math.max(0, Math.min(maxScore, prevScore + delta));
  if (nextScore === prevScore) return;

  const prevWinner = match.winner;
  match[scoreKey] = nextScore;
  sanitizeAndSyncBracketState(currentBracketState.rounds);

  renderBracketUI(getBracketRoundNames(currentBracketState.teamCount));
  persistBracketIfHost();

  if (match.winner !== null && match.winner !== prevWinner && typeof window.tampilkanNotifikasi === "function") {
    const winnerName = match.winner === 1 ? match.team1 : match.team2;
    window.tampilkanNotifikasi(`${winnerName} menang ${match.score1}-${match.score2} dan maju ke babak berikutnya!`, "sukses");
  }
};

// Acak Tim Bracket
window.shuffleBracketTeams = async function () {
  const confirmed = await window.konfirmasiModal({
    judul: "Acak posisi tim?",
    pesan: "Posisi tim di babak pertama akan diacak. Skor match dan hasil babak lanjutan akan direset.",
    teksYa: "Ya, Acak Tim",
    teksBatal: "Jangan Acak"
  });
  if (!confirmed) return;

  if (Array.isArray(window.MABAR_TOURNAMENT_DATA?.teamNames)) {
    window.MABAR_TOURNAMENT_DATA.teamNames.sort(() => Math.random() - 0.5);
  }
  window.regenerateBracket(currentBracketState.teamCount, true);
  if (typeof window.tampilkanNotifikasi === "function") {
    window.tampilkanNotifikasi("Seeding tim dalam bagan berhasil diacak & disimpan!", "sukses");
  }
};

// Reset Skor Bracket
window.resetBracketScores = async function () {
  const confirmed = await window.konfirmasiModal({
    judul: "Reset skor turnamen?",
    pesan: "Skor semua match dan hasil babak lanjutan akan dihapus. Susunan tim di babak pertama tetap dipertahankan.",
    teksYa: "Ya, Reset Skor",
    teksBatal: "Jangan Reset"
  });
  if (!confirmed) return;

  const teamCount = currentBracketState.teamCount;
  currentBracketState.rounds.forEach((round, roundIdx) => {
    round.forEach((match, matchIdx) => {
      match.score1 = 0;
      match.score2 = 0;
      match.winner = null;
      if (roundIdx > 0) {
        match.team1 = `Pemenang M${matchIdx * 2 + 1}`;
        match.team2 = `Pemenang M${matchIdx * 2 + 2}`;
      }
    });
  });
  const roundNames = teamCount === 16 ? ["Babak 16 Besar", "Perempat Final", "Semifinal", "Grand Final"] :
                     teamCount === 8 ? ["Perempat Final", "Semifinal", "Grand Final"] : ["Semifinal", "Grand Final"];
  renderBracketUI(roundNames);
  persistBracketIfHost();
  if (typeof window.tampilkanNotifikasi === "function") {
    window.tampilkanNotifikasi("Skor pertandingan bagan telah direset.", "sukses");
  }
};

window.verifikasiTimHost = async function (btn, teamId, teamName, isAccepted) {
  const row = btn.closest(".p-4");
  const basePath = typeof window.MABAR_BASE_PATH === "string" ? window.MABAR_BASE_PATH : "../../";
  const slug = window.MABAR_TOURNAMENT_DATA?.slug || document.getElementById("page-trn-id")?.value || "";

  btn.disabled = true;
  try {
    const res = await fetch(`${basePath}api/tournaments/verify_team.php`, {
      method: "POST",
      headers: { "Content-Type": "application/json", Accept: "application/json" },
      credentials: "same-origin",
      body: JSON.stringify({
        tournament_id: slug,
        team_id: teamId,
        accept: Boolean(isAccepted)
      })
    });
    const data = await res.json();
    if (!res.ok || !data || data.ok === false) {
      throw new Error((data && data.message) || "Gagal memverifikasi tim.");
    }

    if (row) {
      row.innerHTML = isAccepted
        ? `<div class="flex items-center gap-2 text-emerald-400 font-bold text-xs py-2"><i class="ph-bold ph-check-circle text-base"></i><span>Tim "${escapeHtml(teamName)}" telah disetujui &amp; masuk ke Roster resmi!</span></div>`
        : `<div class="flex items-center gap-2 text-red font-semibold text-xs py-2"><i class="ph-bold ph-x-circle text-base"></i><span>Pendaftaran tim "${escapeHtml(teamName)}" telah ditolak.</span></div>`;
    }

    if (typeof window.tampilkanNotifikasi === "function") {
      window.tampilkanNotifikasi(data.message || "Status pendaftar diperbarui.", isAccepted ? "sukses" : "error");
    }
    setTimeout(() => window.location.reload(), 650);
  } catch (err) {
    btn.disabled = false;
    if (typeof window.tampilkanNotifikasi === "function") {
      window.tampilkanNotifikasi(err.message || "Gagal memperbarui verifikasi.", "error");
    }
  }
};

window.batalTurnamenHost = function () {
  const basePath = typeof window.MABAR_BASE_PATH === "string" ? window.MABAR_BASE_PATH : "../../";
  const slug = window.MABAR_TOURNAMENT_DATA?.slug || document.getElementById("page-trn-id")?.value || "";

  window.konfirmasiModal({
    judul: "Batalkan Turnamen?",
    pesan: "Apakah Anda yakin ingin membatalkan dan menghapus turnamen ini secara permanen?",
    teksYa: "Ya, Batalkan"
  }).then(async (ya) => {
    if (!ya) return;
    try {
      const res = await fetch(`${basePath}api/tournaments/delete.php`, {
        method: "POST",
        headers: { "Content-Type": "application/json", Accept: "application/json" },
        credentials: "same-origin",
        body: JSON.stringify({ tournament_id: slug })
      });
      const data = await res.json();
      if (!res.ok || !data || data.ok === false) {
        throw new Error((data && data.message) || "Gagal menghapus turnamen.");
      }
      if (typeof window.tampilkanNotifikasi === "function") {
        window.tampilkanNotifikasi(data.message || "Turnamen berhasil dibatalkan.", "sukses");
      }
      setTimeout(() => { window.location.href = data.redirect || "index.php"; }, 450);
    } catch (err) {
      if (typeof window.tampilkanNotifikasi === "function") {
        window.tampilkanNotifikasi(err.message || "Gagal membatalkan turnamen.", "error");
      }
    }
  });
};

// ══════════════════════════════════════════════════════════════
// PENDAFTARAN TIM & SINKRONISASI KE ROSTER TIM
// ══════════════════════════════════════════════════════════════
function escapeHtml(str) {
  if (!str) return '';
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function escapeJs(str) {
  if (!str) return '';
  return String(str).replace(/'/g, "\\'").replace(/"/g, '\\"');
}

window.submitPendaftaranTurnamen = async function (e) {
  e.preventDefault();

  const basePath = typeof window.MABAR_BASE_PATH === "string" ? window.MABAR_BASE_PATH : "../../";
  const auth = window.MABAR_AUTH || {};
  if (!auth.authenticated) {
    if (typeof window.tampilkanNotifikasi === "function") {
      window.tampilkanNotifikasi("Silakan masuk akun terlebih dahulu untuk mendaftarkan tim!", "error");
    }
    setTimeout(() => { window.location.href = `${basePath}pages/auth.php`; }, 750);
    return;
  }

  const trnId        = document.getElementById("page-trn-id")?.value || window.MABAR_TOURNAMENT_DATA?.slug || "";
  const teamInput    = document.getElementById("reg-team-name");
  const captainInput = document.getElementById("reg-captain-name");
  const contactInput = document.getElementById("reg-captain-contact");
  const cityInput    = document.getElementById("reg-team-city") || document.querySelector("#reg-team-city-wrap .city-combobox-input");

  const rosterInputs = [...document.querySelectorAll('[data-roster-input="1"]')];
  const roster = rosterInputs.length > 0
    ? rosterInputs.map((el) => el.value.trim()).filter(Boolean)
    : [
        document.getElementById("reg-roster-1")?.value.trim() || captainInput?.value.trim() || "Kapten",
        document.getElementById("reg-roster-2")?.value.trim() || "",
        document.getElementById("reg-roster-3")?.value.trim() || "",
        document.getElementById("reg-roster-4")?.value.trim() || "",
        document.getElementById("reg-roster-5")?.value.trim() || ""
      ].filter(Boolean);

  const teamName    = teamInput?.value.trim() || "";
  const captainName = captainInput?.value.trim() || "";
  const contact     = contactInput?.value.trim() || "";
  const teamCity    = cityInput?.value.trim() || "";

  if (!teamCity || teamCity.toLowerCase().includes("online") || teamCity.toLowerCase().includes("bebas")) {
    cityInput?.focus();
    if (typeof window.tampilkanNotifikasi === "function") {
      window.tampilkanNotifikasi("Pilih kota / kabupaten domisili asli tim (tidak boleh Online).", "error");
    }
    return;
  }

  const btn = document.getElementById("btn-submit-reg-trn");
  const prevHtml = btn ? btn.innerHTML : "";
  if (btn) {
    btn.disabled = true;
    btn.innerHTML = `<i class="ph-bold ph-spinner animate-spin"></i> Menyimpan Tim...`;
  }

  try {
    const res = await fetch(`${basePath}api/tournaments/register_team.php`, {
      method: "POST",
      headers: { "Content-Type": "application/json", Accept: "application/json" },
      credentials: "same-origin",
      body: JSON.stringify({
        tournament_id: trnId,
        team_name: teamName,
        captain_name: captainName,
        captain_contact: contact,
        city: teamCity,
        roster
      })
    });
    const data = await res.json();
    if (!res.ok || !data || data.ok === false) {
      throw new Error((data && data.message) || "Gagal mengirim pendaftaran tim.");
    }

    if (typeof window.tampilkanNotifikasi === "function") {
      window.tampilkanNotifikasi(data.message || `Pendaftaran tim "${teamName}" berhasil!`, "sukses");
    }
    setTimeout(() => window.location.reload(), 550);
  } catch (err) {
    if (btn) {
      btn.disabled = false;
      btn.innerHTML = prevHtml || `<i class="ph-bold ph-paper-plane-tilt"></i> <span>Kirim Pendaftaran Tim</span>`;
    }
    if (typeof window.tampilkanNotifikasi === "function") {
      window.tampilkanNotifikasi(err.message || "Gagal mendaftarkan tim.", "error");
    }
  }
};

window.batalkanPendaftaranTim = function () {
  const basePath = typeof window.MABAR_BASE_PATH === "string" ? window.MABAR_BASE_PATH : "../../";
  const trnId = document.getElementById("page-trn-id")?.value || window.MABAR_TOURNAMENT_DATA?.slug || "";

  window.konfirmasiModal({
    judul: "Batalkan Pendaftaran?",
    pesan: "Apakah kamu yakin ingin membatalkan pendaftaran tim ini dan mendaftar ulang?",
    teksYa: "Ya, Batalkan"
  }).then(async (ya) => {
    if (!ya) return;
    try {
      const res = await fetch(`${basePath}api/tournaments/cancel_registration.php`, {
        method: "POST",
        headers: { "Content-Type": "application/json", Accept: "application/json" },
        credentials: "same-origin",
        body: JSON.stringify({ tournament_id: trnId })
      });
      const data = await res.json();
      if (!res.ok || !data || data.ok === false) {
        throw new Error((data && data.message) || "Gagal membatalkan pendaftaran.");
      }
      if (typeof window.tampilkanNotifikasi === "function") {
        window.tampilkanNotifikasi(data.message || "Pendaftaran tim dibatalkan.", "sukses");
      }
      setTimeout(() => window.location.reload(), 450);
    } catch (err) {
      if (typeof window.tampilkanNotifikasi === "function") {
        window.tampilkanNotifikasi(err.message || "Gagal membatalkan pendaftaran tim.", "error");
      }
    }
  });
};

// Auto pre-populate form pendaftaran dari profil user aktif
document.addEventListener("DOMContentLoaded", () => {
  const captainInput = document.getElementById("reg-captain-name");
  const phoneInput = document.getElementById("reg-captain-contact");
  const cityInput = document.getElementById("reg-team-city") || document.querySelector("#reg-team-city-wrap .city-combobox-input");
  const r1Input = document.getElementById("reg-roster-1");

  const authUser = window.MABAR_AUTH?.authenticated ? window.MABAR_AUTH.user : null;
  const savedUserName = authUser?.name || "";
  const savedPhone = authUser?.phone || "";
  const savedLocationRaw = (authUser?.city || "").trim();

  const normalizeCityOption = (loc) => {
    if (!loc || loc.toLowerCase() === "jawa timur" || loc.toLowerCase().includes("online") || loc.toLowerCase().includes("bebas")) return "";
    const kotaList = ["Surabaya", "Malang", "Kediri", "Blitar", "Madiun", "Mojokerto", "Probolinggo", "Pasuruan", "Batu"];
    const foundKota = kotaList.find((c) => c.toLowerCase() === loc.toLowerCase());
    if (foundKota) return "Kota " + foundKota;
    return loc;
  };
  const savedLocation = normalizeCityOption(savedLocationRaw);

  if (captainInput && !captainInput.value && savedUserName) {
    captainInput.value = savedUserName;
  }
  if (phoneInput && !phoneInput.value && savedPhone) {
    phoneInput.value = savedPhone;
  }
  if (cityInput) {
    cityInput.id = "reg-team-city";
    cityInput.required = true;
    cityInput.placeholder = "Pilih / cari kota tim...";
    if (!cityInput.value && savedLocation) {
      cityInput.value = savedLocation;
    }
  }
  if (r1Input && !r1Input.value && savedUserName) {
    r1Input.value = savedUserName;
  }

  if (captainInput && r1Input) {
    captainInput.addEventListener("input", () => {
      if (!r1Input.dataset.manual) {
        r1Input.value = captainInput.value;
      }
    });
    r1Input.addEventListener("input", () => {
      r1Input.dataset.manual = "1";
    });
  }
});

// Modal Lightbox Poster
window.bukaModalPoster = function () {
  const modal = document.getElementById("modal-poster-turnamen");
  if (modal) {
    modal.classList.remove("hidden");
    document.body.style.overflow = "hidden";
  }
};

window.tutupModalPoster = function () {
  const modal = document.getElementById("modal-poster-turnamen");
  if (modal) {
    modal.classList.add("hidden");
    document.body.style.overflow = "";
  }
};

document.addEventListener("keydown", (e) => {
  if (e.key === "Escape") {
    window.tutupModalPoster();
  }
});

window.simpanPengaturanTurnamenHost = async function (e) {
  e.preventDefault();

  const basePath     = typeof window.MABAR_BASE_PATH === "string" ? window.MABAR_BASE_PATH : "../../";
  const slug         = window.MABAR_TOURNAMENT_DATA?.slug || document.getElementById("page-trn-id")?.value || "";
  const namaInput    = document.getElementById("edit-trn-nama");
  const tanggalInput = document.getElementById("edit-trn-tanggal");
  const kotaInput    = document.getElementById("edit-trn-kota");
  const lokasiInput  = document.getElementById("edit-trn-lokasi");
  const prizeInput   = document.getElementById("edit-trn-prize");
  const biayaInput   = document.getElementById("edit-trn-biaya");
  const j1Input      = document.getElementById("edit-trn-j1");
  const j2Input      = document.getElementById("edit-trn-j2");
  const descInput    = document.getElementById("edit-trn-desc");
  const formatInput  = document.getElementById("edit-trn-format");

  const btnSimpan = document.getElementById("btn-simpan-pengaturan-trn");
  if (btnSimpan) {
    btnSimpan.disabled = true;
    btnSimpan.innerHTML = `<i class="ph-bold ph-spinner animate-spin"></i> Menyimpan...`;
  }

  try {
    const res = await fetch(`${basePath}api/tournaments/update.php`, {
      method: "POST",
      headers: { "Content-Type": "application/json", Accept: "application/json" },
      credentials: "same-origin",
      body: JSON.stringify({
        tournament_id: slug,
        title: namaInput?.value.trim() || "",
        schedule_text: tanggalInput?.value.trim() || "",
        city: kotaInput?.value.trim() || "",
        location: lokasiInput?.value.trim() || "",
        prize_pool: prizeInput?.value.trim() || "",
        fee_label: biayaInput?.value.trim() || "Gratis",
        prize_j1: j1Input?.value.trim() || "",
        prize_j2: j2Input?.value.trim() || "",
        format_label: formatInput?.value || "",
        description: descInput?.value.trim() || ""
      })
    });
    const data = await res.json();
    if (!res.ok || !data || data.ok === false) {
      throw new Error((data && data.message) || "Gagal menyimpan perubahan turnamen.");
    }

    const headerTitle   = document.getElementById("header-trn-title");
    const headerTanggal = document.getElementById("header-trn-tanggal");
    const headerLokasi  = document.getElementById("header-trn-lokasi");
    const headerPrize   = document.getElementById("header-trn-prize");
    const headerFormat  = document.getElementById("header-trn-format");
    const infoDesc      = document.getElementById("info-tab-desc");

    if (namaInput && headerTitle && namaInput.value.trim()) headerTitle.textContent = namaInput.value.trim();
    if (tanggalInput && headerTanggal && tanggalInput.value.trim()) headerTanggal.textContent = tanggalInput.value.trim();
    if (kotaInput && lokasiInput && headerLokasi) {
      const k = kotaInput.value.trim();
      const l = lokasiInput.value.trim();
      headerLokasi.textContent = k ? (l ? `${k} • ${l}` : k) : l;
    }
    if (prizeInput && headerPrize && prizeInput.value.trim()) headerPrize.textContent = prizeInput.value.trim();
    if (formatInput && headerFormat) headerFormat.textContent = formatInput.value;
    if (formatInput) {
      window.MABAR_TOURNAMENT_DATA.formatLabel = formatInput.value;
      sanitizeAndSyncBracketState(currentBracketState.rounds);
      renderBracketUI(getBracketRoundNames(currentBracketState.teamCount));
      persistBracketIfHost();
    }
    if (descInput && infoDesc && descInput.value.trim()) infoDesc.textContent = descInput.value.trim();

    if (typeof window.tampilkanNotifikasi === "function") {
      window.tampilkanNotifikasi(data.message || "Perubahan informasi turnamen berhasil disimpan!", "sukses");
    }
    window.switchDetailTab("bracket");
  } catch (err) {
    if (typeof window.tampilkanNotifikasi === "function") {
      window.tampilkanNotifikasi(err.message || "Gagal menyimpan perubahan.", "error");
    }
  } finally {
    if (btnSimpan) {
      btnSimpan.disabled = false;
      btnSimpan.innerHTML = `<i class="ph-bold ph-check"></i> <span>Simpan Perubahan</span>`;
    }
  }
};

// ══════════════════════════════════════════════════════════════
// MODAL PROFIL PEMAIN TURNAMEN (INTERAKSI KLIK ROSTER / KAPTEN)
// ══════════════════════════════════════════════════════════════
window.bukaProfilPemainTurnamen = function (nama, rank, isCaptain, teamNama, kota, isSelf, avatarUrl = "", targetUserId = 0, bannerUrl = "") {
  const modal = document.getElementById("modal-player-profile");
  if (!modal) return;

  const modalPlayerName = document.getElementById("modal-player-name");
  const modalPlayerRank = document.getElementById("modal-player-rank");
  const modalPlayerHostBadge = document.getElementById("modal-player-host-badge");
  const modalPlayerCity = document.getElementById("modal-player-city");
  const modalPlayerBio = document.getElementById("modal-player-bio");
  const modalPlayerAvatarImg = document.getElementById("modal-player-avatar-img");
  const modalPlayerAvatarIcon = document.getElementById("modal-player-avatar-icon");
  const modalPlayerBannerImg = document.getElementById("modal-player-banner-img");
  const modalPlayerBannerIcon = document.getElementById("modal-player-banner-icon");
  const modalPlayerInterests = document.getElementById("modal-player-interests");

  const authUser = window.MABAR_AUTH?.authenticated ? window.MABAR_AUTH.user : null;
  const savedUserName = (authUser?.name || localStorage.getItem("mabar_profile_name") || "Pemain").trim();
  const savedUserAvatarRaw = authUser?.avatar_path || localStorage.getItem("mabar_profile_avatar") || "";
  const cleanNama = String(nama || "").replace(/\s*\(You\)\s*$/i, "").trim();
  const isSelfPlayer = Boolean(
    isSelf ||
    String(nama || "").includes("(You)") ||
    (authUser && savedUserName && cleanNama.toLowerCase() === savedUserName.toLowerCase())
  );

  const rawAvatar = isSelfPlayer ? (savedUserAvatarRaw || avatarUrl) : avatarUrl;
  const rawBanner = isSelfPlayer
    ? (localStorage.getItem("mabar_profile_banner") || authUser?.banner_path || bannerUrl)
    : bannerUrl;
  const resolvedAvatar = rawAvatar && typeof window.mabarResolveAsset === "function"
    ? window.mabarResolveAsset(rawAvatar)
    : rawAvatar;
  const resolvedBanner = rawBanner && typeof window.mabarResolveAsset === "function"
    ? window.mabarResolveAsset(rawBanner)
    : rawBanner;

  if (modalPlayerBannerImg) {
    modalPlayerBannerImg.onerror = () => {
      modalPlayerBannerImg.classList.add("hidden");
      modalPlayerBannerImg.removeAttribute("src");
      modalPlayerBannerIcon?.classList.remove("hidden");
    };
    if (resolvedBanner) {
      modalPlayerBannerImg.src = resolvedBanner;
      modalPlayerBannerImg.classList.remove("hidden");
      modalPlayerBannerIcon?.classList.add("hidden");
    } else {
      modalPlayerBannerImg.classList.add("hidden");
      modalPlayerBannerImg.removeAttribute("src");
      modalPlayerBannerIcon?.classList.remove("hidden");
    }
  }

  if (modalPlayerName) modalPlayerName.textContent = isSelfPlayer ? (savedUserName || cleanNama || "Pemain Roster") : (nama || "Pemain Roster");
  if (modalPlayerRank) modalPlayerRank.textContent = rank || "Roster Kompetitif";
  if (modalPlayerCity) {
    const savedLoc = (authUser?.city || localStorage.getItem("mabar_profile_location") || "").trim();
    modalPlayerCity.textContent = (isSelfPlayer && savedLoc && savedLoc.toLowerCase() !== "jawa timur") ? savedLoc : (kota || "Malang");
  }

  if (modalPlayerHostBadge) {
    if (isCaptain) {
      modalPlayerHostBadge.textContent = "Kapten Tim";
      modalPlayerHostBadge.classList.remove("hidden");
    } else {
      modalPlayerHostBadge.classList.add("hidden");
    }
  }

  if (resolvedAvatar && modalPlayerAvatarImg) {
    modalPlayerAvatarImg.onerror = () => {
      modalPlayerAvatarImg.classList.add("hidden");
      if (modalPlayerAvatarIcon) modalPlayerAvatarIcon.classList.remove("hidden");
    };
    modalPlayerAvatarImg.src = resolvedAvatar;
    modalPlayerAvatarImg.classList.remove("hidden");
    if (modalPlayerAvatarIcon) modalPlayerAvatarIcon.classList.add("hidden");
  } else {
    if (modalPlayerAvatarImg) {
      modalPlayerAvatarImg.src = "";
      modalPlayerAvatarImg.classList.add("hidden");
    }
    if (modalPlayerAvatarIcon) modalPlayerAvatarIcon.classList.remove("hidden");
  }

  if (modalPlayerBio) {
    const userBio = isSelfPlayer ? (authUser?.bio || localStorage.getItem("mabar_profile_bio") || "").trim() : "";
    modalPlayerBio.textContent = userBio
      ? `"${userBio}"`
      : `Squad ${teamNama || "Kompetitif"} • Siap bertanding dan berkoordinasi secara fair play di turnamen resmi Mabar Lokal.`;
  }

  if (modalPlayerInterests) {
    modalPlayerInterests.innerHTML = `
      <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 6px; background: #16202e; border: 1px solid #233142; font-size: 11px; font-weight: 600; color: #fff;">
        <i class="ph-fill ph-game-controller text-red text-xs"></i> Game Kompetitif
      </span>
      <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 6px; background: #16202e; border: 1px solid #233142; font-size: 11px; font-weight: 600; color: #fff;">
        <i class="ph-fill ph-shield-star text-amber-400 text-xs"></i> 100% Sportif
      </span>
    `;
  }

  const dmBtn = document.getElementById("btn-modal-send-dm");
  if (dmBtn) {
    dmBtn.onclick = function () {
      const targetName = nama || "Pemain Roster";
      const subtitle = teamNama ? `Squad ${teamNama}` : "Roster Turnamen";
      if (typeof window.tutupModalProfil === "function") {
        window.tutupModalProfil();
      }
      if (window.MabarChat && typeof window.MabarChat.openWith === "function") {
        window.MabarChat.openWith(targetName, subtitle, Number(targetUserId) || 0);
      } else if (typeof window.openChat === "function") {
        window.openChat();
      }
      if (typeof window.tampilkanNotifikasi === "function") {
        window.tampilkanNotifikasi(`Membuka obrolan pribadi dengan ${targetName}...`, "success");
      }
    };
  }

  modal.classList.remove("hidden");
  document.body.style.overflow = "hidden";
};
