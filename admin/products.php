<?php  
    session_start();
    require_once "../db/db.php";

    $productAlert = $_SESSION["productAlert"] ?? null;
    unset($_SESSION["productAlert"]);
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $productAlert = null;
    }

    if (!isset($_SESSION["csrfToken"])) {
        $_SESSION["csrfToken"] = bin2hex(random_bytes(32));
    }
    $csrfToken = $_SESSION["csrfToken"];

    if (isset($_POST["addProduct"])) {
        if (!hash_equals($csrfToken, $_POST["csrfToken"] ?? "")) {
            $productAlert = [
                "icon" => "error",
                "title" => "Request expired",
                "text" => "Refresh the page and try again.",
            ];
        } elseif (!isset($_FILES["image"]) || $_FILES["image"]["error"] !== UPLOAD_ERR_OK) {
            $productAlert = [
                "icon" => "error",
                "title" => "Image upload failed",
                "text" => "Please select an image and try again.",
            ];
        } else {
            $name = trim($_POST["name"] ?? "");
            $price = (int)($_POST["price"] ?? 0);
            $image = $_FILES["image"]["name"];
            $tmp_image = $_FILES["image"]["tmp_name"];

            // create unique name for the image
            $image_ext = pathinfo($image, PATHINFO_EXTENSION);
            $image_name = uniqid() . "." . $image_ext;

            // move the uploaded image to a specific directory
            if (move_uploaded_file($tmp_image, "../assets/images/" . $image_name)) {
                // insert product into database
                $insertProduct = $conn->prepare("INSERT INTO products (name, price, image) VALUES (?, ?, ?)");
                if ($insertProduct !== false) {
                    $insertProduct->bind_param("sis", $name, $price, $image_name);
                }

                if ($insertProduct !== false && $insertProduct->execute()) {
                    $productAlert = [
                        "icon" => "success",
                        "title" => "Product added",
                        "text" => "Product added successfully!",
                    ];
                    $insertProduct->close();
                } else {
                    if ($insertProduct !== false) {
                        error_log("Product insert failed: " . $insertProduct->error);
                        $insertProduct->close();
                    } else {
                        error_log("Product insert preparation failed: " . $conn->error);
                    }
                    $productAlert = [
                        "icon" => "error",
                        "title" => "Could not add product",
                        "text" => "The product could not be saved. Please try again.",
                    ];
                }
            } else {
                $productAlert = [
                    "icon" => "error",
                    "title" => "Image upload failed",
                    "text" => "The image could not be uploaded. Please try again.",
                ];
            }
        }

        $_SESSION["productAlert"] = $productAlert;
        header("Location: ./products.php", true, 303);
        exit;
    }

    if (isset($_POST["updateProduct"])) {
        $productId = filter_var($_POST["productId"] ?? null, FILTER_VALIDATE_INT);
        $name = trim($_POST["name"] ?? "");
        $price = filter_var($_POST["price"] ?? null, FILTER_VALIDATE_INT);
        $imageUpload = $_FILES["image"] ?? null;
        $newImageName = null;

        if (!hash_equals($csrfToken, $_POST["csrfToken"] ?? "")) {
            $productAlert = ["icon" => "error", "title" => "Request expired", "text" => "Refresh the page and try again."];
        } elseif ($productId === false || $productId < 1 || $name === "" || strlen($name) > 255 || $price === false || $price < 0) {
            $productAlert = ["icon" => "error", "title" => "Invalid product details", "text" => "Check the product name and whole-number price."];
        } elseif ($imageUpload !== null && $imageUpload["error"] !== UPLOAD_ERR_NO_FILE && $imageUpload["error"] !== UPLOAD_ERR_OK) {
            $productAlert = ["icon" => "error", "title" => "Image upload failed", "text" => "Choose an image and try again."];
        } else {
            $imageUploadPath = null;
            if ($imageUpload !== null && $imageUpload["error"] === UPLOAD_ERR_OK) {
                $imageInfo = getimagesize($imageUpload["tmp_name"]);
                $fileInfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $fileInfo->file($imageUpload["tmp_name"]);
                $imageTypes = ["image/jpeg" => "jpg", "image/png" => "png", "image/gif" => "gif", "image/webp" => "webp"];

                if ($imageUpload["size"] > 5 * 1024 * 1024 || $imageInfo === false || !isset($imageTypes[$mimeType])) {
                    $productAlert = ["icon" => "error", "title" => "Invalid image", "text" => "Upload a JPEG, PNG, GIF, or WebP image smaller than 5 MB."];
                } else {
                    $newImageName = bin2hex(random_bytes(16)) . "." . $imageTypes[$mimeType];
                    $imageUploadPath = "../assets/images/" . $newImageName;
                    if (!move_uploaded_file($imageUpload["tmp_name"], $imageUploadPath)) {
                        $productAlert = ["icon" => "error", "title" => "Image upload failed", "text" => "The image could not be uploaded. Please try again."];
                        $newImageName = null;
                    }
                }
            }

            if ($productAlert === null) {
                if ($newImageName !== null) {
                    $updateProduct = $conn->prepare("UPDATE products SET name = ?, price = ?, image = ? WHERE id = ?");
                    if ($updateProduct !== false) {
                        $updateProduct->bind_param("sisi", $name, $price, $newImageName, $productId);
                    }
                } else {
                    $updateProduct = $conn->prepare("UPDATE products SET name = ?, price = ? WHERE id = ?");
                    if ($updateProduct !== false) {
                        $updateProduct->bind_param("sii", $name, $price, $productId);
                    }
                }

                if ($updateProduct === false) {
                    error_log("Product update preparation failed: " . $conn->error);
                    if ($newImageName !== null) {
                        unlink($imageUploadPath);
                    }
                    $productAlert = ["icon" => "error", "title" => "Could not update product", "text" => "Please try again."];
                } elseif ($updateProduct->execute()) {
                    $productAlert = ["icon" => "success", "title" => "Product updated", "text" => "Product updated successfully."];
                    $updateProduct->close();
                } else {
                    error_log("Product update failed: " . $updateProduct->error);
                    $updateProduct->close();
                    if ($newImageName !== null) {
                        unlink($imageUploadPath);
                    }
                    $productAlert = ["icon" => "error", "title" => "Could not update product", "text" => "Please try again."];
                }
            }
        }

        $_SESSION["productAlert"] = $productAlert;
        header("Location: ./products.php", true, 303);
        exit;
    }

    if (isset($_POST["deleteProduct"])) {
        $productId = filter_var($_POST["productId"] ?? null, FILTER_VALIDATE_INT);
        if (!hash_equals($csrfToken, $_POST["csrfToken"] ?? "")) {
            $productAlert = ["icon" => "error", "title" => "Request expired", "text" => "Refresh the page and try again."];
        } elseif ($productId === false || $productId < 1) {
            $productAlert = ["icon" => "error", "title" => "Invalid product", "text" => "The product could not be deleted."];
        } else {
            $deleteProduct = $conn->prepare("DELETE FROM products WHERE id = ?");
            if ($deleteProduct === false) {
                error_log("Product delete preparation failed: " . $conn->error);
                $productAlert = ["icon" => "error", "title" => "Could not delete product", "text" => "Please try again."];
            } else {
                $deleteProduct->bind_param("i", $productId);
                if ($deleteProduct->execute() && $deleteProduct->affected_rows > 0) {
                    $productAlert = ["icon" => "success", "title" => "Product deleted", "text" => "Product deleted successfully."];
                } else {
                    $productAlert = ["icon" => "error", "title" => "Product not found", "text" => "The product could not be deleted."];
                }
                $deleteProduct->close();
            }
        }

        $_SESSION["productAlert"] = $productAlert;
        header("Location: ./products.php", true, 303);
        exit;
    }

    $productsResult = $conn->query("SELECT id, name, price, image FROM products ORDER BY id DESC");
    if ($productsResult === false) {
        error_log("Unable to load products: " . $conn->error);
    }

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
    <main class="p-4">
      <div class="mb-6 flex items-center justify-between">
        <h1 class="text-2xl font-bold">Products</h1>
        <button class="btn btn-primary" type="button" onclick="add_product_modal.showModal()">
          <i class="fa-solid fa-plus" aria-hidden="true"></i>
          Add Product
        </button>
      </div>

      <dialog id="add_product_modal" class="modal">
        <div class="modal-box">
          <h2 class="text-lg font-bold">Add Product</h2>
          <form method="post" enctype="multipart/form-data" class="mt-4 space-y-4">
            <input type="hidden" name="csrfToken" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>">
            <label class="form-control block">
              <span class="label-text mb-2 block">Product name</span>
              <input class="input input-bordered w-full" type="text" name="name" placeholder="Enter product name" required>
            </label>

            <label class="form-control block">
              <span class="label-text mb-2 block">Price</span>
              <input class="input input-bordered w-full" type="number" name="price" min="0" step="1" placeholder="0" required>
            </label>

            <label class="form-control block">
              <span class="label-text mb-2 block">Product image</span>
              <input class="file-input file-input-bordered w-full" type="file" name="image" accept="image/*" required>
            </label>

            <div class="modal-action">
              <button class="btn" type="button" onclick="add_product_modal.close()">Cancel</button>
              <button class="btn btn-primary" type="submit" name="addProduct">Add Product</button>
            </div>
          </form>
        </div>
        <form method="dialog" class="modal-backdrop">
          <button aria-label="Close dialog">close</button>
        </form>
      </dialog>

      <div class="overflow-x-auto rounded-box bg-base-100 p-4 shadow">
        <table id="productsTable" class="display w-full">
          <thead>
            <tr>
              <th>ID</th>
              <th>Image</th>
              <th>Name</th>
              <th>Price</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($productsResult !== false): ?>
              <?php while ($product = $productsResult->fetch_assoc()): ?>
                <tr>
                  <td><?= htmlspecialchars((string)$product["id"], ENT_QUOTES, "UTF-8") ?></td>
                  <td>
                    <img
                      src="../assets/images/<?= htmlspecialchars($product["image"], ENT_QUOTES, "UTF-8") ?>"
                      alt="<?= htmlspecialchars($product["name"], ENT_QUOTES, "UTF-8") ?>"
                      class="h-14 w-14 rounded object-cover"
                    >
                  </td>
                  <td><?= htmlspecialchars($product["name"], ENT_QUOTES, "UTF-8") ?></td>
                  <td><?= htmlspecialchars((string)$product["price"], ENT_QUOTES, "UTF-8") ?></td>
                  <td class="whitespace-nowrap">
                    <button
                      class="btn btn-sm btn-info"
                      type="button"
                      data-product-id="<?= htmlspecialchars((string)$product["id"], ENT_QUOTES, "UTF-8") ?>"
                      data-product-name="<?= htmlspecialchars($product["name"], ENT_QUOTES, "UTF-8") ?>"
                      data-product-price="<?= htmlspecialchars((string)$product["price"], ENT_QUOTES, "UTF-8") ?>"
                      onclick="openEditProduct(this)"
                    >
                      <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                      Edit
                    </button>
                    <form method="post" class="inline" onsubmit="return confirmDeleteProduct(event, this)">
                      <input type="hidden" name="csrfToken" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>">
                      <input type="hidden" name="productId" value="<?= htmlspecialchars((string)$product["id"], ENT_QUOTES, "UTF-8") ?>">
                      <input type="hidden" name="deleteProduct" value="1">
                      <button class="btn btn-sm btn-error" type="submit">
                        <i class="fa-solid fa-trash" aria-hidden="true"></i>
                        Delete
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <dialog id="edit_product_modal" class="modal">
        <div class="modal-box">
          <h2 class="text-lg font-bold">Edit Product</h2>
          <form method="post" enctype="multipart/form-data" class="mt-4 space-y-4">
            <input type="hidden" name="csrfToken" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>">
            <input type="hidden" name="productId" id="edit_product_id">
            <label class="form-control block">
              <span class="label-text mb-2 block">Product name</span>
              <input class="input input-bordered w-full" type="text" name="name" id="edit_product_name" maxlength="255" required>
            </label>
            <label class="form-control block">
              <span class="label-text mb-2 block">Price</span>
              <input class="input input-bordered w-full" type="number" name="price" id="edit_product_price" min="0" step="1" required>
            </label>
            <label class="form-control block">
              <span class="label-text mb-2 block">Replace image (optional)</span>
              <input class="file-input file-input-bordered w-full" type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp">
            </label>
            <div class="modal-action">
              <button class="btn" type="button" onclick="edit_product_modal.close()">Cancel</button>
              <button class="btn btn-primary" type="submit" name="updateProduct">Save Changes</button>
            </div>
          </form>
        </div>
        <form method="dialog" class="modal-backdrop">
          <button aria-label="Close dialog">close</button>
        </form>
      </dialog>
    </main>
  </div>

  <?php require_once "./sidebar.php" ?>
