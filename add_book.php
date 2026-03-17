<?php
include 'db.php';

$errorMessage = "";
$successMessage = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $title = trim($_POST['title']);
    $isbn = trim($_POST['isbn']);
    $category_id = trim($_POST['category_id']);
    $publisher_id = trim($_POST['publisher_id']);
    $author_id = trim($_POST['author_id']);
    $total_quantity = trim($_POST['total_qty']);
    $available_quantity = trim($_POST['avail_qty']);

    if(empty($title) || empty($isbn) || empty($category_id) || empty($publisher_id) || empty($author_id) || empty($total_quantity) || $available_quantity === "") {
        $errorMessage = "All fields are required.";
    } else {
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("INSERT INTO book (title, isbn, category_id, publisher_id, total_quantity, available_quantity) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssiiii", $title, $isbn, $category_id, $publisher_id, $total_quantity, $available_quantity);
            if (!$stmt->execute()) { throw new Exception($stmt->error, $stmt->errno); }
            
            $book_id = $conn->insert_id;
            
            $stmt2 = $conn->prepare("INSERT INTO book_author (book_id, author_id) VALUES (?, ?)");
            $stmt2->bind_param("ii", $book_id, $author_id);
            if (!$stmt2->execute()) { throw new Exception($stmt2->error, $stmt2->errno); }

            $conn->commit();
            $successMessage = "Book added successfully!";
        } catch(Exception $e) {
            $conn->rollback();
            if ($e->getCode() == 1062) {
                $errorMessage = "ISBN already exists!";
            } elseif ($e->getCode() == 1452) {
                $errorMessage = "Invalid Category, Publisher or Author!";
            } else {
                $errorMessage = "Database Error: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Books - LibAdmin Pro</title>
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
        <div id="alert" class="alert"></div>

        <div class="card">
            <h2>Add New Book</h2>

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

            <form action="add_book.php" method="POST" id="bookForm">
                <div class="form-group">
                    <label for="title">Book Title</label>
                    <input type="text" id="title" name="title" required placeholder="Enter book title">
                </div>

                <div class="form-group">
                    <label for="isbn">ISBN</label>
                    <input type="text" id="isbn" name="isbn" required placeholder="Enter 13-digit ISBN">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="category_id">Category</label>
                        <select id="category_id" name="category_id" required>
    <option value="">Select Category</option>
    <?php
    $result = $conn->query("SELECT * FROM category");
    while($row = $result->fetch_assoc()) {
        echo "<option value='".$row['category_id']."'>".$row['category_name']."</option>";
    }
    ?>
</select>

                    </div>
                    <div class="form-group">
                        <label for="publisher_id">Publisher</label>
                        <select id="publisher_id" name="publisher_id" required>
    <option value="">Select Publisher</option>
    <?php
    $result = $conn->query("SELECT * FROM publisher");
    while($row = $result->fetch_assoc()) {
        echo "<option value='".$row['publisher_id']."'>".$row['publisher_name']."</option>";
    }
    ?>
</select>

                    </div>
                </div>

                <div class="form-group">
                    <label for="author_id">Author</label>
                    <select id="author_id" name="author_id" required>
    <option value="">Select Author</option>
    <?php
    $result = $conn->query("SELECT * FROM author");
    while($row = $result->fetch_assoc()) {
        echo "<option value='".$row['author_id']."'>".$row['author_name']."</option>";
    }
    ?>
</select>

                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="total_qty">Total Quantity</label>
                        <input type="number" id="total_qty" name="total_qty" required min="1">
                    </div>
                    <div class="form-group">
                        <label for="avail_qty">Available Quantity</label>
                        <input type="number" id="avail_qty" name="avail_qty" required min="0">
                    </div>
                </div>

                <div style="margin-top: 1rem;">
                    <button type="submit" class="btn">Save Book</button>
                    <button type="reset" class="btn" style="background-color: #6c757d;">Reset Form</button>
                </div>
            </form>
        </div>
    </main>

    <footer style="text-align: center; padding: 2rem; color: #666; font-size: 0.9rem;">
        <p>&copy; 2026 Library Management System | DBMS Academic Project</p>
    </footer>

    <script>
        document.getElementById('bookForm').addEventListener('submit', function (e) {
            const total = parseInt(document.getElementById('total_qty').value);
            const avail = parseInt(document.getElementById('avail_qty').value);

            if (avail > total) {
                e.preventDefault();
                const alertBox = document.getElementById('alert');
                alertBox.textContent = 'Available quantity cannot be greater than total quantity!';
                alertBox.className = 'alert alert-error';
                alertBox.style.display = 'block';
                window.scrollTo(0, 0);
            }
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
