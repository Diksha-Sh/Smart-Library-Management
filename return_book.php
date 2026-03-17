<?php
include 'db.php';

if (isset($_GET['id'])) {
    // Output an HTML page structure around the script to leverage CSS correctly if needed, or simply redirect.
    // We will do a robust prepared statement logic
    $issue_id = (int)$_GET['id'];

    if ($issue_id <= 0) {
        echo "<script>alert('Invalid issue ID.'); window.location.href='view_issues.php';</script>";
        exit;
    }

    // Get book_id for this issue to update availability later
    $stmt = $conn->prepare("SELECT book_id FROM issue WHERE issue_id = ? AND status = 'Issued'");
    $stmt->bind_param("i", $issue_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($issue_row = $result->fetch_assoc()) {
        $book_id = $issue_row['book_id'];

        // Start transaction
        $conn->begin_transaction();

        try {
            // Update issue status and return date
            $update_issue = $conn->prepare("UPDATE issue SET status = 'Returned', return_date = CURDATE() WHERE issue_id = ?");
            $update_issue->bind_param("i", $issue_id);
            if (!$update_issue->execute()) { throw new Exception($update_issue->error, $update_issue->errno); }

            // Check if there is a fine
            $fine_query = $conn->prepare("SELECT DATEDIFF(CURDATE(), due_date) AS days_late FROM issue WHERE issue_id = ?");
            $fine_query->bind_param("i", $issue_id);
            $fine_query->execute();
            $fine_row = $fine_query->get_result()->fetch_assoc();
            
            $days_late = $fine_row['days_late'];
            
            if ($days_late > 0) {
                // Prevent duplicate fine entry
                $check_fine = $conn->prepare("SELECT fine_id FROM fine WHERE issue_id = ?");
                $check_fine->bind_param("i", $issue_id);
                $check_fine->execute();
                
                if ($check_fine->get_result()->num_rows === 0) {
                    $fine_amount = $days_late * 5;
                    $paid_status = 'unpaid';
                    $insert_fine = $conn->prepare("INSERT INTO fine (issue_id, fine_amount, paid_status) VALUES (?, ?, ?)");
                    $insert_fine->bind_param("ids", $issue_id, $fine_amount, $paid_status);
                    if (!$insert_fine->execute()) { throw new Exception($insert_fine->error, $insert_fine->errno); }
                }
            }

            // Increase book availability
            $update_book = $conn->prepare("UPDATE book SET available_quantity = available_quantity + 1 WHERE book_id = ?");
            $update_book->bind_param("i", $book_id);
            if (!$update_book->execute()) { throw new Exception($update_book->error, $update_book->errno); }

            $conn->commit();
            echo "<script>alert('Book returned successfully!'); window.location.href='view_issues.php';</script>";
        } catch (Exception $e) {
            $conn->rollback();
            echo "<script>alert('Error returning book: " . addslashes($e->getMessage()) . "'); window.location.href='view_issues.php';</script>";
        }
    } else {
        echo "<script>alert('Invalid issue or book already returned.'); window.location.href='view_issues.php';</script>";
    }
} else {
    header("Location: view_issues.php");
}
?>