</div>

<?php if ($productAlert !== null): ?>
  <script>
    Swal.fire(<?= json_encode($productAlert, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
  </script>
<?php endif; ?>

<?php if ($productsResult === false): ?>
  <script>
    Swal.fire({
      icon: "error",
      title: "Unable to load products",
      text: "Please refresh the page or try again later."
    });
  </script>
<?php endif; ?>

<script>
  function openEditProduct(button) {
    document.getElementById("edit_product_id").value = button.dataset.productId;
    document.getElementById("edit_product_name").value = button.dataset.productName;
    document.getElementById("edit_product_price").value = button.dataset.productPrice;
    document.getElementById("edit_product_modal").showModal();
  }

  function confirmDeleteProduct(event, form) {
    event.preventDefault();
    Swal.fire({
      title: "Delete this product?",
      text: "This action cannot be undone.",
      icon: "warning",
      showCancelButton: true,
      confirmButtonText: "Delete",
      confirmButtonColor: "#dc2626"
    }).then((result) => {
      if (result.isConfirmed) {
        form.submit();
      }
    });
    return false;
  }

  new DataTable("#productsTable", {
    pageLength: 5,
    lengthMenu: [5, 10, 25, 50, 100],
    order: [[0, "desc"]]
  });
</script>

<?php  
    require_once "./footer.php"
?>
