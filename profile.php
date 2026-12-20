<?php
require_once "./db/db.php";
require_once "./header.php";

if (!isset($_SESSION["user"])) {
    echo "<script>location.href = './sign-in.php'</script>";
    exit;
}

$id = $_SESSION["user"]["id"];

if (isset($_POST["p123"])) {
    $name = $_POST["name"];
    $gender = $_POST["gender"];
    $address = $_POST["address"];
    $email = $_POST["email"];

    $name = $conn->real_escape_string($name);
    $gender = $conn->real_escape_string($gender);
    $address = $conn->real_escape_string($address);
    $email = $conn->real_escape_string($email);

    $query = "SELECT * FROM users WHERE email = '$email' AND id != '$id'";
    if ($conn->query($query)->num_rows > 0) {
        echo '<script>Toastify({text: "Email already exists", duration: 3000, gravity: "bottom", position: "right", style: {background: "linear-gradient(to right, #b03800, #cf2828)",}}).showToast()</script>';
    } else {
        $query = "UPDATE users SET name = '$name', gender = '$gender', address = '$address', email = '$email' WHERE id = '$id'";

        if ($conn->query($query)) {
            $_SESSION["user"]["name"] = $name;
            $_SESSION["user"]["gender"] = $gender;
            $_SESSION["user"]["address"] = $address;
            $_SESSION["user"]["email"] = $email;

            echo '<script>Swal.fire({
                title: "Profile updated successfully",
                icon: "success",
            })</script>';
        }
    }
}

if (isset($_POST["pic123"])) {
    if ($_FILES["pic"]["error"] == 0) {
        $allowedTypes = ["image/jpeg", "image/png", "image/gif", "image/webp"];
        $fileType = $_FILES["pic"]["type"];

        if (in_array($fileType, $allowedTypes)) {
            $fileName = time() . "_" . basename($_FILES["pic"]["name"]);
            $fileName = str_replace(" ", "_", $fileName);
            $uploadPath = "./assets/images/" . $fileName;

            if (move_uploaded_file($_FILES["pic"]["tmp_name"], $uploadPath)) {
                $fileName = $conn->real_escape_string($fileName);
                $query = "UPDATE users SET pic = '$fileName' WHERE id = '$id'";

                if ($conn->query($query)) {
                    $_SESSION["user"]["pic"] = $fileName;
                    echo '<script>Swal.fire({
                        title: "Profile picture updated successfully",
                        icon: "success",
                    })</script>';
                }
            }
        } else {
            echo '<script>Toastify({text: "Please select an image file", duration: 3000, gravity: "bottom", position: "right", style: {background: "linear-gradient(to right, #b03800, #cf2828)",}}).showToast()</script>';
        }
    }
}

$query = "SELECT * FROM users WHERE id = '$id'";
$userInfo = $conn->query($query)->fetch_assoc();
?>
<div class="flex flex-wrap justify-center gap-5 my-5">
    <div class="w-max p-4 border rounded shadow">
        <h1 class="mb-4 text-3xl">Profile</h1>
        <form action="" method="post">
            <div class="mb-3">
                <input type="text" placeholder="Your name" required class="input w-md" name="name" value="<?= $userInfo["name"] ?>">
            </div>
            <div class="mb-3">
                <select required class="select w-md" name="gender">
                    <option value="" disabled <?= $userInfo["gender"] == "" ? "selected" : "" ?>>Select gender</option>
                    <option value="male" <?= $userInfo["gender"] == "male" ? "selected" : "" ?>>Male</option>
                    <option value="female" <?= $userInfo["gender"] == "female" ? "selected" : "" ?>>Female</option>
                </select>
            </div>
            <div class="mb-3">
                <input type="text" placeholder="Your address" required class="input w-md" name="address" value="<?= $userInfo["address"] ?>">
            </div>
            <div class="mb-3">
                <input type="email" placeholder="Your email" required class="input w-md" name="email" value="<?= $userInfo["email"] ?>">
            </div>
            <button class="btn btn-primary" name="p123">Update profile</button>
        </form>
    </div>
    <div class="w-max p-4 border rounded shadow">
        <h1 class="mb-4 text-3xl">Profile picture</h1>
        <img class="w-48 h-48 object-cover rounded mb-3" src="<?= $userInfo["pic"] ? "./assets/images/" . htmlspecialchars($userInfo["pic"]) : "https://img.daisyui.com/images/stock/photo-1534528741775-53994a69daeb.webp" ?>" alt="Profile picture">
        <form action="" method="post" enctype="multipart/form-data">
            <div class="mb-3">
                <input type="file" required accept="image/jpeg,image/png,image/gif,image/webp" class="file-input w-md" name="pic">
            </div>
            <button class="btn btn-primary" name="pic123">Change picture</button>
        </form>
    </div>
</div>
<?php
require_once "./footer.php"
?>
