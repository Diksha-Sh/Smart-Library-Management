<?php include 'db.php'; ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Inventory - LibAdmin Pro</title>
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
                    <a href="#" class="active">Inventory ▾</a>
                    <div class="dropdown-content">
                        <a href="view_books.php">Books</a>
                        <a href="view_categories.php">Categories</a>
                        <a href="view_publishers.php">Publishers</a>
                        <a href="view_authors.php">Authors</a>
                    </div>
                </li>
                <li>
                    <a href="#">Users ▾</a>
                    <div class="dropdown-content">
                        <a href="view_users.php">View Users</a>
                        <a href="add_user.php">Add User</a>
                    </div>
                </li>
                <li>
                    <a href="#">Transactions ▾</a>
                    <div class="dropdown-content">
                        <a href="issue_book.php">Issue Book</a>
                        <a href="view_issues.php">Issue History</a>
                        <a href="view_fines.php">Fines Management</a>
                    </div>
                </li>
            </ul>
        </nav>
    </header>

    <main>
        <div class="card">
            <div class="table-header">
                <h2>Book Inventory</h2>
                <div class="search-container">
                    <input type="text" placeholder="Search by title or ISBN..." id="bookSearch">
                </div>
                <a href="add_book.php" class="btn">+ Add New Book</a>
            </div>

            <div class="table-responsive">
                <table id="bookTable">
                    <thead>
                        <tr>
                            <th>Book ID</th>
                            <th>Title</th>
                            <th>ISBN</th>
                            <th>Category</th>
                            <th>Publisher</th>
                            <th>Total</th>
                            <th>Avail</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
<?php
$sql = "SELECT b.book_id, b.title, b.isbn,
c.category_name, p.publisher_name,
b.total_quantity, b.available_quantity,
IFNULL(ROUND(AVG(r.rating_value), 1), 'Unrated') as avg_rating
FROM book b
JOIN category c ON b.category_id = c.category_id
JOIN publisher p ON b.publisher_id = p.publisher_id
LEFT JOIN rating r ON b.book_id = r.book_id
GROUP BY b.book_id";

$result = $conn->query($sql);

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>".$row['book_id']."</td>";
        echo "<td>".htmlspecialchars($row['title'])." <br><small style='color: #f59e0b;'>⭐ ".$row['avg_rating']."</small></td>";
        echo "<td>".$row['isbn']."</td>";
        echo "<td>".$row['category_name']."</td>";
        echo "<td>".$row['publisher_name']."</td>";
        echo "<td>".$row['total_quantity']."</td>";
        echo "<td>".$row['available_quantity']."</td>";
        echo "<td>";
        echo "<a href='add_wishlist.php?book_id=".$row['book_id']."' class='btn' style='padding: 0.3rem 0.6rem; font-size: 0.8rem; margin-bottom: 0.2rem;'>❤️ Wishlist</a><br>";
        echo "<a href='rate_book.php?book_id=".$row['book_id']."' class='btn' style='padding: 0.3rem 0.6rem; font-size: 0.8rem; background-color: #6b7280;'>⭐ Rate</a>";
        echo "</td>";
        echo "</tr>";
    }
} else {
    echo "<tr><td colspan='8'>No books found</td></tr>";
}
?>
</tbody>

                </table>
            </div>

            <div class="pagination">
                <a href="#" class="page-link active">1</a>
                <a href="#" class="page-link">2</a>
                <a href="#" class="page-link">Next &raquo;</a>
            </div>
        </div>
    </main>

    <footer style="text-align: center; padding: 2rem; color: #666; font-size: 0.9rem;">
        <p>&copy; 2026 Library Management System | DBMS Academic Project</p>
    </footer>

    <script>
        document.getElementById('bookSearch').addEventListener('keyup', function () {
            const filter = this.value.toLowerCase();
            const rows = document.querySelectorAll('#bookTable tbody tr');
            rows.forEach(row => {
                const title = row.cells[1].textContent.toLowerCase();
                const isbn = row.cells[2].textContent.toLowerCase();
                if (title.includes(filter) || isbn.includes(filter)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    </script>

    
    <script>
        // Hamburger Menu & Mobile Nav
        const hamburger = document.querySelector('.hamburger');
        const navLinks = document.querySelector('.nav-links');
        if (hamburger) {
            hamburger.addEventListener('click', () => {
                navLinks.classList.toggle('active');
                hamburger.classList.toggle('active');
            });
        }
        
        // Floating Labels JS
        const inputs = document.querySelectorAll('.form-group input, .form-group select');
        inputs.forEach(input => {
            // Check initial state
            if (input.value && input.value !== "") {
                input.parentElement.classList.add('active');
            }
            // Add listeners
            input.addEventListener('focus', () => {
                input.parentElement.classList.add('active');
            });
            input.addEventListener('blur', () => {
                if (!input.value || input.value === "") {
                    input.parentElement.classList.remove('active');
                }
            });
            // specific listener for select
            input.addEventListener('change', () => {
                if (input.value && input.value !== "") {
                    input.parentElement.classList.add('active');
                } else {
                    input.parentElement.classList.remove('active');
                }
            });
        });

        // Add spinner & Loading State to buttons
        const forms = document.querySelectorAll('form');
        forms.forEach(f => {
            f.addEventListener('submit', (e) => {
                const btn = f.querySelector('button[type="submit"]');
                if(btn && !btn.querySelector('div.spinner') && !btn.classList.contains('loading')) {
                    btn.classList.add('loading');
                    btn.innerHTML += ' <span class="spinner"></span>';
                }
            });
        });
    </script>
</body>

</html>
