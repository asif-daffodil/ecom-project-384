<?php
  $currentPage = basename($_SERVER["PHP_SELF"]);
?>

<div class="drawer-side is-drawer-close:overflow-visible">
    <label for="my-drawer-4" aria-label="close sidebar" class="drawer-overlay"></label>
    <div class="flex min-h-full flex-col items-start bg-base-200 is-drawer-close:w-14 is-drawer-open:w-64">
      <!-- Sidebar content here -->
      <ul class="menu w-full grow">
        <!-- List item -->
        <li>
          <a
            href="./Index.php"
            class="is-drawer-close:tooltip is-drawer-close:tooltip-right <?= $currentPage === 'Index.php' ? 'menu-active' : '' ?>"
            data-tip="Dashboard"
            <?= $currentPage === 'Index.php' ? 'aria-current="page"' : '' ?>
          >
            <i class="fa-solid fa-gauge-high my-1.5 inline-block size-4" aria-hidden="true"></i>
            <span class="is-drawer-close:hidden">Dashboard</span>
          </a>
        </li>

        <!-- List item -->
        <li>
          <a
            href="./products.php"
            class="is-drawer-close:tooltip is-drawer-close:tooltip-right <?= $currentPage === 'products.php' ? 'menu-active' : '' ?>"
            data-tip="Products"
            <?= $currentPage === 'products.php' ? 'aria-current="page"' : '' ?>
          >
            <i class="fa-solid fa-box-open my-1.5 inline-block size-4" aria-hidden="true"></i>
            <span class="is-drawer-close:hidden">Products</span>
          </a>
        </li>

        <!-- List item -->
        <li>
          <button class="is-drawer-close:tooltip is-drawer-close:tooltip-right" data-tip="Orders">
            <i class="fa-solid fa-receipt my-1.5 inline-block size-4" aria-hidden="true"></i>
            <span class="is-drawer-close:hidden">Orders</span>
          </button>
        </li>
      </ul>
    </div>
  </div>