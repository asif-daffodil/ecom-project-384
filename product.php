<?php
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (!isset($_SESSION["cartCsrfToken"])) {
        $_SESSION["cartCsrfToken"] = bin2hex(random_bytes(32));
    }

    require_once "./db/db.php";

    $productId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
    $product = null;
    $productQueryFailed = false;

    if ($productId !== false && $productId !== null && $productId > 0) {
        $productQuery = $conn->prepare("SELECT id, name, price, image FROM products WHERE id = ?");
        if ($productQuery === false) {
            error_log("Product detail query preparation failed: " . $conn->error);
            $productQueryFailed = true;
        } else {
            $productQuery->bind_param("i", $productId);
            if (!$productQuery->execute()) {
                error_log("Product detail query failed: " . $productQuery->error);
                $productQueryFailed = true;
            } else {
                $productResult = $productQuery->get_result();
                $product = $productResult->fetch_assoc() ?: null;
            }
            $productQuery->close();
        }
    }

    if ($product === null && !$productQueryFailed) {
        http_response_code(404);
    }

    require_once "./header.php";
?>

<main class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
    <a class="link link-hover mb-8 inline-flex items-center gap-2" href="./">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
        Back to products
    </a>

    <?php if ($productQueryFailed): ?>
        <div class="alert alert-error" role="alert">
            <span>Product details are unavailable right now. Please try again later.</span>
        </div>
    <?php elseif ($product === null): ?>
        <div class="rounded-box border border-base-200 bg-base-100 p-8 text-center shadow-sm">
            <h1 class="text-2xl font-bold">Product not found</h1>
            <p class="mt-2 text-base-content/70">This product may have been removed or the link is invalid.</p>
            <a class="btn btn-primary mt-5" href="./">Browse products</a>
        </div>
    <?php else: ?>
        <article class="grid overflow-hidden rounded-box border border-base-200 bg-base-100 shadow-sm md:grid-cols-2">
            <figure class="min-h-72 bg-base-200 md:min-h-[32rem]">
                <img
                    src="./assets/images/<?= htmlspecialchars($product["image"], ENT_QUOTES, "UTF-8") ?>"
                    alt="<?= htmlspecialchars($product["name"], ENT_QUOTES, "UTF-8") ?>"
                    class="h-full w-full object-cover"
                >
            </figure>
            <div class="flex flex-col justify-center p-6 sm:p-10">
                <p class="text-sm font-semibold uppercase tracking-wide text-primary">Product details</p>
                <h1 class="mt-3 text-3xl font-bold sm:text-4xl">
                    <?= htmlspecialchars($product["name"], ENT_QUOTES, "UTF-8") ?>
                </h1>
                <p class="mt-5 text-3xl font-bold text-primary">৳<?= number_format((float)$product["price"], 0) ?></p>
                <p class="mt-5 leading-relaxed text-base-content/70">
                    Add this product to your cart to keep it ready while you continue shopping.
                </p>
                <form method="post" action="./cart.php" class="mt-8">
                    <input type="hidden" name="csrfToken" value="<?= htmlspecialchars($_SESSION["cartCsrfToken"], ENT_QUOTES, "UTF-8") ?>">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="productId" value="<?= (int)$product["id"] ?>">
                    <button class="btn btn-primary btn-lg w-full sm:w-auto" type="submit">
                        <i class="fa-solid fa-cart-plus" aria-hidden="true"></i>
                        Add to cart
                    </button>
                </form>
            </div>
        </article>
    <?php endif; ?>
</main>

<?php
    require_once "./footer.php";
?>
