import os
import glob

base_dir = r"c:\xampp\htdocs\library_project"
php_files = glob.glob(os.path.join(base_dir, "*.php"))

script_str = """
    <script>
        const hamburger = document.querySelector('.hamburger');
        const navLinks = document.querySelector('.nav-links');
        if (hamburger) {
            hamburger.addEventListener('click', () => {
                navLinks.classList.toggle('active');
            });
        }
        
        // Add spinner to buttons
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
    if "test.php" in path or "db.php" in path or "upgrade" in path:
        continue
    with open(path, "r", encoding="utf-8") as f:
        content = f.read()
    
    # 1. Add hamburger icon
    if '<div class="hamburger"' not in content:
        content = content.replace('<ul class="nav-links">', '<div class="hamburger" id="hamburger">\n                <span></span><span></span><span></span>\n            </div>\n            <ul class="nav-links" id="navLinks">')
    
    # 2. Add loading spinner logic and hamburger logic
    if 'const hamburger =' not in content:
        content = content.replace('</body>', script_str)
        
    with open(path, "w", encoding="utf-8") as f:
        f.write(content)

print("Navbar and Script injected into standard PHP files.")
