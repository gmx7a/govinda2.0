<?php
require_once "auth_check.php";
require_once "db_connect.php";

$member_id = $_SESSION["member_id"];
$member_name = $_SESSION["member_name"];
$success = "";
$error = "";
$edit_borrowing = null;

function clean_text($value) {
    return trim(filter_var($value, FILTER_SANITIZE_FULL_SPECIAL_CHARS));
}

if (isset($_GET["delete"])) {
    $delete_id = filter_input(INPUT_GET, "delete", FILTER_VALIDATE_INT);
    if ($delete_id) {
        $stmt = $conn->prepare("DELETE FROM borrowings WHERE id = :id AND member_id = :member_id");
        $stmt->execute([":id" => $delete_id, ":member_id" => $member_id]);
        $success = "Borrowing record deleted.";
    }
}

if (isset($_GET["edit"])) {
    $edit_id = filter_input(INPUT_GET, "edit", FILTER_VALIDATE_INT);
    if ($edit_id) {
        $stmt = $conn->prepare("SELECT * FROM borrowings WHERE id = :id AND member_id = :member_id");
        $stmt->execute([":id" => $edit_id, ":member_id" => $member_id]);
        $edit_borrowing = $stmt->fetch();
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $book_title = clean_text($_POST["book_title"] ?? "");
    $book_category = clean_text($_POST["book_category"] ?? "");
    $quantity = filter_input(INPUT_POST, "quantity", FILTER_VALIDATE_INT);
    $status = clean_text($_POST["status"] ?? "Borrowed");
    $borrowing_id = filter_input(INPUT_POST, "borrowing_id", FILTER_VALIDATE_INT);

    if ($book_title === "" || $book_category === "" || !$quantity || $quantity < 1 || $status === "") {
        $error = "Please complete all fields correctly. Quantity must be at least 1.";
    } else {
        if ($borrowing_id) {
            $stmt = $conn->prepare("UPDATE borrowings SET book_title = :book_title, book_category = :book_category, quantity = :quantity, status = :status WHERE id = :id AND member_id = :member_id");
            $stmt->execute([
                ":book_title" => $book_title,
                ":book_category" => $book_category,
                ":quantity" => $quantity,
                ":status" => $status,
                ":id" => $borrowing_id,
                ":member_id" => $member_id
            ]);
            $success = "Borrowing record updated.";
        } else {
            $stmt = $conn->prepare("INSERT INTO borrowings (member_id, book_title, book_category, quantity, status) VALUES (:member_id, :book_title, :book_category, :quantity, :status)");
            $stmt->execute([
                ":member_id" => $member_id,
                ":book_title" => $book_title,
                ":book_category" => $book_category,
                ":quantity" => $quantity,
                ":status" => $status
            ]);
            $success = "Book borrowing record added.";
        }
    }
}

$stmt = $conn->prepare("SELECT * FROM borrowings WHERE member_id = :member_id ORDER BY id DESC");
$stmt->execute([":member_id" => $member_id]);
$borrowings = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Home - Library Borrowing</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="home.php">Library Borrowing</a>
        <div class="d-flex align-items-center gap-3 text-white">
            <span>Welcome, <?= htmlspecialchars($member_name) ?></span>
            <a class="btn btn-outline-light btn-sm" href="logout.php">Logout</a>
        </div>
    </div>
</nav>

<main class="container py-4">
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h4 class="mb-3"><?= $edit_borrowing ? "Update Borrowing" : "Borrow Book" ?></h4>
                    <form method="post" novalidate>
                        <input type="hidden" name="borrowing_id" value="<?= htmlspecialchars($edit_borrowing['id'] ?? '') ?>">
                        <div class="mb-3">
                            <label for="book_title" class="form-label">Book Title</label>
                            <input type="text" class="form-control" id="book_title" name="book_title" value="<?= htmlspecialchars($edit_borrowing['book_title'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="book_category" class="form-label">Book Category</label>
                            <input type="text" class="form-control" id="book_category" name="book_category" value="<?= htmlspecialchars($edit_borrowing['book_category'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="quantity" class="form-label">Quantity</label>
                            <input type="number" class="form-control" id="quantity" name="quantity" min="1" value="<?= htmlspecialchars($edit_borrowing['quantity'] ?? '1') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status" required>
                                <?php
                                $statuses = ["Borrowed", "Returned", "Pending"];
                                $current_status = $edit_borrowing['status'] ?? 'Borrowed';
                                foreach ($statuses as $status_option):
                                ?>
                                    <option value="<?= $status_option ?>" <?= $current_status === $status_option ? 'selected' : '' ?>><?= $status_option ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary w-100"><?= $edit_borrowing ? "Update Record" : "Add Record" ?></button>
                        <?php if ($edit_borrowing): ?>
                            <a href="home.php" class="btn btn-secondary w-100 mt-2">Cancel Edit</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h4 class="mb-3">My Borrowed Books</h4>
                    <div class="table-responsive">
                        <table class="table table-striped align-middle">
                            <thead class="table-primary">
                                <tr>
                                    <th>No</th>
                                    <th>Book Title</th>
                                    <th>Category</th>
                                    <th>Quantity</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($borrowings) > 0): ?>
                                    <?php foreach ($borrowings as $index => $row): ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td><?= htmlspecialchars($row["book_title"]) ?></td>
                                            <td><?= htmlspecialchars($row["book_category"]) ?></td>
                                            <td><?= htmlspecialchars($row["quantity"]) ?></td>
                                            <td><span class="badge text-bg-info"><?= htmlspecialchars($row["status"]) ?></span></td>
                                            <td>
                                                <a class="btn btn-warning btn-sm" href="home.php?edit=<?= $row['id'] ?>">Edit</a>
                                                <a class="btn btn-danger btn-sm" href="home.php?delete=<?= $row['id'] ?>" onclick="return confirm('Delete this borrowing record?')">Delete</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">No borrowed books yet.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
</body>
</html>
