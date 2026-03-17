import os
import glob
import re

base_dir = r"c:\xampp\htdocs\library_project"
php_files = glob.glob(os.path.join(base_dir, "add_*.php")) + [os.path.join(base_dir, "issue_book.php")]

for file in php_files:
    if not os.path.exists(file):
        continue
    with open(file, "r", encoding="utf-8") as f:
        content = f.read()

    # Change mysqli_sql_exception to Exception
    content = content.replace("catch (mysqli_sql_exception $e) {", "catch(Exception $e) {")
    content = content.replace("catch(mysqli_sql_exception $e) {", "catch(Exception $e) {")
    
    # Change $stmt->execute(); to if(!$stmt->execute()) throw new...
    # We must be careful about $stmt2 as well
    content = re.sub(r'(\$stmt->execute\(\);)', r'if (!\1) { throw new Exception($stmt->error, $stmt->errno); }', content)
    content = re.sub(r'(\$update_stmt->execute\(\);)', r'if (!\1) { throw new Exception($update_stmt->error, $update_stmt->errno); }', content)
    content = re.sub(r'(\$stmt2->execute\(\);)', r'if (!\1) { throw new Exception($stmt2->error, $stmt2->errno); }', content)
    
    with open(file, "w", encoding="utf-8") as f:
        f.write(content)

print("Fixed execute exception handling in all add_*.php!")
