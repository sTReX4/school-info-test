<?php
// test_facebook.php - Public API version
// You need to get these from your Facebook App settings
$appId = '1961698944618800'; // Replace with your actual App ID
$appSecret = '22a5c38b438e4ba4d163fe2dcf34bee6'; // Replace with your actual App Secret
$pageId = '759825033871405'; // Your BSIT page ID

echo "<h2>Facebook Public API Test</h2>";

// Create app access token (App ID + App Secret)
$appAccessToken = $appId . '|' . $appSecret;

echo "<h3>Test 1: App Access Token</h3>";
echo "App ID: " . $appId . "<br>";
echo "App Secret: " . $appSecret . "<br>";
echo "App Access Token: " . $appAccessToken . "<br><br>";

// Test 2: Try different page ID formats
echo "<h3>Test 2: Try Different Page ID Formats</h3>";

// Try with @ symbol (page username)
$pageUsername = 'https://www.facebook.com/IETISanPedroTheActionCommites'; // Replace with your page's username (e.g., 'bsitieti')
echo "Trying with page username: @{$pageUsername}<br>";

$pageInfoUrl1 = "https://graph.facebook.com/v18.0/{$pageUsername}?access_token={$appAccessToken}";
echo "Testing URL 1: " . $pageInfoUrl1 . "<br>";

$context = stream_context_create([
    'http' => [
        'method' => 'GET',
        'header' => 'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
    ]
]);

$pageInfoResponse1 = file_get_contents($pageInfoUrl1, false, $context);
if ($pageInfoResponse1 === FALSE) {
    echo "❌ Failed with username format<br>";
    echo "Error: " . error_get_last()['message'] . "<br><br>";
} else {
    $pageData1 = json_decode($pageInfoResponse1, true);
    echo "✅ Page info retrieved with username!<br>";
    echo "Response: " . print_r($pageData1, true) . "<br><br>";
    
    if (isset($pageData1['error'])) {
        echo "❌ API Error: " . $pageData1['error']['message'] . "<br>";
        echo "Error Code: " . $pageData1['error']['code'] . "<br>";
        echo "Error Type: " . $pageData1['error']['type'] . "<br>";
    }
}

// Try with numeric ID
echo "Trying with numeric ID: {$pageId}<br>";
$pageInfoUrl2 = "https://graph.facebook.com/v18.0/{$pageId}?access_token={$appAccessToken}";
echo "Testing URL 2: " . $pageInfoUrl2 . "<br>";

$pageInfoResponse2 = file_get_contents($pageInfoUrl2, false, $context);
if ($pageInfoResponse2 === FALSE) {
    echo "❌ Failed with numeric ID<br>";
    echo "Error: " . error_get_last()['message'] . "<br><br>";
} else {
    $pageData2 = json_decode($pageInfoResponse2, true);
    echo "✅ Page info retrieved with numeric ID!<br>";
    echo "Response: " . print_r($pageData2, true) . "<br><br>";
    
    if (isset($pageData2['error'])) {
        echo "❌ API Error: " . $pageData2['error']['message'] . "<br>";
        echo "Error Code: " . $pageData2['error']['code'] . "<br>";
        echo "Error Type: " . $pageData2['error']['type'] . "<br>";
    }
}

// Test 3: Try to fetch posts using app access token
echo "<h3>Test 3: Fetch Posts (Public API)</h3>";
$postsUrl = "https://graph.facebook.com/v18.0/{$pageId}/posts?access_token={$appAccessToken}&fields=message,created_time,full_picture,permalink_url,id&limit=5";
echo "Testing URL: " . $postsUrl . "<br>";

$postsResponse = file_get_contents($postsUrl, false, $context);
if ($postsResponse === FALSE) {
    echo "❌ Failed to fetch posts<br>";
    echo "Error: " . error_get_last()['message'] . "<br>";
} else {
    $postsData = json_decode($postsResponse, true);
    echo "✅ Posts response received!<br>";
    echo "Response: " . print_r($postsData, true) . "<br><br>";
    
    if (isset($postsData['error'])) {
        echo "❌ API Error: " . $postsData['error']['message'] . "<br>";
        echo "Error Code: " . $postsData['error']['code'] . "<br>";
        echo "Error Type: " . $postsData['error']['type'] . "<br>";
    } elseif (isset($postsData['data'])) {
        echo "✅ Successfully fetched " . count($postsData['data']) . " posts!<br>";
        
        // Display posts in a nice format
        foreach ($postsData['data'] as $index => $post) {
            echo "<div style='border: 1px solid #ddd; margin: 10px 0; padding: 10px; border-radius: 5px;'>";
            echo "<h4>Post " . ($index + 1) . "</h4>";
            echo "<strong>ID:</strong> " . ($post['id'] ?? 'N/A') . "<br>";
            echo "<strong>Message:</strong> " . substr($post['message'] ?? 'No message', 0, 200) . "...<br>";
            echo "<strong>Created:</strong> " . ($post['created_time'] ?? 'N/A') . "<br>";
            echo "<strong>Image:</strong> " . ($post['full_picture'] ?? 'No image') . "<br>";
            echo "<strong>Link:</strong> <a href='" . ($post['permalink_url'] ?? '#') . "' target='_blank'>View on Facebook</a><br>";
            echo "</div>";
        }
    }
}
?>
