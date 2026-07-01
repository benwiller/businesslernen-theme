document.addEventListener("DOMContentLoaded", () => {
    const grid = document.getElementById("berichte-grid");
    const pagination = document.getElementById("berichte-pagination");
    const data = window.mockBerichteData || [];

    if (!grid || !pagination || !Array.isArray(data) || !data.length) return;

    const perPage = Number(grid.dataset.perPage || 4);
    let currentPage = Number(grid.dataset.currentPage || 1);
    const totalPages = Math.ceil(data.length / perPage);

    const escapeHtml = (str) => {
        const div = document.createElement("div");
        div.textContent = str ?? "";
        return div.innerHTML;
    };

    const renderCards = (page) => {
        const start = (page - 1) * perPage;
        const items = data.slice(start, start + perPage);

        grid.innerHTML = items.map((bericht) => `
      <div class="col-12 col-sm-6 col-lg-3">
        <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden bg-white">
          <a href="${escapeHtml(bericht.url)}" class="text-decoration-none">
            <img
              src="${escapeHtml(bericht.image)}"
              alt="${escapeHtml(bericht.title)}"
              class="card-img-top img-fluid"
              style="height: 160px; object-fit: cover;">
          </a>

          <div class="card-body d-flex flex-column p-3 p-lg-4">
            <h3 class="h5 fw-semibold mb-3 text-center text-lg-start">
              <a href="${escapeHtml(bericht.url)}" class="text-dark text-decoration-none">
                ${escapeHtml(bericht.title)}
              </a>
            </h3>

            <p class="small text-body-secondary mb-4 text-center text-lg-start">
              ${escapeHtml(bericht.text)}
            </p>

            <div class="mt-auto">
              <a href="${escapeHtml(bericht.url)}" class="btn btn-dark w-100 rounded-3">
                Zum Bericht
              </a>
            </div>
          </div>
        </div>
      </div>
    `).join("");
    };

    const updatePagination = (page) => {
        pagination.querySelectorAll("[data-berichte-page]").forEach((button) => {
            const buttonPage = Number(button.dataset.berichtePage);
            button.classList.remove("bg-dark", "text-white", "bg-secondary-subtle", "text-dark");

            if (buttonPage === page) {
                button.classList.add("bg-dark", "text-white");
            } else {
                button.classList.add("bg-secondary-subtle", "text-dark");
            }
        });
    };

    const setPage = (page) => {
        if (page < 1 || page > totalPages) return;
        currentPage = page;
        renderCards(currentPage);
        updatePagination(currentPage);

        const url = new URL(window.location.href);
        url.searchParams.set("berichte-seite", String(currentPage));
        window.history.replaceState({}, "", url.toString());
    };

    pagination.addEventListener("click", (event) => {
        const button = event.target.closest("[data-berichte-page]");
        if (!button) return;

        const page = Number(button.dataset.berichtePage);
        setPage(page);
    });

    renderCards(currentPage);
    updatePagination(currentPage);
});

document.addEventListener("DOMContentLoaded", () => {
    const navbar = document.getElementById("siteNavbar");
    if (!navbar) return;

    const handleNavbarScroll = () => {
        if (window.scrollY > 20) {
            navbar.classList.add("is-scrolled");
        } else {
            navbar.classList.remove("is-scrolled");
        }
    };

    handleNavbarScroll();
    window.addEventListener("scroll", handleNavbarScroll, { passive: true });
});

document.addEventListener("click", function (event) {
    const link = event.target.closest('a[href*="#"]');

    if (!link) return;
    if (link.closest(".nav.nav-tabs")) return;

    const href = link.getAttribute("href");
    if (!href || href === "#") return;

    const url = new URL(href, window.location.href);

    if (url.pathname !== window.location.pathname) return;

    const targetId = decodeURIComponent(url.hash.substring(1));
    const targetElement = document.getElementById(targetId);

    if (!targetElement) return;

    event.preventDefault();

    const offset =
        parseInt(window.getComputedStyle(targetElement).scrollMarginTop, 10) || 50;

    const elementPosition =
        targetElement.getBoundingClientRect().top + window.scrollY;

    window.scrollTo({
        top: elementPosition - offset,
        behavior: "smooth"
    });
});