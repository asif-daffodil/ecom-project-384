<?php
require_once "./db/db.php";
require_once "./header.php";

if (isset($_SESSION["user"])) {
    echo "<script>location.href = './'</script>";
}

if (isset($_POST["su123"])) {
    $name = $_POST["name"];
    $email = $_POST["email"];
    $password = $_POST["password"];
    $password = password_hash($password, PASSWORD_DEFAULT);

    // check email already exicts
    $query = "SELECT * FROM users WHERE email = '$email'";
    if ($conn->query($query)->num_rows > 0) {
        echo '<script>Toastify({text: "Email already exicts", duration: 3000, gravity: "bottom", position: "right", style: {background: "linear-gradient(to right, #b03800, #cf2828)",}}).showToast()</script>';
    } else {
        $query = "INSERT INTO users (name, email, password) VALUES ('$name', '$email', '$password')";

        if ($conn->query($query)) {
            echo '<script>Swal.fire({
                title: "Registration successfull",
                html: `Please try to <a href="./sign-in.php">sign-in</a> now`,
                icon: "success",
            }).then(() => {
                location.href = "./sign-in.php"
            })</script>';
        }
    }
}
?>
<div>
    <div class="w-max mx-auto p-4 my-5 border rounded shadow">
        <h1 class="mb-4 text-3xl">Sign-up</h1>
        <form action="" method="post">
            <div class="mb-3">
                <input type="text" placeholder="Your name" required class="input w-md" name="name">
            </div>
            <div class="mb-3">
                <input type="email" placeholder="Your email" required class="input w-md" name="email">
            </div>
            <div class="mb-3">
                <input type="password" placeholder="Your password" required class="input w-md" name="password" minlength="6">
            </div>
            <button class="btn btn-primary" name="su123">Sign up</button>
        </form>
    </div>
</div>

<?php
require_once "./footer.php"
?>