<?php
include 'db.php';

$totalBooks = $conn->query("SELECT COUNT(*) as count FROM book")->fetch_assoc()['count'];
$totalUsers = $conn->query("SELECT COUNT(*) as count FROM user")->fetch_assoc()['count'];
$totalIssued = $conn->query("SELECT COUNT(*) as count FROM issue WHERE status='Issued'")->fetch_assoc()['count'];
$overdueBooks = $conn->query("
    SELECT COUNT(*) as count 
    FROM issue 
    WHERE due_date < CURDATE() 
    AND status = 'Issued'
")->fetch_assoc()['count'];

$students = $conn->query("
    SELECT COUNT(*) as count 
    FROM user 
    WHERE role='student'
")->fetch_assoc()['count'];

$staff = $conn->query("
    SELECT COUNT(*) as count 
    FROM user 
    WHERE role='staff'
")->fetch_assoc()['count'];

// Recommendations: find top category amongst issues and recommend books from it, excluding already active issues for a random/latest user (simulated admin dashboard recommendation for general top category)
// In a real system it's per user, but admin dash shows a generalized or sample recommendation.
// Let's find the most borrowed category overall and suggest books:
$recResult = $conn->query("
    SELECT b.title, c.category_name 
    FROM book b
    JOIN category c ON b.category_id = c.category_id
    WHERE b.category_id = (SELECT b2.category_id FROM issue i JOIN book b2 ON i.book_id = b2.book_id GROUP BY b2.category_id ORDER BY COUNT(*) DESC LIMIT 1)
    AND b.book_id NOT IN (SELECT book_id FROM issue WHERE status='Issued')
    LIMIT 5
");

// Issue distribution for Bar Chart (Category wise distribution of issues)
$chartDataQuery = $conn->query("
    SELECT c.category_name, COUNT(i.issue_id) as cnt 
    FROM issue i 
    JOIN book b ON i.book_id = b.book_id
    JOIN category c ON b.category_id = c.category_id
    GROUP BY c.category_id
    LIMIT 5
");
$chartLabels = [];
$chartValues = [];
while($r = $chartDataQuery->fetch_assoc()) {
    $chartLabels[] = $r['category_name'];
    $chartValues[] = $r['cnt'];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LibAdmin Pro - Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .dashboard-grid {
            display: grid; 
            grid-template-columns: 2fr 1fr; 
            gap: 2rem;
            margin-top: 2rem;
        }
        @media(max-width: 900px) {
            .dashboard-grid { grid-template-columns: 1fr; }
        }
    </style>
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
                <li><a href="index.php" class="active">Home</a></li>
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
        <!-- Alert Box Placeholder -->
        <div id="alert" class="alert" style="display:none;"></div>

        <section class="card">
            <h2>Library Overview</h2>
            <p>Welcome back, Administrator. System is operational.</p>

            <div class="stats-grid">
                <div class="stat-box">
                    <h3>Total Books</h3>
                    <p class="count-up" data-target="<?php echo $totalBooks; ?>">0</p>
                    <small style="color: green;">Total Inventory</small>
                </div>
                <div class="stat-box">
                    <h3>Registered Users</h3>
                    <p class="count-up" data-target="<?php echo $totalUsers; ?>">0</p>
                    <small>
                        <?php echo $students." Students | ".$staff." Staff"; ?>
                    </small>
                </div>
                <div class="stat-box">
                    <h3>Active Issues</h3>
                    <p class="count-up" data-target="<?php echo $totalIssued; ?>">0</p>
                    <small style="color: orange;">Current circulation</small>
                </div>
                <div class="stat-box">
                    <h3>Overdue Books</h3>
                    <p class="count-up" data-target="<?php echo $overdueBooks; ?>">0</p>
                    <small style="color: red;">Action required</small>
                </div>
<?php
$fineRevenue = $conn->query("SELECT SUM(fine_amount) as total_fines FROM fine WHERE paid_status = 'paid'")->fetch_assoc()['total_fines'];
if(!$fineRevenue) $fineRevenue = 0;
?>
                <div class="stat-box">
                    <h3>Fine Revenue</h3>
                    <p>$<span class="count-up" data-target="<?php echo $fineRevenue; ?>">0</span></p>
                    <small style="color: blue;">Total Collected</small>
                </div>
            </div>
        </section>

        <section class="dashboard-grid">
            <div>
                <div class="card">
                    <h2>Chart: Issues by Category</h2>
                    <canvas id="issueChart" height="100"></canvas>
                </div>

                <div class="card">
                    <h2>Top 5 Most Borrowed Books</h2>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Total Borrows</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $topBooks = $conn->query("
                                    SELECT b.title, COUNT(i.book_id) as borrows 
                                    FROM issue i JOIN book b ON i.book_id = b.book_id 
                                    GROUP BY i.book_id ORDER BY borrows DESC LIMIT 5
                                ");
                                if($topBooks->num_rows > 0) {
                                    while($row = $topBooks->fetch_assoc()) {
                                        echo "<tr><td>".htmlspecialchars($row['title'])."</td><td>".$row['borrows']."</td></tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='2'>No data available</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <h2>Most Active Readers</h2>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>User Name</th>
                                    <th>Total Borrows</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php
                            $activeUsers = $conn->query("SELECT u.name, COUNT(i.issue_id) as total_borrows FROM user u JOIN issue i ON u.user_id = i.user_id GROUP BY u.user_id ORDER BY total_borrows DESC LIMIT 5");
                            if ($activeUsers->num_rows > 0) {
                                while($row = $activeUsers->fetch_assoc()) {
                                    echo "<tr>";
                                    echo "<td>".htmlspecialchars($row['name'])."</td>";
                                    echo "<td>".$row['total_borrows']."</td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='2'>No recent activities</td></tr>";
                            }
                            ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <h2 style="color: #b91c1c;">Low Stock Alert</h2>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Remaining Stock</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php
                            $lowStock = $conn->query("SELECT title, available_quantity FROM book WHERE available_quantity < 2 ORDER BY available_quantity ASC LIMIT 5");
                            if ($lowStock->num_rows > 0) {
                                while($row = $lowStock->fetch_assoc()) {
                                    echo "<tr>";
                                    echo "<td>".htmlspecialchars($row['title'])."</td>";
                                    echo "<td style='color: #b91c1c; font-weight: bold;'>".$row['available_quantity']."</td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='2'>Inventory healthy. No low stock.</td></tr>";
                            }
                            ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div>
                <div class="card">
                    <h2>Smart AI Recommendations</h2>
                    <p style="font-size:0.9rem; color:#666; margin-bottom:1rem;">Recommended based on overall top category reading habits:</p>
                    <ul style="list-style:none; padding:0; margin:0; line-height:2rem;">
                        <?php
                        if($recResult && $recResult->num_rows > 0) {
                            while($rec = $recResult->fetch_assoc()) {
                                echo "<li style='border-bottom: 1px solid #eee; padding: 0.5rem 0;'>📚 <b>".htmlspecialchars($rec['title'])."</b> <br><small style='color:#888;'>Category: ".htmlspecialchars($rec['category_name'])."</small></li>";
                            }
                        } else {
                            echo "<li>No recommendations at this time.</li>";
                        }
                        ?>
                    </ul>
                </div>

                <div class="card">
                    <h2>Quick Actions</h2>
                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        <a href="add_book.php" class="btn">Add New Book</a>
                        <a href="issue_book.php" class="btn">Issue a Book</a>
                        <a href="add_user.php" class="btn">Register User</a>
                        <a href="add_fine.php" class="btn" style="background-color: #f44336;">Record Fine</a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer style="text-align: center; padding: 2rem; color: #666; font-size: 0.9rem;">
        <p>&copy; 2026 Library Management System | DBMS Academic Project</p>
    </footer>

    <script>
        // Count up animation
        const counters = document.querySelectorAll('.count-up');
        const speed = 200; 

        counters.forEach(counter => {
            const updateCount = () => {
                const target = +counter.getAttribute('data-target');
                const count = +counter.innerText;
                const inc = target / speed;

                if (count < target) {
                    counter.innerText = Math.ceil(count + inc);
                    setTimeout(updateCount, 1);
                } else {
                    counter.innerText = target;
                }
            };
            updateCount();
        });

        // Hamburger Menu
        const hamburger = document.getElementById('hamburger');
        const navLinks = document.getElementById('navLinks');
        if(hamburger) {
            hamburger.addEventListener('click', () => {
                navLinks.classList.toggle('active');
                hamburger.classList.toggle('active');
            });
        }

        // Chart.js implementation
        const ctx = document.getElementById('issueChart').getContext('2d');
        const labels = <?php echo json_encode($chartLabels); ?>;
        const data = <?php echo json_encode($chartValues); ?>;
        
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Issues by Category',
                    data: data,
                    backgroundColor: 'rgba(26, 35, 126, 0.7)',
                    borderColor: 'rgba(26, 35, 126, 1)',
                    borderWidth: 1,
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1 }
                    }
                },
                animation: {
                    duration: 1500,
                    easing: 'easeOutQuart'
                }
            }
        });
    </script>
</body>
</html>
