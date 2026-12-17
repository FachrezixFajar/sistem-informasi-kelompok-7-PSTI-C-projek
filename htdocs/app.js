// =========================================================================
// LOGIKA INTERAKTIF QR MENU MOBILE (DATA DARI PHP + MYSQL)
// =========================================================================

let activeCategory = "semua";
let searchQuery = "";
let onlyAvailable = false;

const DISH_PLACEHOLDER_SVG = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/></svg>`;

function formatRupiah(angka) {
  return "Rp " + Number(angka).toLocaleString("id-ID");
}

function escapeHTML(str) {
  return String(str)
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#39;");
}

// 1. RENDER TAB KATEGORI
function renderCategoryTabs() {
  const tabsContainer = document.getElementById("category-tabs");
  const allTabs = [{ id: "semua", nama: "Semua" }, ...KATEGORI_MENU];

  tabsContainer.innerHTML = allTabs
    .map(
      (kat) => `
      <button
        type="button"
        role="tab"
        aria-selected="${activeCategory === kat.id ? "true" : "false"}"
        class="tab-btn ${activeCategory === kat.id ? "active" : ""}"
        data-category="${escapeHTML(kat.id)}"
      >
        ${escapeHTML(kat.nama)}
      </button>
    `
    )
    .join("");
}

// 2. RENDER DAFTAR MENU
function renderMenus() {
  const container = document.getElementById("menu-container");
  const keyword = searchQuery.trim().toLowerCase();

  const filteredMenus = DAFTAR_MENU.filter((item) => {
    const matchCategory = activeCategory === "semua" || item.kategori === activeCategory;
    const matchAvailability = !onlyAvailable || item.tersedia;
    const matchSearch =
      item.nama.toLowerCase().includes(keyword) ||
      item.deskripsi.toLowerCase().includes(keyword);
    return matchCategory && matchAvailability && matchSearch;
  });

  if (filteredMenus.length === 0) {
    container.innerHTML = `
      <div class="empty-state">
        <strong>Menu tidak ditemukan</strong>
        <p>Coba kata kunci lain atau ubah filter kategori.</p>
      </div>
    `;
    return;
  }

  const categoriesToShow =
    activeCategory === "semua"
      ? KATEGORI_MENU
      : KATEGORI_MENU.filter((k) => k.id === activeCategory);

  let html = "";

  categoriesToShow.forEach((kat) => {
    const itemsInCat = filteredMenus.filter((item) => item.kategori === kat.id);
    if (itemsInCat.length === 0) return;

    const availableCount = itemsInCat.filter((i) => i.tersedia).length;
    const countText =
      availableCount === itemsInCat.length
        ? `${itemsInCat.length} menu`
        : `${availableCount}/${itemsInCat.length} tersedia`;

    html += `
      <section class="category-section">
        <div class="category-header">
          <h2 class="category-title">${escapeHTML(kat.nama)}</h2>
          <span class="category-count">${countText}</span>
        </div>
        <div class="menu-list">
          ${itemsInCat.map((item) => createMenuItemHTML(item)).join("")}
        </div>
      </section>
    `;
  });

  container.innerHTML = html;

  // Fallback otomatis jika file gambar belum dimasukkan ke folder images/
  container.querySelectorAll("img[data-menu-img]").forEach((img) => {
    img.addEventListener("error", () => {
      const wrap = img.parentElement;
      if (wrap) {
        wrap.innerHTML = `<div class="thumb-placeholder" aria-hidden="true">${DISH_PLACEHOLDER_SVG}</div>`;
      }
    });
  });
}

function createMenuItemHTML(item) {
  const hasVariants = Array.isArray(item.varian) && item.varian.length > 0;
  const hasPerVariantPrice =
    hasVariants && typeof item.varian[0] === "object" && item.varian[0] !== null;

  let badgeHTML = "";
  if (!item.tersedia) {
    badgeHTML = `<span class="badge-habis">Habis</span>`;
  } else if (item.terlaris) {
    badgeHTML = `<span class="badge-fav">Favorit</span>`;
  }

  let variantTextHTML = "";
  if (hasVariants && !hasPerVariantPrice) {
    variantTextHTML = `<p class="menu-variants-line">Pilihan: ${escapeHTML(item.varian.join(", "))}</p>`;
  }

  let priceBlockHTML = "";
  if (hasPerVariantPrice) {
    priceBlockHTML = `
      <div class="variant-price-list">
        ${item.varian
          .map(
            (v) => `
            <span class="variant-price-item">
              ${escapeHTML(v.nama)}: <span class="variant-price-val">${formatRupiah(v.harga)}</span>
            </span>
          `
          )
          .join("")}
      </div>
    `;
  } else {
    const statusHTML = item.tersedia
      ? `<span class="avail-indicator"><span class="avail-dot" aria-hidden="true"></span>Tersedia</span>`
      : `<span class="empty-indicator">Stok habis</span>`;

    priceBlockHTML = `
      <div class="menu-price-row">
        <span class="menu-price">${formatRupiah(item.harga)}</span>
        ${statusHTML}
      </div>
    `;
  }

  const thumbHTML = item.gambar
    ? `<img src="${escapeHTML(item.gambar)}" alt="${escapeHTML(item.nama)}" loading="lazy" data-menu-img />`
    : `<div class="thumb-placeholder" aria-hidden="true">${DISH_PLACEHOLDER_SVG}</div>`;

  return `
    <button type="button" class="menu-item ${!item.tersedia ? "sold-out" : ""}" data-menu-id="${escapeHTML(item.id)}">
      <div class="menu-text">
        <div class="menu-title-row">
          <h3 class="menu-name">${escapeHTML(item.nama)}</h3>
          ${badgeHTML}
        </div>
        <p class="menu-desc">${escapeHTML(item.deskripsi)}</p>
        ${variantTextHTML}
        ${priceBlockHTML}
      </div>
      <div class="menu-thumb">
        ${thumbHTML}
      </div>
    </button>
  `;
}

// 3. BOTTOM SHEET DETAIL MENU
function openDetailSheet(menuId) {
  const item = DAFTAR_MENU.find((m) => m.id === menuId);
  if (!item) return;

  const sheet = document.getElementById("detail-sheet");
  const mediaEl = document.getElementById("sheet-media");
  const statusEl = document.getElementById("sheet-status");
  const priceBoxEl = document.getElementById("sheet-price-box");

  document.getElementById("sheet-title").textContent = item.nama;
  document.getElementById("sheet-desc").textContent = item.deskripsi;

  statusEl.textContent = item.tersedia ? "Tersedia" : "Stok Habis";
  statusEl.className = `sheet-status ${item.tersedia ? "is-available" : "is-empty"}`;

  if (item.gambar) {
    mediaEl.innerHTML = `<img src="${escapeHTML(item.gambar)}" alt="${escapeHTML(item.nama)}" />`;
    const img = mediaEl.querySelector("img");
    img.addEventListener("error", () => {
      mediaEl.innerHTML = `<div class="sheet-media-placeholder">${DISH_PLACEHOLDER_SVG}<span>Foto menu belum tersedia</span></div>`;
    });
  } else {
    mediaEl.innerHTML = `<div class="sheet-media-placeholder">${DISH_PLACEHOLDER_SVG}<span>Foto menu belum tersedia</span></div>`;
  }

  const hasVariants = Array.isArray(item.varian) && item.varian.length > 0;
  const hasPerVariantPrice =
    hasVariants && typeof item.varian[0] === "object" && item.varian[0] !== null;

  if (hasPerVariantPrice) {
    priceBoxEl.innerHTML = `
      <div class="sheet-price-table">
        ${item.varian
          .map(
            (v) => `
            <div class="sheet-price-row">
              <span>${escapeHTML(v.nama)}</span>
              <strong>${formatRupiah(v.harga)}</strong>
            </div>
          `
          )
          .join("")}
      </div>
    `;
  } else {
    const chipsHTML = hasVariants
      ? `<div class="sheet-variant-chips">${item.varian
          .map((v) => `<span class="sheet-variant-chip">${escapeHTML(v)}</span>`)
          .join("")}</div>`
      : "";

    priceBoxEl.innerHTML = `
      <div class="sheet-single-price">${formatRupiah(item.harga)}</div>
      ${chipsHTML}
    `;
  }

  sheet.classList.remove("hidden");
  document.body.style.overflow = "hidden";
}

function closeDetailSheet() {
  document.getElementById("detail-sheet").classList.add("hidden");
  document.body.style.overflow = "";
}

// 4. EVENT LISTENERS
document.addEventListener("DOMContentLoaded", () => {
  renderCategoryTabs();
  renderMenus();

  document.getElementById("category-tabs").addEventListener("click", (e) => {
    const btn = e.target.closest(".tab-btn");
    if (!btn) return;
    activeCategory = btn.dataset.category;
    renderCategoryTabs();
    renderMenus();

    const activeTab = document.querySelector(".tab-btn.active");
    if (activeTab) {
      activeTab.scrollIntoView({ behavior: "smooth", inline: "center", block: "nearest" });
    }
  });

  document.getElementById("menu-container").addEventListener("click", (e) => {
    const itemBtn = e.target.closest(".menu-item");
    if (!itemBtn) return;
    openDetailSheet(itemBtn.dataset.menuId);
  });

  const sheetBackdrop = document.getElementById("detail-sheet");
  document.getElementById("close-sheet-btn").addEventListener("click", closeDetailSheet);
  sheetBackdrop.addEventListener("click", (e) => {
    if (e.target === sheetBackdrop) closeDetailSheet();
  });
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") closeDetailSheet();
  });

  const searchInput = document.getElementById("search-input");
  const clearSearchBtn = document.getElementById("clear-search");

  searchInput.addEventListener("input", (e) => {
    searchQuery = e.target.value;
    clearSearchBtn.classList.toggle("hidden", searchQuery.length === 0);
    renderMenus();
  });

  clearSearchBtn.addEventListener("click", () => {
    searchQuery = "";
    searchInput.value = "";
    clearSearchBtn.classList.add("hidden");
    renderMenus();
    searchInput.focus();
  });

  document.getElementById("only-available").addEventListener("change", (e) => {
    onlyAvailable = e.target.checked;
    renderMenus();
  });

  const backToTopBtn = document.getElementById("back-to-top");
  window.addEventListener(
    "scroll",
    () => {
      backToTopBtn.classList.toggle("hidden", window.scrollY < 320);
    },
    { passive: true }
  );

  backToTopBtn.addEventListener("click", () => {
    window.scrollTo({ top: 0, behavior: "smooth" });
  });
});
