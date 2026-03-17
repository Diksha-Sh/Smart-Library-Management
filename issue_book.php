<?php
include 'db.php';

$errorMessage = "";
$successMessage = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $user_id = $_POST['user_id'];
    $book_id = $_POST['book_id'];
    $issue_date = $_POST['issue_date'];
    $due_date = $_POST['due_date'];
    $status = $_POST['status'];

    if(empty($user_id) || empty($book_id) || empty($issue_date) || empty($due_date)) {
        $errorMessage = "All required fields must be filled.";
    } elseif (strtotime($issue_date) > strtotime($due_date)) {
        $errorMessage = "Due Date cannot be before the Issue Date.";
    } else {
        try {
            // Check availability
            $check_stmt = $conn->prepare("SELECT available_quantity FROM book WHERE book_id = ? FOR UPDATE");
            $check_stmt->bind_param("i", $book_id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            $book = $check_result->fetch_assoc();

            if (!$book || $book['available_quantity'] <= 0) {
                $errorMessage = "Book is not available.";
            } else {
                $conn->begin_transaction();
                try {
                    $stmt = $conn->prepare("INSERT INTO issue (user_id, book_id, issue_date, due_date, status) VALUES (?, ?, ?, ?, ?)");
                    $stmt->bind_param("iisss", $user_id, $book_id, $issue_date, $due_date, $status);
                    if (!$stmt->execute()) { throw new Exception($stmt->error, $stmt->errno); }

                    $update_stmt = $conn->prepare("UPDATE book SET available_quantity = available_quantity - 1 WHERE book_id = ?");
                    $update_stmt->bind_param("i", $book_id);
                    if (!$update_stmt->execute()) { throw new Exception($update_stmt->error, $update_stmt->errno); }

                    $conn->commit();
                    $successMessage = "Book issued successfully!";
                } catch(Exception $e) {
                    $conn->rollback();
                    throw $e; // Throw for outer catch block handling
                }
            }
        } catch(Exception $e) {
            if ($e->getCode() == 1452) {
                $errorMessage = "Invalid User or Book selection.";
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
    <title>Issue Book - LibAdmin Pro</title>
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
                    <a href="#" class="active">Transactions ▾</a>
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

        <div class="card" style="max-width: 650px; margin: 0 auto;">
            <h2>Issue a Book</h2>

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

            <form action="issue_book.php" method="POST" id="issueForm">
                <div class="form-group">
                    <label for="user_id">Select User</label>
                    <select name="user_id" required>
    <option value="">Select User</option>
    <?php
    $result = $conn->query("SELECT * FROM user");
    while($row = $result->fetch_assoc()) {
        echo "<option value='".$row['user_id']."'>".$row['name']."</option>";
    }
    ?>
</select>

                </div>

                <div class="form-group">
                    <label for="book_id">Select Book</label>
                    <select name="book_id" required>
    <option value="">Select Book</option>
    <?php
    $result = $conn->query("SELECT * FROM book WHERE available_quantity > 0");
    while($row = $result->fetch_assoc()) {
        echo "<option value='".$row['book_id']."'>".$row['title']." (Available: ".$row['available_quantity'].")</option>";
    }
    ?>
</select>

                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="issue_date">Issue Date</label>
                        <input type="date" id="issue_date" name="issue_date" required>
                    </div>
                    <div class="form-group">
                        <label for="due_date">Due Date</label>
                        <input type="date" id="due_date" name="due_date" required>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status" required>
                            <option value="issued" selected>Issued</option>
                            <option value="returned">Returned</option>
                        </select>
                    </div>
                    <div class="form-group" id="returnDateGroup" style="display: none;">
                        <label for="return_date">Return Date</label>
                        <input type="date" id="return_date" name="return_date">
                    </div>
                </div>

                <div style="margin-top: 1rem;">
                    <button type="submit" class="btn">Process Transaction</button>
                    <a href="view_issues.php" class="btn"
                        style="background-color: #6c757d; text-decoration: none;">View History</a>
                </div>
            </form>
        </div>
    </main>

    <footer style="text-align: center; padding: 2rem; color: #666; font-size: 0.9rem;">
        <p>&copy; 2026 Library Management System | DBMS Academic Project</p>
    </footer>

    <script>
        // Set default dates
        document.getElementById('issue_date').valueAsDate = new Date();
        let dueDate = new Date();
        dueDate.setDate(dueDate.getDate() + 14);
        document.getElementById('due_date').valueAsDate = dueDate;

        // Toggle return date visibility
        document.getElementById('status').addEventListener('change', function () {
            const returnDateGroup = document.getElementById('returnDateGroup');
            if (this.value === 'returned') {
                returnDateGroup.style.display = 'block';
                document.getElementById('return_date').valueAsDate = new Date();
            } else {
                returnDateGroup.style.display = 'none';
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
