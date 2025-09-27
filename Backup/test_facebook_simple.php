<?php
// Simple Facebook API test
$appId = '1961698944618800';
$appSecret = '22a5c38b438e4ba4d163fe2dcf34bee6';
$appAccessToken = $appId . '|' . $appSecret;

echo "<h2>Simple Facebook API Test</h2>";

// Test 1: Try to get your app info first
echo "<h3>Test 1: App Info</h3>";
$appUrl = "https://graph.facebook.com/v18.0/{$appId}?access_token={$appAccessToken}";
echo "Testing: " . $appUrl . "<br>";

$context = stream_context_create([
    'http' => [
        'method' => 'GET',
        'header' => 'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
    ]
]);

$appResponse = file_get_contents($appUrl, false, $context);
if ($appResponse === FALSE) {
    echo "❌ Failed to get app info<br>";
    echo "Error: " . error_get_last()['message'] . "<br>";
} else {
    $appData = json_decode($appResponse, true);
    echo "✅ App info retrieved!<br>";
    echo "Response: " . print_r($appData, true) . "<br><br>";
    
    if (isset($appData['error'])) {
        echo "❌ API Error: " . $appData['error']['message'] . "<br>";
        echo "Error Code: " . $appData['error']['code'] . "<br>";
    }
}

// Test 2: Try to search for pages
echo "<h3>Test 2: Search for Pages</h3>";
$searchUrl = "https://graph.facebook.com/v18.0/search?q=BSIT&type=page&access_token={$appAccessToken}&limit=5";
echo "Testing: " . $searchUrl . "<br>";

$searchResponse = file_get_contents($searchUrl, false, $context);
if ($searchResponse === FALSE) {
    echo "❌ Failed to search pages<br>";
    echo "Error: " . error_get_last()['message'] . "<br>";
} else {
    $searchData = json_decode($searchResponse, true);
    echo "✅ Search results retrieved!<br>";
    echo "Response: " . print_r($searchData, true) . "<br><br>";
    
    if (isset($searchData['error'])) {
        echo "❌ API Error: " . $searchData['error']['message'] . "<br>";
        echo "Error Code: " . $searchData['error']['code'] . "<br>";
    }
}

// Test 3: Try different page ID formats
echo "<h3>Test 3: Try Different Page Formats</h3>";

$pageIds = [
    '759825033871405', // Your current ID
    'bsitieti', // Common username format
    'BSIT-IETI', // Another possible format
];

foreach ($pageIds as $testId) {
    echo "<h4>Trying ID: {$testId}</h4>";
    $testUrl = "https://graph.facebook.com/v18.0/{$testId}?access_token={$appAccessToken}";
    echo "URL: " . $testUrl . "<br>";
    
    $testResponse = file_get_contents($testUrl, false, $context);
    if ($testResponse === FALSE) {
        echo "❌ Failed<br>";
        echo "Error: " . error_get_last()['message'] . "<br><br>";
    } else {
        $testData = json_decode($testResponse, true);
        echo "✅ Success!<br>";
        echo "Response: " . print_r($testData, true) . "<br><br>";
        
        if (isset($testData['error'])) {
            echo "❌ API Error: " . $testData['error']['message'] . "<br>";
            echo "Error Code: " . $testData['error']['code'] . "<br><br>";
        }
    }
}
?>
