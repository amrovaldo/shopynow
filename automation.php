<?php
// GitHub Actions Automation Script


// 1. Initialize API headers and connection
$githubToken = getenv('GITHUB_TOKEN');
$repo = getenv('GITHUB_REPOSITORY'); // e.g., amrovaldo/shopynow
$branch = 'main';


if (!$githubToken || !$repo) {
die("Error: Missing GITHUB_TOKEN or GITHUB_REPOSITORY environment variables.\n");
}


echo "Automation task started.\n";


// 2. Trigger product sync or data update
// Example: Fetching or processing data logic goes here


// 3. GitHub API Function: Update or Create File (specifically CSS)
function updateGitHubFile($token, $repo, $branch, $filePath, $content, $commitMessage) {
$url = "https://api.github.com/repos/{$repo}/contents/{$filePath}";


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


// Example CSS content to fix mobile overlap
$cssContent = "
@media (max-width: 768px) {
body {
padding-top: 60px; /* Adjust based on your header height */
}
.mobile-menu {
position: fixed;
top: 0;
right: -100%;
width: 80%;
height: 100%;
background-color: #1b2a38;
transition: right 0.3s ease;
z-index: 1000;
}
.mobile-menu.open {
right: 0;
}
}
";


$updateSuccess = updateGitHubFile(
$githubToken,
$repo,
$branch,
'style.css', // Adjust path if your CSS is in a specific folder
$cssContent,
'chore: update CSS via AI automation'
);


if ($updateSuccess) {
echo "CSS file successfully pushed to GitHub.\n";
} else {
echo "Failed to push CSS file.\n";
}


// Add your fetch and update logic here


echo "Automation finished.\n";
?>
