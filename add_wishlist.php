<?php
include 'db.php';
$errorMessage = "";
$successMessage = "";

// Mock logged-in user for demonstration (since there's no auth system yet)
// We'll use the first student user from the DB.
$mock_user = $conn->query("SELECT user_id FROM user WHERE role='student' LIMIT 1")->fetch_assoc();
$user_id = $mock_user ? $mock_user['user_id'] : 1;
$book_id = isset($_GET['book_id']) ? (int)$_GET['book_id'] : 0;

if ($book_id > 0) {
    try {
        $stmt = $conn->prepare("INSERT INTO wishlist (user_id, book_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $user_id, $book_id);
        if (!$stmt->execute()) { throw new Exception($stmt->error, $stmt->errno); }
        $successMessage = "Book added to your wishlist successfully!";
    } catch(Exception $e) {
        if ($e->getCode() == 1062) {
            $errorMessage = "Book is already in your wishlist!";
        } else {
            $errorMessage = "Error: " . $e->getMessage();
        }
    }
} else {
    $errorMessage = "Invalid Book ID.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Wishlist Action - LibAdmin Pro</title>
    <link rel="stylesheet" href="style.css">
    <meta http-equiv="refresh" content="3;url=view_books.php">
</head>
<body>
    <main style="max-width: 600px; margin: 4rem auto; text-align: center;">
        <div class="card">
            <?php if(!empty($errorMessage)): ?>
                <div class="alert alert-error"><h2>⚠️ <?php echo $errorMessage; ?></h2></div>
            <?php endif; ?>

            <?php if(!empty($successMessage)): ?>
                <div class="alert alert-success"><h2>✅ <?php echo $successMessage; ?></h2></div>
            <?php endif; ?>
            
            <p style="margin-top: 1rem; color: #666;">Redirecting back to catalog...</p>
            <div class="spinner" style="display:inline-block; border-top-color: var(--primary-color);"></div>
        </div>
    </main>
</body>
</html>
