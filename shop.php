<?php
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (!isset($_SESSION["cartCsrfToken"])) {
        $_SESSION["cartCsrfToken"] = bin2hex(random_bytes(32));
    }

    require_once "./db/db.php";

    $productsResult = $conn->query("SELECT id, name, price, image FROM products ORDER BY id DESC");
    if ($productsResult === false) {
        error_log("Unable to load shop products: " . $conn->error);
    }

    require_once "./header.php";
?>

<main class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <header class="mb-8">
        <p class="text-sm font-semibold uppercase tracking-wide text-primary">eCom384 store</p>
        <h1 class="mt-2 text-3xl font-bold sm:text-4xl">Shop all products</h1>
        <p class="mt-2 text-base-content/70">Search, filter, and sort our latest electronics and accessories.</p>
    </header>

    <?php if ($productsResult === false): ?>
        <div class="alert alert-error" role="alert">
            <span>Products are unavailable right now. Please try again later.</span>
        </div>
    <?php elseif ($productsResult->num_rows === 0): ?>
        <div class="alert" role="status">
            <span>No products are available yet. Please check back soon.</span>
        </div>
    <?php else: ?>
        <section class="mb-8 rounded-box border border-base-200 bg-base-100 p-4 shadow-sm sm:p-6" aria-label="Product filters">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <label class="form-control">
                    <span class="label-text mb-2 font-medium">Search products</span>
                    <input id="product-search" class="input input-bordered w-full" type="search" placeholder="Search by name..." autocomplete="off">
                </label>
                <label class="form-control">
                    <span class="label-text mb-2 font-medium">Minimum price (৳)</span>
                    <input id="min-price" class="input input-bordered w-full" type="number" min="0" step="1" inputmode="numeric" placeholder="No minimum">
                </label>
                <label class="form-control">
                    <span class="label-text mb-2 font-medium">Maximum price (৳)</span>
                    <input id="max-price" class="input input-bordered w-full" type="number" min="0" step="1" inputmode="numeric" placeholder="No maximum">
                </label>
                <label class="form-control">
                    <span class="label-text mb-2 font-medium">Sort by</span>
                    <select id="product-sort" class="select select-bordered w-full">
                        <option value="newest">Newest</option>
                        <option value="name-asc">Name: A to Z</option>
                        <option value="price-asc">Price: Low to high</option>
                        <option value="price-desc">Price: High to low</option>
                    </select>
                </label>
            </div>
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                <p id="product-count" class="text-sm text-base-content/70" aria-live="polite"></p>
                <button id="reset-filters" class="btn btn-ghost btn-sm" type="button">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    Clear filters
                </button>
            </div>
        </section>

        <section id="shop-products" class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4" aria-label="Products">
            <?php while ($product = $productsResult->fetch_assoc()): ?>
                <article
                    class="card overflow-hidden border border-base-200 bg-base-100 shadow-sm transition-shadow hover:shadow-lg"
                    data-product-card
                    data-id="<?= (int)$product["id"] ?>"
                    data-name="<?= htmlspecialchars($product["name"], ENT_QUOTES, "UTF-8") ?>"
                    data-price="<?= htmlspecialchars((string)$product["price"], ENT_QUOTES, "UTF-8") ?>"
                >
                    <a
                        href="./product.php?id=<?= (int)$product["id"] ?>"
                        class="block aspect-square bg-base-200"
                        aria-label="View <?= htmlspecialchars($product["name"], ENT_QUOTES, "UTF-8") ?>"
                    >
                        <img
                            src="./assets/images/<?= htmlspecialchars($product["image"], ENT_QUOTES, "UTF-8") ?>"
                            alt="<?= htmlspecialchars($product["name"], ENT_QUOTES, "UTF-8") ?>"
                            class="h-full w-full object-cover"
                            loading="lazy"
                        >
                    </a>
                    <div class="card-body">
                        <h2 class="card-title text-lg">
                            <a class="link-hover" href="./product.php?id=<?= (int)$product["id"] ?>">
                                <?= htmlspecialchars($product["name"], ENT_QUOTES, "UTF-8") ?>
                            </a>
                        </h2>
                        <p class="text-xl font-bold text-primary">৳<?= number_format((float)$product["price"], 0) ?></p>
                        <form method="post" action="./cart.php" class="card-actions mt-2">
                            <input type="hidden" name="csrfToken" value="<?= htmlspecialchars($_SESSION["cartCsrfToken"], ENT_QUOTES, "UTF-8") ?>">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="productId" value="<?= (int)$product["id"] ?>">
                            <button class="btn btn-primary btn-block" type="submit">
                                <i class="fa-solid fa-cart-plus" aria-hidden="true"></i>
                                Add to cart
                            </button>
                        </form>
                    </div>
                </article>
            <?php endwhile; ?>
        </section>

        <div id="no-matching-products" class="alert mt-6 hidden" role="status">
            <span>No products match those filters. Try changing your search or price range.</span>
        </div>
        <nav id="shop-pagination" class="mt-10 flex flex-wrap items-center justify-center gap-2" aria-label="Shop pages"></nav>
    <?php endif; ?>
