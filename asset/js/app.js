requestAnimationFrame(() => {
  document.documentElement.classList.add("loaded");
});

// Batasi panjang input teks pada seluruh halaman dan jalankan validasi native
// browser juga saat form dikirim oleh handler JavaScript.
(() => {
  const applyFormConstraints = (root = document) => {
    root.querySelectorAll("input, textarea").forEach((field) => {
      if (field.maxLength > 0 || field.type === "file" || field.type === "checkbox" || field.type === "radio" || field.type === "hidden" || field.type === "submit" || field.type === "button") return;
      const limits = { email: 254, tel: 16, password: 128, search: 120 };
      field.maxLength = field.tagName === "TEXTAREA" ? 1000 : (limits[field.type] || 255);
    });
  };

  applyFormConstraints();
  document.addEventListener("submit", (event) => {
    const form = event.target;
    if (form instanceof HTMLFormElement && !form.checkValidity()) {
      event.preventDefault();
      form.reportValidity();
    }
  }, true);
  new MutationObserver((mutations) => {
    mutations.forEach((mutation) => mutation.addedNodes.forEach((node) => {
      if (node instanceof Element) applyFormConstraints(node);
    }));
  }).observe(document.documentElement, { childList: true, subtree: true });
})();

document.querySelectorAll("[data-logout-confirm]").forEach((link) => {
  link.addEventListener("click", async (e) => {
    e.preventDefault();
    window.closeProfileDropdown?.();

    const lanjut = await window.konfirmasiModal({
      judul: "Keluar dari akun?",
      pesan: "Apakah Anda yakin ingin keluar dari akun Mabar Lokal?",
      teksYa: "Ya, Keluar"
    });

    if (lanjut) window.location.assign(link.href);
  });
});

const profileDropdownBtn = document.getElementById("profile-dropdown-btn");
const profileDropdownMenu = document.getElementById("profile-dropdown-menu");
const profileCaret = document.getElementById("profile-caret");

if (profileDropdownBtn && profileDropdownMenu) {
  const toggleProfileDropdown = (forceState) => {
    const isOpen = !profileDropdownMenu.classList.contains("hidden");
    const shouldOpen = typeof forceState === "boolean" ? forceState : !isOpen;

    if (shouldOpen) {
      if (typeof window.closeNotificationPopover === "function") {
        window.closeNotificationPopover();
      }
      profileDropdownMenu.classList.remove("hidden");
      profileDropdownBtn.setAttribute("aria-expanded", "true");
      if (profileCaret) profileCaret.classList.add("rotate-180");
    } else {
      profileDropdownMenu.classList.add("hidden");
      profileDropdownBtn.setAttribute("aria-expanded", "false");
      if (profileCaret) profileCaret.classList.remove("rotate-180");
    }
  };

  window.closeProfileDropdown = () => toggleProfileDropdown(false);

  profileDropdownBtn.addEventListener("click", (e) => {
    e.stopPropagation();
    toggleProfileDropdown();
  });

  document.addEventListener("click", (e) => {
    if (!profileDropdownBtn.contains(e.target) && !profileDropdownMenu.contains(e.target)) {
      toggleProfileDropdown(false);
    }
  });

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") {
      toggleProfileDropdown(false);
    }
  });
}

const mobileMenuButton = document.querySelector("#menu-btn");
const mobileNav = document.querySelector("#desktop-nav");
const mobileNavIcon = mobileMenuButton?.querySelector("i");
const mobileFilterSidebar = document.querySelector(".scrim-sidebar-fixed");
const mobileFilterButton = document.querySelector("[data-open-mobile-filter]");
const mobileFilterCloseButton = document.querySelector("[data-close-mobile-filter]");
const mobileOverlayBackdrop = document.querySelector("#mobile-overlay-backdrop");
const mobileNavAccount = document.querySelector("#mobile-nav-account");
const mobileOverlayFocusSelector =
  'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled])';
const mobileNavActions = ["notification-wrapper", "profile-dropdown-wrapper"]
  .map((id) => {
    const element = document.getElementById(id);
    if (!element || !element.parentNode) return null;
    const placeholder = document.createComment(` original position for ${id} `);
    element.parentNode.insertBefore(placeholder, element);
    return { element, placeholder };
  })
  .filter(Boolean);

