<?php
require_once "./db/db.php";
require_once "./header.php";

if (isset($_SESSION["user"])) {
    echo "<script>location.href = './'</script>";
}

if (isset($_POST["si123"])) {
    $email = $_POST["email"];
    $password = $_POST["password"];

    $query = "SELECT * FROM users WHERE email = '$email'";
    $checkEmail = $conn->query($query);

    if ($checkEmail->num_rows != 1) {
        echo '<script>Toastify({text: "Invalid credential", duration: 3000, gravity: "bottom", position: "right", style: {background: "linear-gradient(to right, #b03800, #cf2828)",}}).showToast()</script>';
    } else {
        $userInfo = $checkEmail->fetch_assoc();
        $olldHashPass = $userInfo["password"];

        if (!password_verify($password, $olldHashPass)) {
            echo '<script>Toastify({text: "Invalid credential", duration: 3000, gravity: "bottom", position: "right", style: {background: "linear-gradient(to right, #b03800, #cf2828)",}}).showToast()</script>';
        } else {
            $_SESSION["user"] = $userInfo;
            echo '<script>Swal.fire({
                title: "Login successfull",
                html: `Please go to <a href="./sign-in.php">Home Page</a> now`,
                icon: "success",
            }).then(() => {
                location.href = "./"
            })</script>';
        }
    }
}
?>
<div>
    <div class="w-max mx-auto p-4 my-10 border rounded shadow">
        <h1 class="mb-4 text-3xl">Sign-in</h1>
        <form action="" method="post">
            <div class="mb-3">
                <input type="email" placeholder="Your email" required class="input w-md" name="email">
            </div>
            <div class="mb-3">
                <input type="password" placeholder="Your password" required class="input w-md" name="password" minlength="6">
            </div>
            <button class="btn btn-primary" name="si123">Sign in</button>
        </form>
    </div>
</div>

<?php
require_once "./footer.php"
?>