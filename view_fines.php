<?php 
include 'db.php'; 

// --- AUTO FINE CALCULATION ROUTINE ---
// This safely checks all actively overdue unreturned books on load and updates their fines
$overdue_query = $conn->query("SELECT issue_id, DATEDIFF(CURDATE(), due_date) AS days_late FROM issue WHERE status = 'Issued' AND due_date < CURDATE()");
if ($overdue_query) {
    while ($row = $overdue_query->fetch_assoc()) {
        $issue_id = $row['issue_id'];
        $fine_amount = $row['days_late'] * 5;
        
        $check_fine = $conn->prepare("SELECT fine_id, paid_status FROM fine WHERE issue_id = ?");
        $check_fine->bind_param("i", $issue_id);
        $check_fine->execute();
        $res = $check_fine->get_result();
        
        if ($res->num_rows === 0) {
            $insert = $conn->prepare("INSERT INTO fine (issue_id, fine_amount, paid_status) VALUES (?, ?, 'unpaid')");
            $insert->bind_param("id", $issue_id, $fine_amount);
            $insert->execute();
        } else {
            $existing = $res->fetch_assoc();
            // Upward tick unpaid running fines only
            if ($existing['paid_status'] === 'unpaid') {
                $update = $conn->prepare("UPDATE fine SET fine_amount = ? WHERE issue_id = ?");
                $update->bind_param("di", $fine_amount, $issue_id);
                $update->execute();
            }
        }
    }
}

// --- PAY FINE ACTION ---
if (isset($_GET['pay_id'])) {
    $pay_id = (int)$_GET['pay_id'];
    $stmt = $conn->prepare("UPDATE fine SET paid_status = 'paid' WHERE fine_id = ?");
    $stmt->bind_param("i", $pay_id);
    $stmt->execute();
    echo "<script>window.location.href='view_fines.php';</script>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fines Ledger - LibAdmin Pro</title>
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
                        <a href="view_wishlist.php">My Wishlist</a>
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
        <div class="card">
            <div class="table-header">
                <h2>Fines Ledger</h2>
                <div class="search-container">
                    <input type="text" placeholder="Search by User or Issue ID..." id="fineSearch">
                </div>
                <a href="add_fine.php" class="btn">+ Record Fine</a>
            </div>

            <div class="table-responsive">
                <table id="fineTable">
                    <thead>
                        <tr>
                            <th>Fine ID</th>
                            <th>Issue ID</th>
                            <th>User Name</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
<?php
$sql = "SELECT f.fine_id, f.issue_id, f.fine_amount, f.paid_status, u.name as user_name
FROM fine f
JOIN issue i ON f.issue_id = i.issue_id
JOIN user u ON i.user_id = u.user_id
ORDER BY f.paid_status DESC, f.fine_id DESC";

$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>".$row['fine_id']."</td>";
        echo "<td>".$row['issue_id']."</td>";
        echo "<td>".htmlspecialchars($row['user_name'])."</td>";
        echo "<td>$".number_format($row['fine_amount'], 2)."</td>";
        
        if (strtolower($row['paid_status']) === 'paid') {
            echo "<td><span class='status status-returned'>Paid</span></td>";
            echo "<td><span style='color: #666;'>Cleared</span></td>";
        } else {
            echo "<td><span class='status status-issued' style='color:#b91c1c; background-color:#fee2e2;'>Unpaid</span></td>";
            echo "<td><a href='view_fines.php?pay_id=".$row['fine_id']."' class='btn' style='padding:0.4rem 0.8rem; font-size:0.85rem; background-color:#10b981;'>Mark Paid</a></td>";
        }
        
        echo "</tr>";
    }
} else {
    echo "<tr><td colspan='6' style='text-align:center;'>No fines active in the ledger.</td></tr>";
}
?>
</tbody>

                </table>
            </div>

            <div class="pagination">
                <a href="#" class="page-link active">1</a>
                <a href="#" class="page-link">Next &raquo;</a>
            </div>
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
