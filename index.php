<?php  
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (!isset($_SESSION["cartCsrfToken"])) {
        $_SESSION["cartCsrfToken"] = bin2hex(random_bytes(32));
    }

    require_once "./db/db.php";
    require_once "./header.php";
    require_once "./components/hero.php";

    $productsPerPage = 8;
    $requestedPage = filter_input(INPUT_GET, "page", FILTER_VALIDATE_INT);
    $currentPage = $requestedPage !== false && $requestedPage !== null && $requestedPage > 0 ? $requestedPage : 1;

    $countResult = $conn->query("SELECT COUNT(*) AS total FROM products");
    $totalProducts = $countResult !== false ? (int)$countResult->fetch_assoc()["total"] : 0;
    $totalPages = max(1, (int)ceil($totalProducts / $productsPerPage));
    $currentPage = min($currentPage, $totalPages);
    $offset = ($currentPage - 1) * $productsPerPage;

    $productsQuery = $conn->prepare("SELECT id, name, price, image FROM products ORDER BY id DESC LIMIT ? OFFSET ?");
    if ($productsQuery !== false) {
        $productsQuery->bind_param("ii", $productsPerPage, $offset);
        $productsQuery->execute();
        $productsResult = $productsQuery->get_result();
    } else {
        $productsResult = false;
        error_log("Unable to prepare storefront products query: " . $conn->error);
    }

    if ($countResult === false || $productsResult === false) {
        error_log("Unable to load storefront products: " . $conn->error);
    }
?>

<main class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8" id="featured-products">
    <div class="mb-8">
        <p class="text-sm font-semibold uppercase tracking-wide text-primary">eCom384 store</p>
        <h1 class="mt-2 text-3xl font-bold sm:text-4xl">Our Products</h1>
        <p class="mt-2 text-base-content/70">Browse our latest electronics and accessories.</p>
        <a class="link link-primary mt-2 inline-flex items-center gap-2" href="./shop.php">
            Browse the full shop
            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
        </a>
    </div>

    <?php if ($countResult === false || $productsResult === false): ?>
        <div class="alert alert-error" role="alert">
            <span>Products are unavailable right now. Please try again later.</span>
        </div>
    <?php elseif ($totalProducts === 0): ?>
        <div class="alert" role="status">
            <span>No products are available yet. Please check back soon.</span>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            <?php while ($product = $productsResult->fetch_assoc()): ?>
                <article class="card overflow-hidden border border-base-200 bg-base-100 shadow-sm transition-shadow hover:shadow-lg">
                    <a
                        href="./product.php?id=<?= htmlspecialchars((string)$product["id"], ENT_QUOTES, "UTF-8") ?>"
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
                            <a class="link-hover" href="./product.php?id=<?= htmlspecialchars((string)$product["id"], ENT_QUOTES, "UTF-8") ?>">
                                <?= htmlspecialchars($product["name"], ENT_QUOTES, "UTF-8") ?>
                            </a>
                        </h2>
                        <p class="text-xl font-bold text-primary">
                            ৳<?= number_format((float)$product["price"], 0) ?>
                        </p>
                        <form method="post" action="./cart.php" class="card-actions mt-2">
                            <input type="hidden" name="csrfToken" value="<?= htmlspecialchars($_SESSION["cartCsrfToken"], ENT_QUOTES, "UTF-8") ?>">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="productId" value="<?= htmlspecialchars((string)$product["id"], ENT_QUOTES, "UTF-8") ?>">
                            <button class="btn btn-primary btn-block" type="submit">
                                <i class="fa-solid fa-cart-plus" aria-hidden="true"></i>
                                Add to cart
                            </button>
                        </form>
                    </div>
                </article>
            <?php endwhile; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <?php
                $firstPage = max(1, $currentPage - 2);
                $lastPage = min($totalPages, $currentPage + 2);
            ?>
            <nav class="mt-10 flex flex-wrap items-center justify-center gap-2" aria-label="Product pages">
                <a
                    class="btn btn-sm <?= $currentPage === 1 ? 'btn-disabled' : 'btn-outline' ?>"
                    href="?page=<?= max(1, $currentPage - 1) ?>"
                    <?= $currentPage === 1 ? 'aria-disabled="true" tabindex="-1"' : '' ?>
                >Previous</a>

                <?php if ($firstPage > 1): ?>
                    <a class="btn btn-sm btn-outline" href="?page=1" aria-label="Page 1">1</a>
                    <?php if ($firstPage > 2): ?>
                        <span class="px-1" aria-hidden="true">...</span>
                    <?php endif; ?>
                <?php endif; ?>

                <?php for ($page = $firstPage; $page <= $lastPage; $page++): ?>
                    <a
                        class="btn btn-sm <?= $page === $currentPage ? 'btn-primary' : 'btn-outline' ?>"
                        href="?page=<?= $page ?>"
                        <?= $page === $currentPage ? 'aria-current="page"' : '' ?>
                    ><?= $page ?></a>
                <?php endfor; ?>

                <?php if ($lastPage < $totalPages): ?>
                    <?php if ($lastPage < $totalPages - 1): ?>
                        <span class="px-1" aria-hidden="true">...</span>
                    <?php endif; ?>
                    <a class="btn btn-sm btn-outline" href="?page=<?= $totalPages ?>" aria-label="Page <?= $totalPages ?>"><?= $totalPages ?></a>
                <?php endif; ?>

                <a
                    class="btn btn-sm <?= $currentPage === $totalPages ? 'btn-disabled' : 'btn-outline' ?>"
                    href="?page=<?= min($totalPages, $currentPage + 1) ?>"
                    <?= $currentPage === $totalPages ? 'aria-disabled="true" tabindex="-1"' : '' ?>
                >Next</a>
            </nav>
            <p class="mt-3 text-center text-sm text-base-content/70" aria-live="polite">
                Showing <?= $offset + 1 ?>–<?= min($offset + $productsPerPage, $totalProducts) ?> of <?= $totalProducts ?> products
            </p>
        <?php endif; ?>
    <?php endif; ?>
</main>

<?php  
    require_once "./footer.php"
?>
