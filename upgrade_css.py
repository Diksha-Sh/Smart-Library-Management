import os
import re
import glob

base_dir = r"c:\xampp\htdocs\library_project"

# 1. Update style.css
style_path = os.path.join(base_dir, "style.css")
with open(style_path, "r", encoding="utf-8") as f:
    css = f.read()

# Add animations, transitions, hamburger styles, modal styles etc.
new_css = """
/* Added for Upgrade */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

body {
    animation: fadeIn 0.5s ease-out;
}

.card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
}

.btn {
    transition: transform 0.2s ease, background-color 0.3s ease;
}

.btn:hover {
    transform: scale(1.05);
}

.hamburger {
    display: none;
    flex-direction: column;
    cursor: pointer;
    gap: 5px;
}

.hamburger span {
    width: 25px;
    height: 3px;
    background-color: var(--white);
    transition: all 0.3s;
}

@media (max-width: 768px) {
    .hamburger {
        display: flex;
    }
    
    .nav-links {
        display: none;
        flex-direction: column;
        width: 100%;
        position: absolute;
        top: 60px;
        left: 0;
        background-color: var(--primary-color);
        padding: 1rem 0;
        z-index: 999;
    }

    .nav-links.active {
        display: flex;
    }

    .nav-links li {
        text-align: center;
        margin: 10px 0;
    }

    .dropdown-content {
        position: static;
        box-shadow: none;
        background-color: transparent;
        display: none;
    }

    .nav-links li:hover .dropdown-content {
        display: flex;
        flex-direction: column;
    }
    
    .dropdown-content a {
        color: var(--white) !important;
    }

    section {
        grid-template-columns: 1fr !important;
    }
    
    form .form-group {
        width: 100%;
    }
    
    div[style*="grid-template-columns: 1fr 1fr"] {
        grid-template-columns: 1fr !important;
    }
}

/* Spinner */
.spinner {
    display: none;
    border: 3px solid #f3f3f3;
    border-radius: 50%;
    border-top: 3px solid var(--primary-color);
    width: 20px;
    height: 20px;
    animation: spin 1s linear infinite;
    margin-left: 10px;
    vertical-align: middle;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.btn.loading .spinner {
    display: inline-block;
}
"""

if "/* Added for Upgrade */" not in css:
    with open(style_path, "a", encoding="utf-8") as f:
        f.write("\n" + new_css)

print("Updated style.css")