function moveMobileNavigationActions(isOpen) {
  if (!mobileNavAccount) return;
  mobileNavActions.forEach(({ element, placeholder }) => {
    if (isOpen) {
      mobileNavAccount.append(element);
    } else if (placeholder.parentNode) {
      placeholder.parentNode.insertBefore(element, placeholder);
    }
  });
}

function closeMobileNavigation(restoreFocus = true) {
  if (!document.documentElement.classList.contains("mobile-nav-open")) return;
  window.closeNotificationPopover?.();
  window.closeProfileDropdown?.();
  moveMobileNavigationActions(false);
  document.documentElement.classList.remove("mobile-nav-open");
  mobileMenuButton?.setAttribute("aria-expanded", "false");
  mobileMenuButton?.setAttribute("aria-label", "Buka menu");
  mobileNavIcon?.classList.replace("ph-x", "ph-list");
  if (restoreFocus) mobileMenuButton?.focus({ preventScroll: true });
}

function closeMobileFilter(restoreFocus = true) {
  if (!document.documentElement.classList.contains("mobile-filter-open")) return;
  document.documentElement.classList.remove("mobile-filter-open");
  mobileFilterButton?.setAttribute("aria-expanded", "false");
  if (restoreFocus) mobileFilterButton?.focus({ preventScroll: true });
}

window.closeMobileNavigation = closeMobileNavigation;
window.closeMobileFilter = closeMobileFilter;

mobileMenuButton?.addEventListener("click", () => {
  const isOpen = document.documentElement.classList.contains("mobile-nav-open");
  if (isOpen) {
    closeMobileNavigation();
    return;
  }

  closeMobileFilter(false);
  window.closeChat?.();
  moveMobileNavigationActions(true);
  document.documentElement.classList.add("mobile-nav-open");
  mobileMenuButton.setAttribute("aria-expanded", "true");
  mobileMenuButton.setAttribute("aria-label", "Tutup menu");
  mobileNavIcon?.classList.replace("ph-list", "ph-x");
  mobileNav?.querySelector("a[href]")?.focus({ preventScroll: true });
});

mobileNav?.addEventListener("click", (event) => {
  if (event.target.closest("a[href]")) closeMobileNavigation(false);
});

mobileFilterButton?.addEventListener("click", () => {
  closeMobileNavigation(false);
  window.closeChat?.();
  document.documentElement.classList.add("mobile-filter-open");
  mobileFilterButton.setAttribute("aria-expanded", "true");
  mobileFilterCloseButton?.focus({ preventScroll: true });
});

mobileFilterCloseButton?.addEventListener("click", () => closeMobileFilter());

mobileOverlayBackdrop?.addEventListener("click", () => {
  closeMobileNavigation();
  closeMobileFilter();
});

document.addEventListener("keydown", (event) => {
  if (event.key === "Escape") {
    closeMobileNavigation();
    closeMobileFilter();
    return;
  }

  if (event.key !== "Tab") return;
  const activeContainer = document.documentElement.classList.contains("mobile-nav-open")
    ? mobileNav
    : document.documentElement.classList.contains("mobile-filter-open")
      ? mobileFilterSidebar
      : null;
  if (!activeContainer) return;

  const focusable = [...activeContainer.querySelectorAll(mobileOverlayFocusSelector)];
  if (focusable.length === 0) return;
  const first = focusable[0];
  const last = focusable[focusable.length - 1];
  if (event.shiftKey && (document.activeElement === first || !activeContainer.contains(document.activeElement))) {
    event.preventDefault();
    last.focus();
  } else if (!event.shiftKey && (document.activeElement === last || !activeContainer.contains(document.activeElement))) {
    event.preventDefault();
    first.focus();
  }
});

window.addEventListener("resize", () => {
  if (window.innerWidth >= 1024) {
    closeMobileNavigation(false);
    closeMobileFilter(false);
  }
});

const posterInput = document.querySelector("#poster-upload");
const posterPreview = document.querySelector("#poster-preview");
const posterPlaceholder = document.querySelector("#poster-placeholder");
const posterRemove = document.querySelector("#poster-remove");

