<?php
include 'db.php';
$errorMessage = "";
$successMessage = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $category_name = trim($_POST['category_name']);
    if(empty($category_name)) {
        $errorMessage = "Category name cannot be empty.";
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO category (category_name) VALUES (?)");
            $stmt->bind_param("s", $category_name);
            if (!$stmt->execute()) { throw new Exception($stmt->error, $stmt->errno); }
            $successMessage = "Category added successfully!";
        } catch(Exception $e) {
            if ($e->getCode() == 1062) {
                $errorMessage = "Category already exists!";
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
    <title>Add Category - LibAdmin Pro</title>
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

        <div class="card" style="max-width: 600px; margin: 0 auto;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <h2 style="margin-bottom: 0;">Add New Category</h2>
                <a href="view_categories.php" class="btn" style="background-color: #6c757d;">View All</a>
            </div>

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

            <form action="add_category.php" method="POST" id="categoryForm">
                <div class="form-group">
                    <label for="category_name">Category Name</label>
                    <input type="text" id="category_name" name="category_name" required
                        placeholder="e.g. Science Fiction, Database Management, etc.">
                </div>

                <div style="margin-top: 1.5rem;">
                    <button type="submit" class="btn">Save Category</button>
                    <button type="reset" class="btn" style="background-color: #eee; color: #333;">Clear</button>
                </div>
            </form>
        </div>
    </main>

    <footer style="text-align: center; padding: 2rem; color: #666; font-size: 0.9rem; margin-top: auto;">
        <p>&copy; 2026 Library Management System | DBMS Academic Project</p>
    </footer>

    <script>
        document.getElementById('categoryForm').addEventListener('submit', function (e) {
            // This is just a UI demonstration
            // e.preventDefault(); 
            // In a real project, this would submit to PHP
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
