<?php
session_start();
require_once "db_connect.php";

$error = "";

if (isset($_SESSION['member_id'])) {
    header("Location: home.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim(filter_input(INPUT_POST, "name", FILTER_SANITIZE_FULL_SPECIAL_CHARS));
    $plain_password = $_POST["password"] ?? "";

    if ($name === "" || $plain_password === "") {
        $error = "Username and password are required.";
    } else {
        $stmt = $conn->prepare("SELECT * FROM members WHERE name = :name LIMIT 1");
        $stmt->execute([":name" => $name]);
        $member = $stmt->fetch();

        if ($member && password_verify($plain_password, $member["password"])) {
            session_regenerate_id(true);
            $_SESSION["member_id"] = $member["id"];
            $_SESSION["member_name"] = $member["name"];
            header("Location: home.php");
            exit;
        } else {
            $error = "Invalid username or password.";
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Library Borrowing</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="login.php">Library Borrowing</a>
    </div>
</nav>

<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h3 class="text-center mb-4">Member Login</h3>

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <form method="post" novalidate>
                        <div class="mb-3">
                            <label for="name" class="form-label">Username / Name</label>
                            <input type="text" class="form-control" id="name" name="name" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Login</button>
                    </form>
                    <p class="text-center mt-3 mb-0">No account? <a href="register.php">Register here</a></p>
                </div>
            </div>
        </div>
    </div>
</main>
</body>
</html>
