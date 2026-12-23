<?php  
    require_once "./header.php";
?>

<div class="drawer lg:drawer-open">
  <input id="my-drawer-4" type="checkbox" class="drawer-toggle inline" />
  <div class="drawer-content">
    <!-- Navbar -->
    <?php  
        require_once "./navbar.php"
    ?>
    <!-- Page content here -->
    <div class="p-4">Dashboard</div>
  </div>

  <?php require_once "./sidebar.php" ?>
</div>

<?php  
    require_once "./footer.php"
?>
