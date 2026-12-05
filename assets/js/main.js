function escapeHtml(str) {
  return String(str ?? "").replace(/[&<>"']/g, (ch) => ({
    "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;",
  }[ch]));
}

// Sayfa dili products.js içindeki I18N'den gelir (products.js yüklenmezse Türkçe varsayılır).
const LANG_INFO = typeof I18N !== "undefined"
  ? I18N
  : { lang: "tr", dir: "ltr", locale: "tr", prefix: "", codeLabel: "KOD", viewDetail: "Ürün Detayını Gör", soon: "Yakında", prevImage: "Önceki görsel", nextImage: "Sonraki görsel" };
const IS_RTL = LANG_INFO.dir === "rtl";

document.addEventListener("DOMContentLoaded", () => {
  // Language switcher dropdown: closes on outside click or Esc
  document.querySelectorAll("[data-lang-switch]").forEach((box) => {
    const btn = box.querySelector(".lang-btn");
    const setOpen = (open) => {
      box.classList.toggle("open", open);
      btn.setAttribute("aria-expanded", String(open));
    };
    btn.addEventListener("click", (e) => {
      e.stopPropagation();
      setOpen(!box.classList.contains("open"));
    });
    document.addEventListener("click", (e) => {
      if (!box.contains(e.target)) setOpen(false);
    });
    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape" && box.classList.contains("open")) {
        setOpen(false);
        btn.focus();
      }
    });
  });

  // Mobile nav toggle
  const toggle = document.querySelector(".nav-toggle");
  const nav = document.querySelector(".main-nav");
  if (toggle && nav) {
    toggle.addEventListener("click", () => nav.classList.toggle("open"));
    nav.querySelectorAll("a").forEach((a) =>
      a.addEventListener("click", () => nav.classList.remove("open"))
    );
  }

  // Footer year
  const yearEl = document.getElementById("year");
  if (yearEl) yearEl.textContent = new Date().getFullYear();

  // Swipeable image galleries (product page + product cards) + clickable color swatches.
  // Uses event delegation, not per-element listeners, because the catalog grid below
  // re-renders its cards on every filter click.
  document.addEventListener("click", (e) => {
    const link = e.target.closest(".swatch-link");
    if (link) {
      const target = document.getElementById(link.dataset.slide);
      const gallery = target?.closest(".product-gallery");
      if (target && gallery) {
        e.preventDefault();
        // offsetLeft is relative to the offsetParent, not the scroll container; the difference
        // is the slide's position inside the track (negative in RTL, where scrollLeft counts down from 0).
        gallery.scrollTo({ left: target.offsetLeft - gallery.offsetLeft, behavior: "smooth" });
      }
      return;
    }

    const arrow = e.target.closest(".gallery-prev, .gallery-next");
    if (arrow) {
      const gallery = arrow.parentElement.querySelector(".product-gallery");
      if (!gallery) return;
      // Logical direction: previous = toward the first slide. In RTL the first slide is on the right,
      // so "next" moves the track toward negative scrollLeft.
      let dir = arrow.classList.contains("gallery-prev") ? -1 : 1;
      if (IS_RTL) dir = -dir;
      gallery.scrollBy({ left: dir * gallery.clientWidth, behavior: "smooth" });
    }
  });

  // Products page: filter + sort + render
  const catalogGrid = document.getElementById("catalog-grid");
  if (catalogGrid && typeof PRODUCTS !== "undefined") {
    const filterBar = document.getElementById("filter-bar");
    const sortSelect = document.getElementById("sort-select");
    let currentFilter = "all";

    function categoryIndex(key) {
      const list = typeof CATEGORIES !== "undefined" ? CATEGORIES : [];
      const idx = list.findIndex((c) => c.key === key);
      return idx === -1 ? list.length : idx;
    }

    function sortItems(items, sortKey) {
      const sorted = items.slice();
      if (sortKey === "name") {
        sorted.sort((a, b) => a.name.localeCompare(b.name, LANG_INFO.locale));
      } else if (sortKey === "category") {
        sorted.sort((a, b) => categoryIndex(a.cat) - categoryIndex(b.cat) || a.name.localeCompare(b.name, LANG_INFO.locale));
      } else {
        sorted.sort((a, b) => Number(a.code) - Number(b.code) || a.code.localeCompare(b.code));
      }
      return sorted;
    }

    function renderCatalog(filter) {
      currentFilter = filter;
      const items = filter === "all" ? PRODUCTS : PRODUCTS.filter((p) => p.cat === filter);
      catalogGrid.innerHTML = sortItems(items, sortSelect?.value || "category").map(renderCard).join("");
    }

    filterBar?.addEventListener("click", (e) => {
      const btn = e.target.closest(".filter-btn");
      if (!btn) return;
      filterBar.querySelectorAll(".filter-btn").forEach((b) => b.classList.remove("active"));
      btn.classList.add("active");
      renderCatalog(btn.dataset.filter);
    });

    sortSelect?.addEventListener("change", () => renderCatalog(currentFilter));

    // check for ?cat= query param
    const params = new URLSearchParams(location.search);
    const initial = params.get("cat") || "all";
    const initialBtn = filterBar?.querySelector(`[data-filter="${initial}"]`);
    if (initialBtn) {
      filterBar.querySelectorAll(".filter-btn").forEach((b) => b.classList.remove("active"));
      initialBtn.classList.add("active");
    }
    renderCatalog(initial);
  }

  function renderCard(p) {
    const extra = p.gallery || [];
    const slides = [
      { id: `slide-${p.slug}-0`, img: p.img },
      ...extra.map((g, i) => ({ id: `slide-${p.slug}-${i + 1}`, img: g.img })),
    ];
    const colorToSlideId = {};
    extra.forEach((g, i) => {
      if (g.color && !colorToSlideId[g.color]) colorToSlideId[g.color] = `slide-${p.slug}-${i + 1}`;
    });

    const gallerySlides = slides
      .map((s) => `<div class="gallery-slide" id="${s.id}"><img src="/assets/img/products-v2/${escapeHtml(s.img)}" alt="${escapeHtml(p.name)} ${escapeHtml(p.code)}" loading="lazy"></div>`)
      .join("");

    const galleryArrows =
      slides.length > 1
        ? `<button type="button" class="gallery-arrow gallery-prev" aria-label="${escapeHtml(LANG_INFO.prevImage)}">${IS_RTL ? "›" : "‹"}</button>
           <button type="button" class="gallery-arrow gallery-next" aria-label="${escapeHtml(LANG_INFO.nextImage)}">${IS_RTL ? "‹" : "›"}</button>`
        : "";

    const dots = p.colors
      .map((c) => {
        const col = COLORS[c] || { label: c, hex: "#ccc" };
        const slideId = colorToSlideId[c];
        return slideId
          ? `<a href="#${slideId}" class="color-dot swatch-link" data-slide="${slideId}" style="background:${escapeHtml(col.hex)}" title="${escapeHtml(col.label)}"></a>`
          : `<span class="color-dot" style="background:${escapeHtml(col.hex)}" title="${escapeHtml(col.label)}"></span>`;
      })
      .join("");
    const comingSoonBadge = p.comingSoon ? `<span class="product-tag-soon">${escapeHtml(LANG_INFO.soon)}</span>` : "";
    return `
      <div class="product-card">
        <div class="product-media">
          <span class="product-tag">${escapeHtml(categoryLabel(p.cat))}</span>
          ${comingSoonBadge}
          <div class="product-gallery">${gallerySlides}</div>
          ${galleryArrows}
        </div>
        <div class="product-body">
          <h3>${escapeHtml(p.name)}</h3>
          <span class="code">${escapeHtml(LANG_INFO.codeLabel)}: ${escapeHtml(p.code)} · ${escapeHtml(p.fabric)}</span>
          <div class="color-dots">${dots}</div>
          <a class="btn btn-primary btn-block btn-sm" href="${LANG_INFO.prefix}/urun/${escapeHtml(p.slug)}">${escapeHtml(LANG_INFO.viewDetail)}</a>
        </div>
      </div>`;
  }

  function categoryLabel(key) {
    const found = (typeof CATEGORIES !== "undefined" ? CATEGORIES : []).find((c) => c.key === key);
    return found ? (found.short || found.label) : key;
  }
});