</main>

<?php if ($productsResult !== false && $productsResult->num_rows > 0): ?>
    <script>
        (() => {
            const grid = document.getElementById("shop-products");
            const cards = Array.from(grid.querySelectorAll("[data-product-card]"));
            const searchInput = document.getElementById("product-search");
            const minPriceInput = document.getElementById("min-price");
            const maxPriceInput = document.getElementById("max-price");
            const sortSelect = document.getElementById("product-sort");
            const countLabel = document.getElementById("product-count");
            const pagination = document.getElementById("shop-pagination");
            const emptyState = document.getElementById("no-matching-products");
            const pageSize = 8;
            let currentPage = 1;

            const getFilteredProducts = () => {
                const searchTerm = searchInput.value.trim().toLocaleLowerCase();
                const minPrice = minPriceInput.value === "" ? null : Number(minPriceInput.value);
                const maxPrice = maxPriceInput.value === "" ? null : Number(maxPriceInput.value);
                const matches = cards.filter((card) => {
                    const name = card.dataset.name.toLocaleLowerCase();
                    const price = Number(card.dataset.price);
                    return name.includes(searchTerm)
                        && (minPrice === null || price >= minPrice)
                        && (maxPrice === null || price <= maxPrice);
                });

                matches.sort((first, second) => {
                    if (sortSelect.value === "name-asc") {
                        return first.dataset.name.localeCompare(second.dataset.name);
                    }
                    if (sortSelect.value === "price-asc") {
                        return Number(first.dataset.price) - Number(second.dataset.price);
                    }
                    if (sortSelect.value === "price-desc") {
                        return Number(second.dataset.price) - Number(first.dataset.price);
                    }
                    return Number(second.dataset.id) - Number(first.dataset.id);
                });
                return matches;
            };

            const render = () => {
                const matches = getFilteredProducts();
                const totalPages = Math.ceil(matches.length / pageSize);
                currentPage = Math.min(currentPage, Math.max(totalPages, 1));
                const start = (currentPage - 1) * pageSize;
                const visibleCards = new Set(matches.slice(start, start + pageSize));
                const fragment = document.createDocumentFragment();

                matches.forEach((card) => fragment.appendChild(card));
                grid.appendChild(fragment);
                cards.forEach((card) => {
                    card.hidden = !visibleCards.has(card);
                });

                countLabel.textContent = matches.length === 0
                    ? "No products found"
                    : `Showing ${start + 1}–${Math.min(start + pageSize, matches.length)} of ${matches.length} products`;
                emptyState.classList.toggle("hidden", matches.length !== 0);
                pagination.replaceChildren();

                if (totalPages > 1) {
                    const addPageButton = (label, page, disabled, current = false) => {
                        const button = document.createElement("button");
                        button.type = "button";
                        button.className = `btn btn-sm ${current ? "btn-primary" : "btn-outline"}`;
                        button.textContent = label;
                        button.disabled = disabled;
                        if (current) {
                            button.setAttribute("aria-current", "page");
                        }
                        button.addEventListener("click", () => {
                            currentPage = page;
                            render();
                            grid.scrollIntoView({ behavior: "smooth", block: "start" });
                        });
                        pagination.appendChild(button);
                    };

                    addPageButton("Previous", currentPage - 1, currentPage === 1);
                    for (let page = 1; page <= totalPages; page++) {
                        addPageButton(String(page), page, false, page === currentPage);
                    }
                    addPageButton("Next", currentPage + 1, currentPage === totalPages);
                }
            };

            [searchInput, minPriceInput, maxPriceInput].forEach((input) => {
                input.addEventListener("input", () => {
                    currentPage = 1;
                    render();
                });
            });
            sortSelect.addEventListener("change", () => {
                currentPage = 1;
                render();
            });
            document.getElementById("reset-filters").addEventListener("click", () => {
                searchInput.value = "";
                minPriceInput.value = "";
                maxPriceInput.value = "";
                sortSelect.value = "newest";
                currentPage = 1;
                render();
            });

            render();
        })();
    </script>
<?php endif; ?>

<?php
    require_once "./footer.php";
?>