if (posterInput) {
  posterInput.addEventListener("change", (e) => {
    const file = e.target.files[0];
    if (!file) return;

    // Validasi ukuran maks 5MB dengan notifikasi custom
    if (file.size > 5 * 1024 * 1024) {
      if (typeof window.tampilkanNotifikasi === "function") {
        window.tampilkanNotifikasi("Ukuran file terlalu besar. Maksimal 5MB.", "error");
      } else {
        alert("Ukuran file terlalu besar. Maksimal 5MB.");
      }
      posterInput.value = "";
      return;
    }

    const reader = new FileReader();
    reader.onload = (ev) => {
      if (posterPreview) {
        posterPreview.src = ev.target.result;
        posterPreview.classList.remove("hidden");
      }
      posterPlaceholder?.classList.add("hidden");
      posterRemove?.classList.remove("hidden");
    };
    reader.readAsDataURL(file);
  });
}

if (posterRemove) {
  posterRemove.addEventListener("click", () => {
    if (posterInput) posterInput.value = "";
    if (posterPreview) {
      posterPreview.src = "";
      posterPreview.classList.add("hidden");
    }
    posterPlaceholder?.classList.remove("hidden");
    posterRemove.classList.add("hidden");
  });
}

if (typeof flatpickr !== "undefined") {
  const flatpickrConfig = {
    dateFormat: "d/m/y",
    disableMobile: true,
    locale: {
      months: {
        shorthand: ["Jan","Feb","Mar","Apr","Mei","Jun","Jul","Agu","Sep","Okt","Nov","Des"],
        longhand: ["Januari","Februari","Maret","April","Mei","Juni","Juli","Agustus","September","Oktober","November","Desember"]
      },
      weekdays: {
        shorthand: ["Min","Sen","Sel","Rab","Kam","Jum","Sab"],
        longhand: ["Minggu","Senin","Selasa","Rabu","Kamis","Jumat","Sabtu"]
      },
      firstDayOfWeek: 1
    },
    onReady(_, __, fp) {
      const icon = fp.input.closest(".date-input-wrapper")?.querySelector(".date-icon");
      if (icon) icon.addEventListener("click", () => fp.open());
    },
    onChange(selectedDates, _, fp) {
      fp.input.classList.toggle("has-value", selectedDates.length > 0);
      if (selectedDates.length > 0) {
        fp.input.classList.replace("text-muted", "text-white") || fp.input.classList.add("text-white");
      }
    }
  };

  const mulai = document.getElementById("tanggal-mulai");
  const selesai = document.getElementById("tanggal-selesai");
  if (mulai) flatpickr(mulai, flatpickrConfig);
  if (selesai) flatpickr(selesai, flatpickrConfig);
}

