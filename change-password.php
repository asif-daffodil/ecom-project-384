<?php
require_once "./db/db.php";
require_once "./header.php";

if (!isset($_SESSION["user"])) {
    echo "<script>location.href = './sign-in.php'</script>";
    exit;
}

if (isset($_POST["cp123"])) {
    $old_pass = $_POST["old_pass"];
    $new_pass = $_POST["new_pass"];
    $confirm_pass = $_POST["confirm_pass"];
    $id = $_SESSION["user"]["id"];

    $query = "SELECT * FROM users WHERE id = '$id'";
    $checkUser = $conn->query($query);
    $userInfo = $checkUser->fetch_assoc();

    if (!password_verify($old_pass, $userInfo["password"])) {
        echo '<script>Toastify({text: "Old password is incorrect", duration: 3000, gravity: "bottom", position: "right", style: {background: "linear-gradient(to right, #b03800, #cf2828)",}}).showToast()</script>';
    } elseif ($new_pass !== $confirm_pass) {
        echo '<script>Toastify({text: "New passwords do not match", duration: 3000, gravity: "bottom", position: "right", style: {background: "linear-gradient(to right, #b03800, #cf2828)",}}).showToast()</script>';
    } else {
        $new_pass = password_hash($new_pass, PASSWORD_DEFAULT);
        $query = "UPDATE users SET password = '$new_pass' WHERE id = '$id'";

        if ($conn->query($query)) {
            $_SESSION["user"]["password"] = $new_pass;
            echo '<script>Swal.fire({
                title: "Password changed successfully",
                icon: "success",
            }).then(() => {
                location.href = "./"
            })</script>';
        }
    }
}
?>
<div>
    <div class="w-max mx-auto p-4 my-5 border rounded shadow">
        <h1 class="mb-4 text-3xl">Change password</h1>
        <form action="" method="post">
            <div class="mb-3">
                <input type="password" placeholder="Old password" required class="input w-md" name="old_pass">
            </div>
            <div class="mb-3">
                <input type="password" placeholder="New password" required class="input w-md" name="new_pass" minlength="6">
            </div>
            <div class="mb-3">
                <input type="password" placeholder="Confirm password" required class="input w-md" name="confirm_pass" minlength="6">
            </div>
            <button class="btn btn-primary" name="cp123">Change password</button>
        </form>
    </div>
</div>
<?php
require_once "./footer.php"
?>