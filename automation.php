<?php
// GitHub Actions Automation Script - Full HTML/CSS Update

// 1. Initialize API headers and connection
$githubToken = getenv('GITHUB_TOKEN');
$repo = getenv('GITHUB_REPOSITORY'); // e.g. "username/repo"
$branch = 'main';

if (!$githubToken || !$repo) {
    die("Error: Missing GITHUB_TOKEN or GITHUB_REPOSITORY environment variable.\n");
}

echo "Automation task started.\n";

// 3. GitHub API Function: Update or Create File
function updateGitHubFile($token, $repo, $branch, $path, $content, $commitMessage) {
    $url = "https://api.github.com/repos/{$repo}/contents/{$path}";

    // Check if file exists to get its SHA
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: token {$token}",
        "User-Agent: PHP-Automation-Script",
        "Accept: application/vnd.github.v3+json"
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $sha = '';
    if ($httpCode == 200) {
        $fileData = json_decode($response, true);
        $sha = $fileData['sha'] ?? '';
    }

    // Prepare payload
    $payload = [
        'message' => $commitMessage,
        'content' => base64_encode($content),
        'branch' => $branch
    ];

    if (!empty($sha)) {
        $payload['sha'] = $sha;
    }

    // Send PUT request to create/update file
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: token {$token}",
        "User-Agent: PHP-Automation-Script",
        "Accept: application/vnd.github.v3+json",
        "Content-Type: application/json"
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return $httpCode >= 200 && $httpCode < 300;
}

// HTML Content for Hamburger Menu and Language Selector
$htmlContent = '<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopynow</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <!-- Header / Navbar -->
    <header class="navbar">
        <div class="logo">Shopynow</div>
        
        <!-- Hamburger Button -->
        <button class="hamburger" aria-label="Toggle menu" onclick="toggleMenu()">
            <span></span>
            <span></span>
            <span></span>
        </button>

        <!-- Navigation Menu -->
        <nav class="nav-menu" id="navMenu">
            <ul>
                <li><a href="#">الرئيسية</a></li>
                <li><a href="#">المنتجات</a></li>
                <li><a href="#">عن المتجر</a></li>
                <li><a href="#">تواصل معنا</a></li>
            </ul>
        </nav>

        <!-- Language Selector -->
        <div class="language-selector">
            <select id="langSelect" onchange="changeLanguage()">
                <option value="ar">العربية</option>
                <option value="en">English</option>
                <option value="fr">Français</option>
            </select>
        </div>
    </header>

    <!-- Main Content -->
    <main>
        <h1>مرحباً بكم في متجرنا</h1>
        <div class="products">
            <div class="product-card">
                <p>صورة المنتج 1</p>
                <h3>منتج رقم 1</h3>
                <p>100 دولار</p>
                <button>شراء</button>
            </div>
        </div>
    </main>

    <script>
        function toggleMenu() {
            const menu = document.getElementById("navMenu");
            menu.classList.toggle("open");
        }

        function changeLanguage() {
            const lang = document.getElementById("langSelect").value;
            alert("تم تغيير اللغة إلى: " + lang);
            // أضف هنا منطق تغيير النصوص حسب اللغة
        }
    </script>
</body>
</html>';

// CSS Content for responsive mobile menu
$cssContent = '
body {
    font-family: sans-serif;
    margin: 0;
    padding: 0;
}

.navbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem;
    background-color: #333;
    color: white;
}

.nav-menu ul {
    list-style: none;
    display: flex;
    gap: 1rem;
    margin: 0;
    padding: 0;
}

.nav-menu a {
    color: white;
    text-decoration: none;
}

.hamburger {
    display: none;
    flex-direction: column;
    justify-content: space-between;
    width: 30px;
    height: 20px;
    background: transparent;
    border: none;
    cursor: pointer;
}

.hamburger span {
    width: 100%;
    height: 3px;
    background-color: white;
}

@media (max-width: 768px) {
    .hamburger {
        display: flex;
    }
    
    .nav-menu {
        display: none;
        width: 100%;
        position: absolute;
        top: 60px;
        left: 0;
        background-color: #333;
    }
    
    .nav-menu.open {
        display: block;
    }
    
    .nav-menu ul {
        flex-direction: column;
        align-items: center;
    }
}
';

// Execute Updates
$updateHtml = updateGitHubFile($githubToken, $repo, $branch, 'index.html', $htmlContent, 'chore: update index.html with hamburger menu and language selector');
$updateCss = updateGitHubFile($githubToken, $repo, $branch, 'style.css', $cssContent, 'chore: update style.css for responsive menu');

if ($updateHtml && $updateCss) {
    echo "Successfully updated index.html and style.css\n";
} else {
    echo "Failed to update files.\n";
}

echo "Automation finished.\n";
?>
