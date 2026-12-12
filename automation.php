<?php


// GitHub Actions Automation Script - Full AI Agent for Shopynow


​$githubToken = getenv('GITHUB_TOKEN');


$geminiKey   = getenv('GENIMI_API_KEY') ?: getenv('GEMINI_API_KEY');


$repo        = getenv('GITHUB_REPOSITORY');


$branch      = 'main';


​if (!$githubToken || !$repo) { die("Error: Missing GITHUB_TOKEN or GITHUB_REPOSITORY.\n"); }


if (!$geminiKey) { die("Error: Missing GENIMI_API_KEY in GitHub Secrets.\n"); }


​function getGitHubFile($token, $repo, $branch, $path) {


$url = "https://api.github.com/repos/{$repo}/contents/{$path}?ref={$branch}";


$ch = curl_init($url);


curl_setopt_array($ch, [


CURLOPT_RETURNTRANSFER => true,


CURLOPT_HTTPHEADER => [


"Authorization: token {$token}",


"User-Agent: PHP-AI-Agent",


"Accept: application/vnd.github.v3+json"


]


]);


$res = curl_exec($ch);


$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);


curl_close($ch);


​if ($code === 200) {


$data = json_decode($res, true);


return [


'sha'     => $data['sha'] ?? '',


'content' => isset($data['content']) ? base64_decode($data['content']) : ''


];


}


return ['sha' => '', 'content' => ''];


}


​function updateGitHubFile($token, $repo, $branch, $path, $content, $message, $sha = '') {


$url = "https://api.github.com/repos/{$repo}/contents/{$path}";


$payload = [


'message' => $message,


'content' => base64_encode($content),


'branch'  => $branch


];


if (!empty($sha)) { $payload['sha'] = $sha; }


​$ch = curl_init($url);


curl_setopt_array($ch, [


CURLOPT_RETURNTRANSFER => true,


CURLOPT_CUSTOMREQUEST  => 'PUT',


CURLOPT_POSTFIELDS     => json_encode($payload),


CURLOPT_HTTPHEADER     => [


"Authorization: token {$token}",


"User-Agent: PHP-AI-Agent",


"Accept: application/vnd.github.v3+json",


"Content-Type: application/json"


]


]);


$res = curl_exec($ch);


$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);


curl_close($ch);


​return $code >= 200 && $code < 300;


}


​function callGeminiAgent($apiKey, $prompt) {


$url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key={$apiKey}";


$payload = [


'contents' => [['parts' => [['text' => $prompt]]]],


'generationConfig' => [


'responseMimeType' => 'application/json',


'temperature'      => 0.2


]


];


​$ch = curl_init($url);


curl_setopt_array($ch, [


CURLOPT_RETURNTRANSFER => true,


CURLOPT_POST           => true,


CURLOPT_POSTFIELDS     => json_encode($payload),


CURLOPT_HTTPHEADER     => ['Content-Type: application/json']


]);


$res = curl_exec($ch);


$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);


curl_close($ch);


​if ($code !== 200) { die("Gemini API Error ({$code}): {$res}\n"); }


​$data = json_decode($res, true);


$rawText = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';


return json_decode($rawText, true);


}


​$currentHtml     = getGitHubFile($githubToken, $repo, $branch, 'index.html');


$currentCss      = getGitHubFile($githubToken, $repo, $branch, 'style.css');


$currentProducts = getGitHubFile($githubToken, $repo, $branch, 'products.json');


​$systemInstructions = <<<EOT


You are the autonomous lead developer & UI designer for the e-commerce store "Shopynow".


Update and improve the website files (index.html, style.css, products.json) based on the current code and these strict requirements:





​SIDEBAR & RESPONSIVE NAVIGATION (CRITICAL FIX):



​Fix the mobile/desktop sidebar navigation layout completely.


​On desktop (>768px): clean horizontal top navbar with logo "Shopynow", links (الرئيسية, المنتجات, عن المتجر, تواصل معنا), and a working Language Switcher (AR / EN / FR).


​On mobile (<=768px): sleek slide-over drawer sidebar (right-aligned for RTL Arabic, left-aligned for LTR) triggered by a hamburger button, with smooth CSS transition, dark backdrop overlay when open, close (X) button, and auto-close on link click.







​FULL UI & STOREFRONT ENHANCEMENT:



​Modern, clean, mobile-first e-commerce UI (CSS variables, clean typography, responsive product grid, hover cards, badges, ratings, add-to-cart drawer/counter, and quick-view or WhatsApp/checkout modal).



​Dynamically load products from products.json via vanilla JS inside index.html (with fallback hardcoded products if fetch fails).



​Full working multi-language toggle (Arabic RTL default, English LTR, French LTR) that actually translates UI labels, navbar, hero section, and buttons dynamically.







​PRODUCTS DATA (products.json):




​Keep existing products if valid, or ensure at least 6 attractive, realistic products with id, title_ar, title_en, title_fr, price, currency, category, image (use reliable placeholder/unsplash URLs), and badge.








​OUTPUT FORMAT:




​Return ONLY a valid JSON object with exact keys:
{
"commit_message": "short description of changes",
"index_html": "complete valid HTML5 document",
"style_css": "complete valid CSS3 stylesheet",
"products_json": "complete valid JSON string of products array"
}



​Do not truncate any file. Output complete, production-ready code.








​CURRENT index.html:


{$currentHtml['content']}


​CURRENT style.css:


{$currentCss['content']}


​CURRENT products.json:


{$currentProducts['content']}


EOT;


​$result = callGeminiAgent($geminiKey, $systemInstructions);


​if (empty($result['index_html']) || empty($result['style_css'])) {


die("Error: Gemini returned incomplete code.\n");


}


​$commitMsg = $result['commit_message'] ?? 'AI Agent: Update UI, responsive sidebar, and storefront';


​$okHtml = updateGitHubFile($githubToken, $repo, $branch, 'index.html', $result['index_html'], $commitMsg, $currentHtml['sha']);


$okCss  = updateGitHubFile($githubToken, $repo, $branch, 'style.css', $result['style_css'], $commitMsg, $currentCss['sha']);


​$okProd = true;


if (!empty($result['products_json'])) {


$prodStr = is_array($result['products_json']) ? json_encode($result['products_json'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : $result['products_json'];


$okProd = updateGitHubFile($githubToken, $repo, $branch, 'products.json', $prodStr, $commitMsg, $currentProducts['sha']);


}


​if ($okHtml && $okCss && $okProd) {


echo "Success: All files updated by Gemini AI Agent ({$commitMsg}).\n";


} else {


echo "Warning: One or more files failed to update.\n";


}


?>
