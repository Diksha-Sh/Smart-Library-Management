import os
import glob
import re

base_dir = r"c:\xampp\htdocs\library_project"
php_files = glob.glob(os.path.join(base_dir, "*.php"))

script_str = """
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
</body>"""

for path in php_files:
    if "db.php" in path or "test.php" in path:
        continue
    with open(path, "r", encoding="utf-8") as f:
        content = f.read()
    
    # We replace the old <script> block completely if it exists up until </body>
    if '<script>' in content and '</body>' in content:
        # Find the last <script> before </body>. It's actually easier to just match from the first related script tag to </body>
        # Since index.php has Chart.js, we don't want to destroy the chart script.
        # Let's replace the specific hamburger/spinner script blocks.
        if "const hamburger = document.querySelector('.hamburger');" in content:
            # Replaced with the new block. The old script starts with `<script>\n        const hamburger` and ends with `});\n    </script>\n</body>`
            # We can use regex to replace everything from `<script>\s*const hamburger = document\.querySelector` to `</body>`
            content = re.sub(r'<script>\s*const hamburger = document\.querySelector[\s\S]*?</body>', script_str, content)
            
            # Remove any specific hamburger by ID logic in index.php (it has const hamburger = document.getElementById('hamburger');)
            # Actually, my regex matched the querySelector version.
            
    with open(path, "w", encoding="utf-8") as f:
        f.write(content)

print("Injected advanced JS (Floating Labels + Nav anims) into PHP files.")
