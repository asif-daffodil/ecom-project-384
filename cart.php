<?php
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    require_once "./db/db.php";

    if (!isset($_SESSION["cartCsrfToken"])) {
        $_SESSION["cartCsrfToken"] = bin2hex(random_bytes(32));
    }

    $cartAlert = null;
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $action = $_POST["action"] ?? "";
        $csrfToken = $_POST["csrfToken"] ?? "";

        if (!hash_equals($_SESSION["cartCsrfToken"], $csrfToken)) {
            $cartAlert = ["icon" => "error", "title" => "Request expired", "text" => "Refresh the page and try again."];
        } elseif ($action === "add") {
            $productId = filter_var($_POST["productId"] ?? null, FILTER_VALIDATE_INT);
            if ($productId === false || $productId < 1) {
                $cartAlert = ["icon" => "error", "title" => "Invalid product", "text" => "This product could not be added to your cart."];
            } else {
                $productQuery = $conn->prepare("SELECT id FROM products WHERE id = ?");
                if ($productQuery === false) {
                    error_log("Cart product lookup preparation failed: " . $conn->error);
                    $cartAlert = ["icon" => "error", "title" => "Could not add product", "text" => "Please try again later."];
                } else {
                    $productQuery->bind_param("i", $productId);
                    if (!$productQuery->execute()) {
                        error_log("Cart product lookup failed: " . $productQuery->error);
                        $cartAlert = ["icon" => "error", "title" => "Could not add product", "text" => "Please try again later."];
                    } else {
                        $productQuery->store_result();
                        if ($productQuery->num_rows === 0) {
                            $cartAlert = ["icon" => "error", "title" => "Product unavailable", "text" => "This product is no longer available."];
                        } else {
                            if (!isset($_SESSION["cart"]) || !is_array($_SESSION["cart"])) {
                                $_SESSION["cart"] = [];
                            }
                            $_SESSION["cart"][$productId] = (int)($_SESSION["cart"][$productId] ?? 0) + 1;
                            $cartAlert = ["icon" => "success", "title" => "Added to cart", "text" => "The product was added to your cart."];
                        }
                    }
                    $productQuery->close();
                }
            }
        } elseif ($action === "update") {
            $productId = filter_var($_POST["productId"] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($_POST["quantity"] ?? null, FILTER_VALIDATE_INT);
            if ($productId === false || $productId < 1 || $quantity === false || $quantity < 0) {
                $cartAlert = ["icon" => "error", "title" => "Invalid quantity", "text" => "Enter a valid quantity."];
            } elseif (!isset($_SESSION["cart"][$productId])) {
                $cartAlert = ["icon" => "error", "title" => "Product not in cart", "text" => "Refresh the cart and try again."];
            } else {
                if ($quantity === 0) {
                    unset($_SESSION["cart"][$productId]);
                } else {
                    $_SESSION["cart"][$productId] = $quantity;
                }
                $cartAlert = ["icon" => "success", "title" => "Cart updated", "text" => "Your cart was updated."];
            }
        } elseif ($action === "remove") {
            $productId = filter_var($_POST["productId"] ?? null, FILTER_VALIDATE_INT);
            if ($productId === false || $productId < 1 || !isset($_SESSION["cart"][$productId])) {
                $cartAlert = ["icon" => "error", "title" => "Product not in cart", "text" => "Refresh the cart and try again."];
            } else {
                unset($_SESSION["cart"][$productId]);
                $cartAlert = ["icon" => "success", "title" => "Item removed", "text" => "The product was removed from your cart."];
            }
        } else {
            $cartAlert = ["icon" => "error", "title" => "Invalid cart action", "text" => "Please try again."];
        }

        $_SESSION["cartAlert"] = $cartAlert;
        header("Location: ./cart.php", true, 303);
        exit;
    }

    $cartAlert = $_SESSION["cartAlert"] ?? null;
    unset($_SESSION["cartAlert"]);

    $cartProducts = [];
    $cartSubtotal = 0;
    $cartItemCount = 0;
    $cartItems = $_SESSION["cart"] ?? [];
    if (!is_array($cartItems)) {
        $cartItems = [];
    }
    $productsResult = $conn->query("SELECT id, name, price, image FROM products ORDER BY id DESC");
    if ($productsResult === false) {
        error_log("Unable to load cart products: " . $conn->error);
    } else {
        while ($product = $productsResult->fetch_assoc()) {
            $productId = (int)$product["id"];
            if (isset($cartItems[$productId]) && (int)$cartItems[$productId] > 0) {
                $product["quantity"] = (int)$cartItems[$productId];
                $product["lineTotal"] = (float)$product["price"] * $product["quantity"];
                $cartProducts[] = $product;
                $cartSubtotal += $product["lineTotal"];
                $cartItemCount += $product["quantity"];
            }
        }
    }

    require_once "./header.php";
