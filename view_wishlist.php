<?php
include 'db.php';
$errorMessage = "";
$successMessage = "";

// Mock logged-in user for demonstration
$mock_user = $conn->query("SELECT user_id FROM user WHERE role='student' LIMIT 1")->fetch_assoc();
$user_id = $mock_user ? $mock_user['user_id'] : 1;

// Delete logic
if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];
    $stmt = $conn->prepare("DELETE FROM wishlist WHERE book_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $delete_id, $user_id);
    if($stmt->execute()) {
        $successMessage = "Book removed from your wishlist.";
    } else {
        $errorMessage = "Failed to remove book.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Wishlist - LibAdmin Pro</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <nav>
            <div class="logo">
                <h1>LibAdmin Pro</h1>
            </div>
            <div class="hamburger" id="hamburger">
                <span></span><span></span><span></span>
            </div>
            <ul class="nav-links" id="navLinks">
                <li><a href="index.php">Home</a></li>
                <li>
                    <a href="#">Inventory ▾</a>
                    <div class="dropdown-content">
                        <a href="view_books.php">Books</a>
                        <a href="view_wishlist.php" class="active">My Wishlist</a>
                    </div>
                </li>
            </ul>
        </nav>
    </header>

    <main>
        <div class="card">
            <h2>My Wishlist</h2>

            <?php if(!empty($errorMessage)): ?>
            <div class="alert alert-error">
                <?php echo $errorMessage; ?>
            </div>
            <?php endif; ?>

            <?php if(!empty($successMessage)): ?>
            <div class="alert alert-success">
                <?php echo $successMessage; ?>
            </div>
            <?php endif; ?>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Book Title</th>
                            <th>Category</th>
                            <th>Date Added</th>
                            <th>Availability</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $sql = "SELECT w.book_id, b.title, c.category_name, w.added_date, b.available_quantity 
                            FROM wishlist w 
                            JOIN book b ON w.book_id = b.book_id 
                            JOIN category c ON b.category_id = c.category_id 
                            WHERE w.user_id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $user_id);
                    $stmt->execute();
                    $result = $stmt->get_result();

                    if ($result->num_rows > 0) {
                        while($row = $result->fetch_assoc()) {
                            echo "<tr>";
                            echo "<td>".htmlspecialchars($row['title'])."</td>";
                            echo "<td>".htmlspecialchars($row['category_name'])."</td>";
                            echo "<td>".date('M d, Y', strtotime($row['added_date']))."</td>";
                            
                            if ($row['available_quantity'] > 0) {
                                echo "<td><span class='status status-returned'>In Stock</span></td>";
                            } else {
                                echo "<td><span class='status status-issued' style='background-color:#fee2e2; color:#991b1b;'>Out of Stock</span></td>";
                            }

                            echo "<td><a href='view_wishlist.php?delete_id=".$row['book_id']."' class='btn' style='background-color: #ef4444; padding: 0.4rem 0.8rem; font-size: 0.85rem;'>Remove</a></td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='5' style='text-align:center; padding: 2rem;'><span style='font-size:2rem;'>📭</span><br>Your wishlist is empty.</td></tr>";
                    }
                    ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script>
        const hamburger = document.querySelector('.hamburger');
        const navLinks = document.querySelector('.nav-links');
        if (hamburger) {
            hamburger.addEventListener('click', () => {
                navLinks.classList.toggle('active');
                hamburger.classList.toggle('active');
            });
        }
    </script>
</body>
</html>
