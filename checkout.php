<?php
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    require_once "./db/db.php";

    if (!isset($_SESSION["cartCsrfToken"])) {
        $_SESSION["cartCsrfToken"] = bin2hex(random_bytes(32));
    }

    $ordersTableCreated = $conn->query(
        "CREATE TABLE IF NOT EXISTS store_orders (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            customer_name VARCHAR(120) NOT NULL,
            phone VARCHAR(30) NOT NULL,
            email VARCHAR(254) NULL,
            address TEXT NOT NULL,
            notes TEXT NULL,
            payment_method VARCHAR(32) NOT NULL,
            subtotal DECIMAL(12, 2) NOT NULL,
            total DECIMAL(12, 2) NOT NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'pending',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB"
    );
    $itemsTableCreated = $ordersTableCreated
        ? $conn->query(
            "CREATE TABLE IF NOT EXISTS store_order_items (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                order_id INT UNSIGNED NOT NULL,
                product_id INT NOT NULL,
                product_name VARCHAR(255) NOT NULL,
                unit_price DECIMAL(12, 2) NOT NULL,
                quantity INT UNSIGNED NOT NULL,
                CONSTRAINT fk_store_order_items_order
                    FOREIGN KEY (order_id) REFERENCES store_orders(id) ON DELETE CASCADE
            ) ENGINE=InnoDB"
        )
        : false;

    if ($ordersTableCreated === false || $itemsTableCreated === false) {
        error_log("Unable to initialize checkout tables: " . $conn->error);
    }

    $formValues = [
        "customerName" => "",
        "phone" => "",
        "email" => "",
        "address" => "",
        "notes" => "",
    ];
    $checkoutError = null;
    $checkoutSuccessOrderId = $_SESSION["checkoutSuccessOrderId"] ?? null;
    unset($_SESSION["checkoutSuccessOrderId"]);

    $cartItems = $_SESSION["cart"] ?? [];
    if (!is_array($cartItems)) {
        $cartItems = [];
    }
    $checkoutProducts = [];
    $subtotal = 0.0;
    $cartIsValid = true;

    if ($ordersTableCreated !== false && $itemsTableCreated !== false && $cartItems !== []) {
        $productQuery = $conn->prepare("SELECT id, name, price FROM products WHERE id = ?");
        if ($productQuery === false) {
            error_log("Checkout product lookup preparation failed: " . $conn->error);
            $checkoutError = "Your cart could not be loaded. Please try again later.";
            $cartIsValid = false;
        } else {
            foreach ($cartItems as $rawProductId => $rawQuantity) {
                $productId = filter_var($rawProductId, FILTER_VALIDATE_INT);
                $quantity = filter_var($rawQuantity, FILTER_VALIDATE_INT);
                if ($productId === false || $productId < 1 || $quantity === false || $quantity < 1) {
                    $cartIsValid = false;
                    continue;
                }

                $productQuery->bind_param("i", $productId);
                if (!$productQuery->execute()) {
                    error_log("Checkout product lookup failed: " . $productQuery->error);
                    $checkoutError = "Your cart could not be loaded. Please try again later.";
                    $cartIsValid = false;
                    break;
                }
                $product = $productQuery->get_result()->fetch_assoc();
                if ($product === null) {
                    $cartIsValid = false;
                    continue;
                }

                $product["quantity"] = $quantity;
                $product["lineTotal"] = (float)$product["price"] * $quantity;
                $checkoutProducts[] = $product;
                $subtotal += $product["lineTotal"];
            }
            $productQuery->close();
        }
    }

    if (!$cartIsValid && $checkoutError === null) {
        $checkoutError = "One or more items in your cart are no longer available. Please return to your cart and review it.";
    }

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        foreach ($formValues as $key => $defaultValue) {
            $formValues[$key] = trim((string)($_POST[$key] ?? $defaultValue));
        }

        $submittedToken = (string)($_POST["csrfToken"] ?? "");
        if (!hash_equals($_SESSION["cartCsrfToken"], $submittedToken)) {
            $checkoutError = "Your checkout session expired. Refresh the page and try again.";
        } elseif ($ordersTableCreated === false || $itemsTableCreated === false) {
            $checkoutError = "Checkout is temporarily unavailable. Please try again later.";
        } elseif ($checkoutProducts === [] || !$cartIsValid) {
            $checkoutError = $checkoutError ?? "Your cart is empty or contains unavailable products.";
        } elseif (
            $formValues["customerName"] === ""
            || strlen($formValues["customerName"]) > 120
            || $formValues["phone"] === ""
            || strlen($formValues["phone"]) > 30
            || $formValues["address"] === ""
            || strlen($formValues["address"]) > 5000
            || strlen($formValues["notes"]) > 5000
            || strlen($formValues["email"]) > 254
            || ($formValues["email"] !== "" && !filter_var($formValues["email"], FILTER_VALIDATE_EMAIL))
        ) {
            $checkoutError = "Enter a valid name, phone number, delivery address, and optional email.";
        } else {
            $paymentMethod = "cash_on_delivery";
            $orderStatus = "pending";
            $total = $subtotal;
            $orderInsert = $conn->prepare(
                "INSERT INTO store_orders
                    (customer_name, phone, email, address, notes, payment_method, subtotal, total, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            if ($orderInsert === false) {
                error_log("Checkout order preparation failed: " . $conn->error);
                $checkoutError = "Your order could not be placed. Please try again later.";
            } elseif (!$conn->begin_transaction()) {
                error_log("Checkout transaction could not start: " . $conn->error);
                $checkoutError = "Your order could not be placed. Please try again later.";
            } else {
                $orderInsert->bind_param(
                    "ssssssdds",
                    $formValues["customerName"],
                    $formValues["phone"],
                    $formValues["email"],
                    $formValues["address"],
                    $formValues["notes"],
                    $paymentMethod,
                    $subtotal,
                    $total,
                    $orderStatus
                );

                if (!$orderInsert->execute()) {
                    error_log("Checkout order insert failed: " . $orderInsert->error);
                    $conn->rollback();
                    $checkoutError = "Your order could not be placed. Please try again later.";
                } else {
                    $orderId = (int)$conn->insert_id;
                    $itemInsert = $conn->prepare(
                        "INSERT INTO store_order_items (order_id, product_id, product_name, unit_price, quantity)
                         VALUES (?, ?, ?, ?, ?)"
                    );

                    if ($itemInsert === false) {
                        error_log("Checkout order-item preparation failed: " . $conn->error);
                        $conn->rollback();
                        $checkoutError = "Your order could not be placed. Please try again later.";
                    } else {
                        $itemsSaved = true;
                        foreach ($checkoutProducts as $product) {
                            $productId = (int)$product["id"];
                            $productName = $product["name"];
                            $unitPrice = (float)$product["price"];
                            $quantity = (int)$product["quantity"];
                            $itemInsert->bind_param("iisdi", $orderId, $productId, $productName, $unitPrice, $quantity);
                            if (!$itemInsert->execute()) {
                                error_log("Checkout order-item insert failed: " . $itemInsert->error);
                                $itemsSaved = false;
                                break;
                            }
                        }
                        $itemInsert->close();

                        if (!$itemsSaved || !$conn->commit()) {
                            $conn->rollback();
                            $checkoutError = "Your order could not be placed. Please try again later.";
                        } else {
                            unset($_SESSION["cart"]);
                            $_SESSION["checkoutSuccessOrderId"] = $orderId;
                            header("Location: ./checkout.php", true, 303);
                            exit;
                        }
                    }
                }
                $orderInsert->close();
            }
        }
    }

    if ($checkoutSuccessOrderId === null && $checkoutProducts === [] && $checkoutError === null) {
        header("Location: ./cart.php", true, 303);
        exit;
    }

    require_once "./header.php";
?>

<main class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
    <?php if ($checkoutSuccessOrderId !== null): ?>
        <section class="mx-auto max-w-2xl rounded-box border border-success/30 bg-base-100 p-8 text-center shadow-sm sm:p-12">
            <i class="fa-solid fa-circle-check text-5xl text-success" aria-hidden="true"></i>
            <h1 class="mt-4 text-3xl font-bold">Order placed successfully</h1>
            <p class="mt-3 text-base-content/70">
                Your order number is <strong>#<?= (int)$checkoutSuccessOrderId ?></strong>.
                Pay in cash when your order is delivered.
            </p>
            <a class="btn btn-primary mt-6" href="./shop.php">Continue shopping</a>
        </section>
    <?php else: ?>
        <div class="mb-8">
            <a class="link link-hover mb-4 inline-flex items-center gap-2" href="./cart.php">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                Back to cart
            </a>
            <h1 class="text-3xl font-bold sm:text-4xl">Checkout</h1>
            <p class="mt-2 text-base-content/70">Enter your delivery details and choose cash on delivery.</p>
        </div>

        <?php if ($checkoutError !== null): ?>
            <div class="alert alert-error mb-6" role="alert">
                <span><?= htmlspecialchars($checkoutError, ENT_QUOTES, "UTF-8") ?></span>
            </div>
        <?php endif; ?>

        <?php if ($ordersTableCreated === false || $itemsTableCreated === false): ?>
            <div class="alert alert-error" role="alert">
                <span>Checkout is temporarily unavailable. Please try again later.</span>
            </div>
        <?php elseif ($checkoutProducts !== []): ?>
            <form method="post" class="grid gap-8 lg:grid-cols-[1fr_22rem]">
                <section class="space-y-6">
                    <div class="rounded-box border border-base-200 bg-base-100 p-5 shadow-sm sm:p-7">
                        <h2 class="mb-5 text-xl font-semibold">Delivery information</h2>
                        <input type="hidden" name="csrfToken" value="<?= htmlspecialchars($_SESSION["cartCsrfToken"], ENT_QUOTES, "UTF-8") ?>">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <label class="form-control sm:col-span-2">
                                <span class="label-text mb-2 font-medium">Full name <span class="text-error">*</span></span>
                                <input class="input input-bordered w-full" type="text" name="customerName" maxlength="120" autocomplete="name" required value="<?= htmlspecialchars($formValues["customerName"], ENT_QUOTES, "UTF-8") ?>">
                            </label>
                            <label class="form-control">
                                <span class="label-text mb-2 font-medium">Phone number <span class="text-error">*</span></span>
                                <input class="input input-bordered w-full" type="tel" name="phone" maxlength="30" autocomplete="tel" required value="<?= htmlspecialchars($formValues["phone"], ENT_QUOTES, "UTF-8") ?>">
                            </label>
                            <label class="form-control">
                                <span class="label-text mb-2 font-medium">Email (optional)</span>
                                <input class="input input-bordered w-full" type="email" name="email" maxlength="254" autocomplete="email" value="<?= htmlspecialchars($formValues["email"], ENT_QUOTES, "UTF-8") ?>">
                            </label>
                            <label class="form-control sm:col-span-2">
                                <span class="label-text mb-2 font-medium">Full delivery address <span class="text-error">*</span></span>
                                <textarea class="textarea textarea-bordered w-full" name="address" rows="4" maxlength="5000" autocomplete="street-address" required><?= htmlspecialchars($formValues["address"], ENT_QUOTES, "UTF-8") ?></textarea>
                            </label>
                            <label class="form-control sm:col-span-2">
                                <span class="label-text mb-2 font-medium">Order notes (optional)</span>
                                <textarea class="textarea textarea-bordered w-full" name="notes" rows="2" maxlength="5000" placeholder="Delivery instructions"><?= htmlspecialchars($formValues["notes"], ENT_QUOTES, "UTF-8") ?></textarea>
                            </label>
                        </div>
                    </div>

                    <fieldset class="rounded-box border border-base-200 bg-base-100 p-5 shadow-sm sm:p-7">
                        <legend class="px-1 text-xl font-semibold">Payment method</legend>
                        <label class="mt-3 flex cursor-pointer items-start gap-4 rounded-lg border border-primary/40 bg-primary/5 p-4">
                            <input class="radio radio-primary mt-1" type="radio" name="paymentMethod" value="cash_on_delivery" checked disabled>
                            <span>
                                <span class="flex items-center gap-2 font-semibold">
                                    <i class="fa-solid fa-money-bill-wave text-primary" aria-hidden="true"></i>
                                    Cash on delivery
                                </span>
                                <span class="mt-1 block text-sm text-base-content/70">Pay the delivery person in cash when your order arrives.</span>
                            </span>
                        </label>
                    </fieldset>
                </section>

                <aside class="h-fit rounded-box border border-base-200 bg-base-100 p-5 shadow-sm sm:p-7">
                    <h2 class="text-xl font-semibold">Order summary</h2>
                    <ul class="mt-5 space-y-4">
                        <?php foreach ($checkoutProducts as $product): ?>
                            <li class="flex justify-between gap-4 text-sm">
                                <span class="min-w-0">
                                    <?= htmlspecialchars($product["name"], ENT_QUOTES, "UTF-8") ?>
                                    <span class="text-base-content/60">× <?= (int)$product["quantity"] ?></span>
                                </span>
                                <span class="shrink-0 font-medium">৳<?= number_format($product["lineTotal"], 0) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="mt-5 space-y-3 border-t border-base-200 pt-4">
                        <div class="flex justify-between text-lg font-bold">
                            <span>Total due on delivery</span>
                            <span>৳<?= number_format($subtotal, 0) ?></span>
                        </div>
                        <p class="text-sm text-base-content/70">No online payment is collected at checkout.</p>
                    </div>
                    <button class="btn btn-primary mt-6 w-full" type="submit">
                        <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
                        Place COD order
                    </button>
                </aside>
            </form>
        <?php else: ?>
            <div class="alert" role="status">
                <span>Your cart is empty. Add products before checking out.</span>
                <a class="btn btn-primary btn-sm" href="./shop.php">Browse shop</a>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</main>

<?php
    require_once "./footer.php";
?>