?>

<main class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="mb-8 flex items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold">Your Cart</h1>
            <p class="mt-2 text-base-content/70"><?= $cartItemCount ?> <?= $cartItemCount === 1 ? "item" : "items" ?></p>
        </div>
        <a class="btn btn-outline" href="./">Continue shopping</a>
    </div>

    <?php if ($productsResult === false): ?>
        <div class="alert alert-error" role="alert">
            <span>Your cart could not be loaded. Please try again later.</span>
        </div>
    <?php elseif (count($cartProducts) === 0): ?>
        <div class="rounded-box border border-base-200 bg-base-100 p-8 text-center shadow-sm">
            <i class="fa-solid fa-cart-shopping mb-4 text-4xl text-base-content/40" aria-hidden="true"></i>
            <h2 class="text-xl font-semibold">Your cart is empty</h2>
            <p class="mt-2 text-base-content/70">Add a product to get started.</p>
            <a class="btn btn-primary mt-5" href="./">Browse products</a>
        </div>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($cartProducts as $product): ?>
                <article class="flex flex-col gap-4 rounded-box border border-base-200 bg-base-100 p-4 shadow-sm sm:flex-row sm:items-center">
                    <img
                        src="./assets/images/<?= htmlspecialchars($product["image"], ENT_QUOTES, "UTF-8") ?>"
                        alt="<?= htmlspecialchars($product["name"], ENT_QUOTES, "UTF-8") ?>"
                        class="h-24 w-24 rounded-lg object-cover"
                    >
                    <div class="min-w-0 flex-1">
                        <h2 class="font-semibold"><?= htmlspecialchars($product["name"], ENT_QUOTES, "UTF-8") ?></h2>
                        <p class="mt-1 text-base-content/70">৳<?= number_format((float)$product["price"], 0) ?> each</p>
                    </div>
                    <form method="post" class="flex items-center gap-2">
                        <input type="hidden" name="csrfToken" value="<?= htmlspecialchars($_SESSION["cartCsrfToken"], ENT_QUOTES, "UTF-8") ?>">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="productId" value="<?= (int)$product["id"] ?>">
                        <label class="sr-only" for="quantity-<?= (int)$product["id"] ?>">Quantity for <?= htmlspecialchars($product["name"], ENT_QUOTES, "UTF-8") ?></label>
                        <input class="input input-bordered w-20" id="quantity-<?= (int)$product["id"] ?>" type="number" name="quantity" min="0" step="1" value="<?= (int)$product["quantity"] ?>">
                        <button class="btn btn-outline btn-sm" type="submit">Update</button>
                    </form>
                    <div class="flex items-center justify-between gap-3 sm:w-40 sm:justify-end">
                        <strong>৳<?= number_format($product["lineTotal"], 0) ?></strong>
                        <form method="post">
                            <input type="hidden" name="csrfToken" value="<?= htmlspecialchars($_SESSION["cartCsrfToken"], ENT_QUOTES, "UTF-8") ?>">
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="productId" value="<?= (int)$product["id"] ?>">
                            <button class="btn btn-ghost btn-sm text-error" type="submit" aria-label="Remove <?= htmlspecialchars($product["name"], ENT_QUOTES, "UTF-8") ?>">
                                <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                Remove
                            </button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="mt-6 flex justify-end">
            <div class="w-full rounded-box border border-base-200 bg-base-100 p-5 shadow-sm sm:w-80">
                <div class="flex justify-between text-lg font-bold">
                    <span>Subtotal</span>
                    <span>৳<?= number_format($cartSubtotal, 0) ?></span>
                </div>
                <p class="mt-2 text-sm text-base-content/70">Shipping and taxes are calculated at checkout.</p>
                <a class="btn btn-primary mt-5 w-full" href="./checkout.php">Proceed to checkout</a>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php if ($cartAlert !== null): ?>
    <script>
        Swal.fire(<?= json_encode($cartAlert, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
    </script>
<?php endif; ?>

<?php
    require_once "./footer.php";
?>
