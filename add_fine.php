<?php
include 'db.php';

$errorMessage = "";
$successMessage = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $issue_id = $_POST['issue_id'];
    $fine_amount = $_POST['fine_amount'];
    $paid_status = $_POST['paid_status'];

    if(empty($issue_id) || empty($fine_amount)) {
        $errorMessage = "Please fill all required fields.";
    } else {
        try {
            // Check if fine already exists
            $check_stmt = $conn->prepare("SELECT * FROM fine WHERE issue_id = ?");
            $check_stmt->bind_param("i", $issue_id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();

            if ($check_result->num_rows > 0) {
                $errorMessage = "Fine already recorded for this issue.";
            } else {
                $stmt = $conn->prepare("INSERT INTO fine (issue_id, fine_amount, paid_status) VALUES (?, ?, ?)");
                $stmt->bind_param("ids", $issue_id, $fine_amount, $paid_status);
                if (!$stmt->execute()) { throw new Exception($stmt->error, $stmt->errno); }
                $successMessage = "Fine added successfully!";
            }
        } catch(Exception $e) {
            if ($e->getCode() == 1452) {
                $errorMessage = "Invalid Issue ID selected (Foreign key failure).";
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
    <title>Record Fine - LibAdmin Pro</title>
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

        <div class="card" style="max-width: 600px; margin: 0 auto;">
            <h2>Record/Pay Fine</h2>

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

            <form action="add_fine.php" method="POST">
                <div class="form-group">
                    <label for="issue_id">Select Transaction (Issue ID)</label>
                    <select name="issue_id" required>
    <option value="">Select Issue</option>
    <?php
    $result = $conn->query("SELECT * FROM issue");
    while($row = $result->fetch_assoc()) {
        echo "<option value='".$row['issue_id']."'>Issue ID: ".$row['issue_id']."</option>";
    }
    ?>
</select>

                </div>

                <div class="form-group">
                    <label for="fine_amount">Fine Amount ($)</label>
                    <input type="number" id="fine_amount" name="fine_amount" required min="0" step="0.01" value="5.00">
                </div>

                <div class="form-group">
                    <label for="paid_status">Payment Status</label>
                    <select id="paid_status" name="paid_status" required>
                        <option value="unpaid">Unpaid</option>
                        <option value="paid">Paid</option>
                    </select>
                </div>

                <div style="margin-top: 1.5rem;">
                    <button type="submit" class="btn">Save Fine Record</button>
                    <a href="view_fines.php" class="btn" style="background-color: #6c757d; text-decoration: none;">View
                        Ledger</a>
                </div>
            </form>
        </div>
    </main>

    <footer style="text-align: center; padding: 2rem; color: #666; font-size: 0.9rem;">
        <p>&copy; 2026 Library Management System | DBMS Academic Project</p>
    </footer>

    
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
