<?php
    $cartItemCount = 0;
    if (isset($_SESSION["cart"]) && is_array($_SESSION["cart"])) {
        foreach ($_SESSION["cart"] as $quantity) {
            $cartItemCount += max(0, (int)$quantity);
        }
    }
?>
<div class="navbar bg-base-100 shadow-sm">
    <div class="flex-1">
        <a class="btn btn-ghost text-xl" href="./">eCom384</a>
    </div>
    <div class="navbar-center hidden lg:flex">
        <ul class="menu menu-horizontal px-1">
            <li><a href="./shop.php">Shop</a></li>
            <li><a href="./#featured-products">Products</a></li>
        </ul>
    </div>
    <div class="flex-none">
        <div class="dropdown dropdown-end">
            <div tabindex="0" role="button" class="btn btn-ghost btn-circle" aria-label="Shopping cart, <?= $cartItemCount ?> items">
                <div class="indicator">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <span class="badge badge-sm indicator-item"><?= $cartItemCount ?></span>
                </div>
            </div>
            <div
                tabindex="0"
                class="card card-sm dropdown-content bg-base-100 z-1 mt-3 w-52 shadow">
                <div class="card-body">
                    <span class="text-lg font-bold"><?= $cartItemCount ?> <?= $cartItemCount === 1 ? "Item" : "Items" ?></span>
                    <span class="text-info">Your shopping cart</span>
                    <div class="card-actions">
                        <a class="btn btn-primary btn-block" href="./cart.php">View cart</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="dropdown dropdown-end">
            <?php if (isset($_SESSION["user"])) { ?>
                <div tabindex="0" role="button" class="btn btn-ghost btn-circle avatar">
                    <div class="w-10 rounded-full">
                        <img
                            alt="Tailwind CSS Navbar component"
                            src="<?= isset($_SESSION["user"]["pic"]) && $_SESSION["user"]["pic"] ? "./assets/images/" . htmlspecialchars($_SESSION["user"]["pic"]) : "https://img.daisyui.com/images/stock/photo-1534528741775-53994a69daeb.webp" ?>" />
                    </div>
                </div>
                <ul
                    tabindex="-1"
                    class="menu menu-sm dropdown-content bg-base-100 rounded-box z-1 mt-3 w-52 p-2 shadow">
                    <li>
                        <a href="./profile.php" class="justify-between">
                            Profile
                            <span class="badge">New</span>
                        </a>
                    </li>
                    <?php if (isset($_SESSION["user"]) && $_SESSION["user"]["role"] == "admin") { ?>
                        <li>
                            <a href="./admin/index.php">
                                Admin panel
                            </a>
                        </li>
                    <?php } ?>
                    <li><a href="./change-password.php">Change password</a></li>
                    <li><a href="./logout.php">Logout</a></li>
                </ul>
            <?php } else { ?>
                <ul class="menu menu-horizontal px-1">
                    <li><a href="./sign-in.php">Sign in</a></li>
                    <li><a href="./sign-up.php">Sign up</a></li>
                </ul>
            <?php } ?>
        </div>
    </div>
</div>