function syncHeaderProfile() {
  const resolveAsset = typeof window.mabarResolveAsset === "function"
    ? window.mabarResolveAsset
    : (src) => src || "";

  const savedAvatarRaw = localStorage.getItem("mabar_profile_avatar");
  const savedAvatar = savedAvatarRaw ? resolveAsset(savedAvatarRaw) : "";
  const savedName = localStorage.getItem("mabar_profile_name");
  const savedTag = localStorage.getItem("mabar_profile_tag") || "";
  const savedEmail = localStorage.getItem("mabar_profile_email") || "";
  const isGuest = localStorage.getItem("mabar_is_guest") === "true";

  const headerAvatarImg = document.getElementById("header-avatar-img");
  const headerAvatarIcon = document.getElementById("header-avatar-icon");
  const headerUserName = document.getElementById("header-user-name");
  const headerUserTag = document.getElementById("header-user-tag");
  const dropdownUserFullname = document.getElementById("dropdown-user-fullname");
  const showSelfAvatarFallback = (container) => {
    const icon = document.createElement("i");
    icon.className = "ph-fill ph-user text-xl";
    icon.style.color = "#9ba5b4";
    container.replaceChildren(icon);
  };

  if (savedAvatar) {
    if (headerAvatarImg) {
      headerAvatarImg.onerror = () => {
        headerAvatarImg.classList.add("hidden");
        if (headerAvatarIcon) headerAvatarIcon.classList.remove("hidden");
      };
      headerAvatarImg.src = savedAvatar;
      headerAvatarImg.classList.remove("hidden");
    }
    if (headerAvatarIcon) {
      headerAvatarIcon.classList.add("hidden");
    }
    document.querySelectorAll(".lobby-self-avatar").forEach((container) => {
      const img = document.createElement("img");
      img.src = savedAvatar;
      img.alt = savedName || "Profil Saya";
      img.className = "w-full h-full object-cover";
      img.onerror = () => {
        if (container.contains(img)) showSelfAvatarFallback(container);
      };
      container.replaceChildren(img);
    });
  } else {
    if (headerAvatarImg) {
      headerAvatarImg.src = "";
      headerAvatarImg.classList.add("hidden");
    }
    if (headerAvatarIcon) {
      headerAvatarIcon.classList.remove("hidden");
    }
    document.querySelectorAll(".lobby-self-avatar").forEach((container) => {
      if (container.querySelector("img")) {
        showSelfAvatarFallback(container);
      }
    });
  }

  if (savedName) {
    if (headerUserName) headerUserName.textContent = savedName;
    if (dropdownUserFullname) dropdownUserFullname.textContent = savedName;
    document.querySelectorAll(".lobby-self-name").forEach((el) => {
      el.textContent = savedName;
    });
  }

  if (headerUserTag) {
    if (isGuest) {
      headerUserTag.textContent = "Mode Tamu";
    } else if (savedTag) {
      headerUserTag.textContent = savedTag === "wnwnwnrwn" ? "wnwnwnrwn" : `@${savedTag.replace(/^@/, "")}`;
    } else if (savedName && (savedName.toLowerCase() !== "wawan" || (savedEmail && savedEmail !== "wawanwrwn@gmail.com"))) {
      const slug = savedName.toLowerCase().replace(/[^a-z0-9]+/g, "");
      headerUserTag.textContent = `@${slug || "pemain"}`;
    } else {
      headerUserTag.textContent = "wnwnwnrwn";
    }
  }

  window.dispatchEvent(new CustomEvent("mabar:profile-updated"));
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", syncHeaderProfile);
} else {
  syncHeaderProfile();
}
window.addEventListener("storage", syncHeaderProfile);
window.syncHeaderProfile = syncHeaderProfile;

if (typeof window.openTermsModal !== "function") {
  window.openTermsModal = function () {
    const modal = document.getElementById("modal-syarat-ketentuan");
    if (!modal) return;

    const hasRegisterCheckbox = Boolean(document.getElementById("reg-agree"));
    const agreeBtn = document.getElementById("btn-agree-terms-modal");
    const footerNote = modal.querySelector(".terms-footer-note");

    if (agreeBtn) {
      agreeBtn.classList.toggle("hidden", !hasRegisterCheckbox);
    }
    if (footerNote) {
      footerNote.textContent = hasRegisterCheckbox
        ? "Wajib dipahami sebelum mendaftar"
        : "Berlaku untuk seluruh pengguna MabarLokal";
    }

    modal.classList.remove("hidden");
    document.body.style.overflow = "hidden";
  };
}

if (typeof window.closeTermsModal !== "function") {
  window.closeTermsModal = function () {
    const modal = document.getElementById("modal-syarat-ketentuan");
    if (!modal) return;
    modal.classList.add("hidden");
    document.body.style.overflow = "";
  };
}

if (typeof window.acceptTermsAndClose !== "function") {
  window.acceptTermsAndClose = function () {
    const agreeCheckbox = document.getElementById("reg-agree");
    if (agreeCheckbox) {
      agreeCheckbox.checked = true;
    }
    window.closeTermsModal();
    if (typeof window.tampilkanNotifikasi === "function") {
      window.tampilkanNotifikasi("Syarat & ketentuan komunitas telah Anda setujui.", "sukses");
    }
  };
}

document.addEventListener("keydown", (e) => {
  if (e.key === "Escape") {
    const termsModal = document.getElementById("modal-syarat-ketentuan");
    if (termsModal && !termsModal.classList.contains("hidden")) {
      window.closeTermsModal();
    }
  }
});
