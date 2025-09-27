<?php
// Facebook API Configuration
define('FB_APP_ID', 'your_app_id'); // Get this from your app settings
define('FB_APP_SECRET', 'your_app_secret'); // Get this from your app settings
define('FB_PAGE_ID', '759825033871405');
define('FB_USER_TOKEN', 'EAAb4J6DAETABPXR3tfGE5q0ruucUAwA4bXpZCRhAnZCDVwvzXxY6lsUOHlDUL6PEjYCTyxVsZAgyTKFzaPdLQZB8aKOyfD1D8JWZCZCQvbZC0LZCV2GFhQIApF0a4Wq1gLUiE2WVM5kas8urJyE6AQHdTaJ2dQrg7Becnff08LoRqlZAxOElb5B9YvrWlZCYzqRyQWaJ1fg63xiC5lZCJpALIgFdffuDDCnDJ7YaZCmwY9r0b4sNTAZDZD');

// Function to get page access token
function getPageAccessToken($userToken, $pageId) {
    $url = "https://graph.facebook.com/v18.0/{$pageId}?fields=access_token&access_token={$userToken}";
    $response = file_get_contents($url);
    $data = json_decode($response, true);
    return $data['access_token'] ?? null;
}

// Function to fetch Facebook posts
function fetchFacebookPosts($pageId, $pageToken, $limit = 10) {
    $url = "https://graph.facebook.com/v18.0/{$pageId}/posts?access_token={$pageToken}&fields=message,created_time,full_picture,permalink_url,id&limit={$limit}";
    $response = file_get_contents($url);
    $data = json_decode($response, true);
    return $data['data'] ?? [];
}

// Function to convert Facebook post to announcement format
function convertFacebookPostToAnnouncement($fbPost, $pageName = 'Facebook Page') {
    return [
        'id' => 'fb_' . $fbPost['id'],
        'title' => substr($fbPost['message'] ?? 'Facebook Post', 0, 100) . (strlen($fbPost['message'] ?? '') > 100 ? '...' : ''),
        'body' => $fbPost['message'] ?? 'No message content',
        'category' => 'Facebook',
        'author' => $pageName,
        'created_at' => date('Y-m-d H:i:s', strtotime($fbPost['created_time'])),
        'like_count' => 0, // Would need separate API call for likes
        'liked_by_me' => false,
        'comment_count' => 0, // Would need separate API call for comments
        'comments' => [],
        'image' => $fbPost['full_picture'] ?? null,
        'is_pinned' => false,
        'is_featured' => false,
        'source' => 'facebook',
        'permalink' => $fbPost['permalink_url'] ?? null
    ];
}
?>
