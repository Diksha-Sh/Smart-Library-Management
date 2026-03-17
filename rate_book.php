<?php
include 'db.php';
$errorMessage = "";
$successMessage = "";

$mock_user = $conn->query("SELECT user_id FROM user WHERE role='student' LIMIT 1")->fetch_assoc();
$user_id = $mock_user ? $mock_user['user_id'] : 1;
$book_id = isset($_GET['book_id']) ? (int)$_GET['book_id'] : 0;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $book_id = (int)$_POST['book_id'];
    $rating_value = (int)$_POST['rating_value'];

    if ($rating_value < 1 || $rating_value > 5) {
        $errorMessage = "Invalid rating. Must be between 1 and 5.";
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO rating (user_id, book_id, rating_value) VALUES (?, ?, ?)");
            $stmt->bind_param("iii", $user_id, $book_id, $rating_value);
            if (!$stmt->execute()) { throw new Exception($stmt->error, $stmt->errno); }
            $successMessage = "Thank you! Your rating has been submitted.";
        } catch(Exception $e) {
            if ($e->getCode() == 1062) {
                // User already rated, so let's update it instead
                $upd = $conn->prepare("UPDATE rating SET rating_value = ? WHERE user_id = ? AND book_id = ?");
                $upd->bind_param("iii", $rating_value, $user_id, $book_id);
                $upd->execute();
                $successMessage = "Your previous rating has been updated to ".$rating_value." stars.";
            } else {
                $errorMessage = "Error: " . $e->getMessage();
            }
        }
    }
}

// Fetch book info for display
$bookInfo = null;
if ($book_id > 0) {
    $bRes = $conn->query("SELECT title FROM book WHERE book_id = $book_id");
    if($bRes->num_rows > 0) $bookInfo = $bRes->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Rate Book - LibAdmin Pro</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <nav><div class="logo"><h1>LibAdmin Pro</h1></div></nav>
    </header>
    <main style="max-width: 500px; margin: 4rem auto;">
        <div class="card" style="text-align:center;">
            <h2>Rate this Book</h2>
            <?php if ($bookInfo): ?>
                <p style="margin-bottom: 2rem; color: #666; font-size: 1.1rem; font-weight: bold;">"<?php echo htmlspecialchars($bookInfo['title']); ?>"</p>
                
                <?php if(!empty($errorMessage)) echo "<div class='alert alert-error'>$errorMessage</div>"; ?>
                <?php if(!empty($successMessage)): ?>
                    <div class='alert alert-success'><?php echo $successMessage; ?></div>
                    <a href="view_books.php" class="btn" style="margin-top: 1rem;">Back to Catalog</a>
                <?php else: ?>
                
                <form action="rate_book.php" method="POST">
                    <input type="hidden" name="book_id" value="<?php echo $book_id; ?>">
                    <div class="form-group" style="text-align: left;">
                        <label for="rating_value" style="position:static; margin-bottom:1rem; display:block;">Select Rating</label>
                        <select name="rating_value" id="rating_value" required style="font-size: 1.5rem; text-align: center; padding: 1rem;">
                            <option value="" disabled selected>Select Stars</option>
                            <option value="5">⭐⭐⭐⭐⭐ Outstanding</option>
                            <option value="4">⭐⭐⭐⭐ Great</option>
                            <option value="3">⭐⭐⭐ Good</option>
                            <option value="2">⭐⭐ Fair</option>
                            <option value="1">⭐ Poor</option>
                        </select>
                    </div>
                    <button type="submit" class="btn" style="margin-top: 1rem; width: 100%;">Submit Rating</button>
                    <a href="view_books.php" class="btn" style="background:var(--text-muted); margin-top:10px; width: 100%;">Cancel</a>
                </form>

                <?php endif; ?>
            <?php else: ?>
                <div class="alert alert-error">Book not found or invalid.</div>
                <a href="view_books.php" class="btn">Back to Catalog</a>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
