<?php
session_start();

// Check if user is authenticated
$currentUser = isset($_SESSION['studentname']) ? $_SESSION['studentname'] : null;

// Database configuration
$db_server = "localhost:3307";
$db_user = "root";
$db_pass = "APassword";
$db_name = "ietiregistrytest";

// Create connection
$conn = new mysqli($db_server, $db_user, $db_pass, $db_name);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Helper function to get announcements with likes and comments
function getAnnouncements($conn, $currentUser, $searchQuery = '', $selectedCategory = null, $showPinned = false, $sortBy = 'newest') {
    $sql = "SELECT a.*, 
                   COUNT(DISTINCT l.id) as like_count,
                   COUNT(DISTINCT c.id) as comment_count,
                   cat.name as category_name,
                   CASE WHEN EXISTS(SELECT 1 FROM announcements_likes WHERE announcement_id = a.id AND user_name = ?) THEN 1 ELSE 0 END as liked_by_me
            FROM announcements a
            LEFT JOIN announcements_likes l ON a.id = l.announcement_id
            LEFT JOIN announcement_comments c ON a.id = c.announcement_id
            LEFT JOIN categories cat ON a.category_id = cat.id
            WHERE 1=1";
    $params = [$currentUser];
    $paramTypes = "s";
    
    // Add search filter
    if ($searchQuery !== '') {
        $sql .= " AND (a.title LIKE ? OR a.body LIKE ? OR a.author LIKE ?)";
        $searchTerm = "%$searchQuery%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $paramTypes .= "sss";
    }
    
    // Add category filter
    if ($selectedCategory !== 'all' && $selectedCategory !== null) {
        $sql .= " AND a.category_id = ?";
        $params[] = $selectedCategory;
        $paramTypes .= "i";
    }
    
    // Add pinned filter
    if ($showPinned) {
        $sql .= " AND a.is_pinned = 1";
    }
    
    $sql .= " GROUP BY a.id";
    
    // Add sorting
    switch ($sortBy) {
        case 'oldest':
            $sql .= " ORDER BY a.is_pinned DESC, a.created_at ASC";
            break;
        case 'most_liked':
            $sql .= " ORDER BY a.is_pinned DESC, like_count DESC, a.created_at DESC";
            break;
        case 'most_commented':
            $sql .= " ORDER BY a.is_pinned DESC, comment_count DESC, a.created_at DESC";
            break;
        case 'newest':
        default:
            $sql .= " ORDER BY a.is_pinned DESC, a.created_at DESC";
            break;
    }
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($paramTypes, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $announcements = [];
    while ($row = $result->fetch_assoc()) {
        // Get comments for this announcement
        $comments_sql = "SELECT * FROM announcement_comments WHERE announcement_id = ? ORDER BY created_at ASC";
        $comments_stmt = $conn->prepare($comments_sql);
        $comments_stmt->bind_param("i", $row['id']);
        $comments_stmt->execute();
        $comments_result = $comments_stmt->get_result();
        
        $comments = [];
        while ($comment = $comments_result->fetch_assoc()) {
            $comments[] = $comment;
        }
        
        $row['comments'] = $comments;
        $announcements[] = $row;
    }
    
    return $announcements;
}

// Helper function to get categories
function getCategories($conn) {
    $sql = "SELECT * FROM categories ORDER BY name";
    $result = $conn->query($sql);
    
    $categories = [];
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
    
    return $categories;
}

// Weather widget data (scoped and defensive)
$ann_weather_current = null;
$ann_weather_daily = [];
if (file_exists(__DIR__ . '/weather_config.php')) {
    @require_once __DIR__ . '/weather_config.php';
    $ann_api = defined('WEATHER_API_KEY') ? WEATHER_API_KEY : '';
    $ann_city = defined('DEFAULT_CITY') ? DEFAULT_CITY : '';
    $ann_units = defined('WEATHER_UNITS') ? WEATHER_UNITS : 'metric';
    if ($ann_api && $ann_city && function_exists('getWeatherData') && function_exists('getForecastData') && function_exists('processForecastData')) {
        $ann_weather_current = getWeatherData($ann_city, $ann_api, $ann_units);
        $ann_forecast = getForecastData($ann_city, $ann_api, $ann_units);
        $ann_weather_daily = processForecastData($ann_forecast);
    }
}

// Handle create announcement (only if logged in)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_announcement']) && $currentUser) {
    $title = trim($_POST['title'] ?? '');
    $body = trim($_POST['body'] ?? '');
    $categoryId = isset($_POST['category_id']) && $_POST['category_id'] !== '' ? (int)$_POST['category_id'] : null;

    if ($title !== '' && $body !== '' && $categoryId !== null) {
        $imagePath = null;
        
        // Handle image upload
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'uploads/';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $fileType = $_FILES['image']['type'];
            
            if (in_array($fileType, $allowedTypes)) {
                $fileExtension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $fileName = time() . '_' . rand(1000, 9999) . '.' . $fileExtension;
                $uploadPath = $uploadDir . $fileName;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadPath)) {
                    $imagePath = $uploadPath;
                }
            }
        }
        
        // Insert into database
        $sql = "INSERT INTO announcements (title, body, category_id, author, image_path, is_pinned, like_count, comment_count) VALUES (?, ?, ?, ?, ?, 0, 0, 0)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssiss", $title, $body, $categoryId, $currentUser, $imagePath);
        
        if ($stmt->execute()) {
            header('Location: index.php');
            exit();
        } else {
            echo "Error: " . $stmt->error;
        }
    }
}

// Handle like toggle (only if logged in)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_like']) && $currentUser) {
    $announcementId = (int)($_POST['announcement_id'] ?? 0);
    if ($announcementId > 0) {
        // Check if user already liked this announcement
        $check_sql = "SELECT id FROM announcements_likes WHERE announcement_id = ? AND user_name = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("is", $announcementId, $currentUser);
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        
        if ($result->num_rows > 0) {
            // Unlike - remove the like
            $delete_sql = "DELETE FROM announcements_likes WHERE announcement_id = ? AND user_name = ?";
            $delete_stmt = $conn->prepare($delete_sql);
            $delete_stmt->bind_param("is", $announcementId, $currentUser);
            $delete_stmt->execute();
        } else {
            // Like - add the like
            $insert_sql = "INSERT INTO announcements_likes (announcement_id, user_name) VALUES (?, ?)";
            $insert_stmt = $conn->prepare($insert_sql);
            $insert_stmt->bind_param("is", $announcementId, $currentUser);
            $insert_stmt->execute();
        }
        
        header('Location: index.php');
        exit();
    }
}

// Handle new comment (only if logged in)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_comment']) && $currentUser) {
    $announcementId = (int)($_POST['announcement_id'] ?? 0);
    $content = trim($_POST['content'] ?? '');
    if ($announcementId > 0 && $content !== '') {
        // Insert comment into database
        $sql = "INSERT INTO announcement_comments (announcement_id, user_name, content) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iss", $announcementId, $currentUser, $content);
        
        if ($stmt->execute()) {
            header('Location: index.php');
            exit();
        } else {
            echo "Error: " . $stmt->error;
        }
    }
}

// Handle edit comment (only if logged in)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_comment']) && $currentUser) {
    $commentId = (int)($_POST['comment_id'] ?? 0);
    $content = trim($_POST['content'] ?? '');
    if ($commentId > 0 && $content !== '') {
        // Update comment in database (only if user is the author)
        $sql = "UPDATE announcement_comments SET content = ? WHERE id = ? AND user_name = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sis", $content, $commentId, $currentUser);
        
        if ($stmt->execute()) {
            header('Location: index.php');
            exit();
        } else {
            echo "Error: " . $stmt->error;
        }
    }
}

// Handle delete comment (only if logged in)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_comment']) && $currentUser) {
    $commentId = (int)($_POST['comment_id'] ?? 0);
    if ($commentId > 0) {
        // Delete comment from database (only if user is the author)
        $sql = "DELETE FROM announcement_comments WHERE id = ? AND user_name = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("is", $commentId, $currentUser);
        
        if ($stmt->execute()) {
            header('Location: index.php');
            exit();
        } else {
            echo "Error: " . $stmt->error;
        }
    }
}

// Handle pin/unpin (only if logged in)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_pin']) && $currentUser) {
    $announcementId = (int)($_POST['announcement_id'] ?? 0);
    if ($announcementId > 0) {
        // Toggle pin status in database
        $sql = "UPDATE announcements SET is_pinned = NOT is_pinned WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $announcementId);
        $stmt->execute();
        
        header('Location: index.php');
        exit();
    }
}

// Handle edit announcement (only if logged in)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_announcement']) && $currentUser) {
    $announcementId = (int)($_POST['announcement_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $body = trim($_POST['body'] ?? '');
    $categoryId = isset($_POST['category_id']) && $_POST['category_id'] !== '' ? (int)$_POST['category_id'] : null;
    
    if ($announcementId > 0 && $title !== '' && $body !== '' && $categoryId !== null) {
        // Update announcement in database (only if user is the author)
        $sql = "UPDATE announcements SET title = ?, body = ?, category_id = ? WHERE id = ? AND author = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssiis", $title, $body, $categoryId, $announcementId, $currentUser);
        
        if ($stmt->execute()) {
            header('Location: index.php');
            exit();
        } else {
            echo "Error: " . $stmt->error;
        }
    }
}

// Handle delete announcement (only if logged in)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_announcement']) && $currentUser) {
    $announcementId = (int)($_POST['announcement_id'] ?? 0);
    
    if ($announcementId > 0) {
        // Delete announcement from database (only if user is the author)
        // First delete related likes and comments
        $delete_likes_sql = "DELETE FROM announcements_likes WHERE announcement_id = ?";
        $delete_likes_stmt = $conn->prepare($delete_likes_sql);
        $delete_likes_stmt->bind_param("i", $announcementId);
        $delete_likes_stmt->execute();
        
        $delete_comments_sql = "DELETE FROM announcement_comments WHERE announcement_id = ?";
        $delete_comments_stmt = $conn->prepare($delete_comments_sql);
        $delete_comments_stmt->bind_param("i", $announcementId);
        $delete_comments_stmt->execute();
        
        // Then delete the announcement
        $delete_announcement_sql = "DELETE FROM announcements WHERE id = ? AND author = ?";
        $delete_announcement_stmt = $conn->prepare($delete_announcement_sql);
        $delete_announcement_stmt->bind_param("is", $announcementId, $currentUser);
        $delete_announcement_stmt->execute();
        
        header('Location: index.php');
        exit();
    }
}

// Get search and filter parameters
$searchQuery = trim($_GET['search'] ?? '');
$categoryParam = $_GET['category'] ?? 'all'; // Default to "all" if no category specified
$selectedCategory = null;
if ($categoryParam === 'all') {
    $selectedCategory = 'all'; // Special value for "all categories"
} elseif ($categoryParam !== '') {
    $selectedCategory = (int)$categoryParam;
}
$sortBy = $_GET['sort'] ?? 'newest';
$showPinned = isset($_GET['pinned']) && $_GET['pinned'] === '1';

$categories = getCategories($conn);

// Facebook page to category mapping
$facebookCategoryMapping = [
    'IETISanPedroTheActionCommites' => ['BSIT/BSCPE', 'BSIT', 'BSCPE', 'BSIT BSCPE'], // Map The Action Committee page to BSIT/BSCPE category variations
    '61550926434759' => ['BA/CA', 'BA', 'CA', 'BA CA'], // Map your BA/CA Facebook page to BA/CA category variations
    '61578223748409' => ['BSED', 'BEED', 'BSED/BEED', 'Education'], // Map your Education Facebook page to BSED and BEED categories
    // Add more course-specific mappings as needed
    // 'OtherFacebookPage' => ['OtherCategory', 'Other'],
];

// General school Facebook page (shown when "All Categories" is selected)
$generalSchoolFacebookPage = 'IETISPCollegeDepartment'; // Replace with your school's Facebook page ID

// Function to get Facebook pages for a specific category
function getFacebookPagesForCategory($categoryName, $mapping) {
    $pages = [];
    foreach ($mapping as $page => $categories) {
        // Handle both string and array of categories
        $categoryList = is_array($categories) ? $categories : [$categories];
        
        foreach ($categoryList as $category) {
            // Use case-insensitive comparison and handle variations
            if (strcasecmp($category, $categoryName) === 0 || 
                strpos(strtolower($categoryName), strtolower($category)) !== false ||
                strpos(strtolower($category), strtolower($categoryName)) !== false) {
                $pages[] = $page;
                break; // Found a match, no need to check other variations for this page
            }
        }
    }
    return $pages;
}

// Get selected category name
$selectedCategoryName = null;
if ($selectedCategory !== null && $selectedCategory !== 'all') {
    $category_sql = "SELECT name FROM categories WHERE id = ?";
    $category_stmt = $conn->prepare($category_sql);
    $category_stmt->bind_param("i", $selectedCategory);
    $category_stmt->execute();
    $category_result = $category_stmt->get_result();
    $selectedCategoryName = $category_result->fetch_assoc()['name'] ?? null;
}

// Get Facebook pages for the selected category
$facebookPagesToShow = [];
if ($selectedCategory === 'all') {
    // Show only the general school Facebook page when "All Categories" is selected
    if ($generalSchoolFacebookPage) {
        $facebookPagesToShow = [$generalSchoolFacebookPage];
    }
} elseif ($selectedCategoryName) {
    $facebookPagesToShow = getFacebookPagesForCategory($selectedCategoryName, $facebookCategoryMapping);
}


// Get announcements with filters and sorting
$announcements = getAnnouncements($conn, $currentUser, $searchQuery, $selectedCategory, $showPinned, $sortBy);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IETI Announcements</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="announcements.css">
    <script src="https://cdn.tiny.cloud/1/yfyfxy0s7jkeos01frp5hun8hlvna9lenb78va078u75mh4a/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
    
    <script>
        // Load weather.css, scoped under .ann-weather to avoid leaking to the rest of the page
        (function(){
            fetch('weather.css').then(function(r){
                if(!r.ok) return Promise.reject();
                return r.text();
            }).then(function(css){
                // Prefix top-level selectors with .ann-weather
                var scoped = css.replace(/(^|\}|\n)\s*([^@\n][^{]+)\{/g, function(_, pre, sel){
                    var parts = sel.split(',').map(function(s){ return ' .ann-weather ' + s.trim(); });
                    return pre + parts.join(', ') + '{';
                });
                var style = document.createElement('style');
                style.setAttribute('data-scoped-css','weather');
                style.textContent = scoped;
                document.head.appendChild(style);
            }).catch(function(){ /* ignore if missing */ });
        })();
    </script>
</head>
<body>
    <div class="navbar">
        <div class="brand">IETI Announcements</div>
        <div>
            <?php if ($currentUser): ?>
                Signed in as <strong><?php echo htmlspecialchars($currentUser); ?></strong> · <a href="logout.php">Logout</a>
            <?php else: ?>
                <a href="login.php" style="background: #111827; color: white; padding: 8px 16px; border-radius: 6px; text-decoration: none; margin-right: 8px;">Sign In</a>
                <a href="login.php" style="background: #3b82f6; color: white; padding: 8px 16px; border-radius: 6px; text-decoration: none;">Sign Up</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="container">
        <div class="search-filters">
            <form method="get">
                <div class="row">
                    <input type="text" name="search" placeholder="Search announcements..." value="<?php echo htmlspecialchars($searchQuery); ?>" />
                    <select name="category">
                        <option value="all" <?php echo $selectedCategory === 'all' ? 'selected' : ''; ?>>All Categories</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?php echo (int)$c['id']; ?>" <?php echo $selectedCategory == (int)$c['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="sort">
                        <option value="newest" <?php echo $sortBy === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                        <option value="oldest" <?php echo $sortBy === 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                        <option value="most_liked" <?php echo $sortBy === 'most_liked' ? 'selected' : ''; ?>>Most Liked</option>
                        <option value="most_commented" <?php echo $sortBy === 'most_commented' ? 'selected' : ''; ?>>Most Commented</option>
                    </select>
                    <button type="submit" style="background: #111827; color: #fff; border: 0; padding: 8px 16px; border-radius: 8px; cursor: pointer; display: none;">
                        <i class="fa fa-search"></i> Search
                    </button>
                </div>
                <div class="checkbox-group">
                    <label>
                        <input type="checkbox" name="pinned" value="1" <?php echo $showPinned ? 'checked' : ''; ?> />
                        Show Pinned Only
                    </label>
                    <?php if (!empty($facebookPagesToShow)): ?>
                        <span style="color: #1877f2; font-size: 14px; font-weight: 600;">
                            <i class="fab fa-facebook"></i> Facebook posts filtered for <?php 
                                if ($selectedCategory === 'all') {
                                    echo 'All Categories';
                                } else {
                                    echo htmlspecialchars($selectedCategoryName);
                                }
                            ?>
                        </span>
                    <?php endif; ?>
                    <?php if ($searchQuery || $selectedCategory || $showPinned): ?>
                        <a href="index.php" style="color: #6b7280; text-decoration: none; font-size: 14px;">Clear Filters</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <?php if ($currentUser): ?>
        <div class="composer">
            <h3>Create announcement</h3>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="create_announcement" value="1" />
                <div class="row">
                    <input type="text" name="title" placeholder="Title" required />
                    <select name="category_id" required>
                        <option value="">Select category</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?php echo (int)$c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <textarea name="body" placeholder="Write your announcement..." required></textarea>
                </div>
                <div style="margin-top: 10px">
                    <input type="file" name="image" accept="image/*" />
                    <small style="color: #6b7280; font-size: 12px;">Optional: Upload an image (JPEG, PNG, GIF, WebP)</small>
                </div>
                <div style="margin-top: 10px">
                    <button type="submit"><i class="fa fa-paper-plane"></i> Post</button>
                </div>
            </form>
        </div>
        <?php else: ?>
        <div class="composer" style="text-align: center; padding: 20px; background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; margin-bottom: 20px;">
            <h3>Sign in to create announcements</h3>
            <p style="color: #6b7280; margin: 10px 0;">You need to be logged in to post announcements, like posts, and comment.</p>
            <a href="login.php" style="background: #111827; color: white; padding: 10px 20px; border-radius: 6px; text-decoration: none; display: inline-block;">Sign In / Sign Up</a>
        </div>
        <?php endif; ?>


        <!-- Facebook Page Plugin -->
        <?php if (!empty($facebookPagesToShow)): ?>
        <!-- Weather Card (scoped wrapper to avoid style leakage) -->
        <div class="ann-weather">
        <div class="weather-card" style="margin-bottom:16px; border:1px solid #e5e7eb; border-radius:10px; padding:12px; background:#fff;">
            <?php if (!empty($ann_weather_current) && isset($ann_weather_current['main'])): ?>
                <?php 
                    $ann_today = null; $ann_today_name = date('D');
                    if (!empty($ann_weather_daily)) {
                        foreach ($ann_weather_daily as $fc) {
                            $dn = function_exists('getDayName') ? getDayName($fc['dt'], $fc['_tz'] ?? 0) : '';
                            if ($dn === $ann_today_name) { $ann_today = $fc; break; }
                        }
                    }
                    $ann_display = $ann_today ?: $ann_weather_current;
                    $ann_is_fc = $ann_today !== null;
                ?>
                <div style="text-align:center; font-weight:700; font-size:20px; padding:12px; border-bottom:1px solid #f3f4f6;">
                    <?php echo htmlspecialchars(($ann_weather_current['name'] ?? '') . (isset($ann_weather_current['sys']['country']) ? ', '.$ann_weather_current['sys']['country'] : '')); ?>
                </div>
                <div style="padding:16px; display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center; gap:8px;">
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; width:100%;">
                        <div style="display:flex; align-items:center; gap:12px;">
                            <img id="aw-icon" src="<?php echo function_exists('getWeatherIconUrl') ? getWeatherIconUrl($ann_display['weather'][0]['icon'] ?? '01d', '4x') : ''; ?>" alt="icon" width="64" height="64" />
                            <div style="display:flex; flex-direction:column; align-items:flex-start; gap:4px;">
                                <div id="aw-temp" style="font-size:44px; font-weight:700; line-height:1; text-align:left;"><?php echo isset($ann_display['main']['temp']) ? round($ann_display['main']['temp']) : '--'; ?>°c</div>
                                <div id="aw-humidity" style="color:#374151; font-size:14px;"><span style="font-weight:700;">Humidity:</span> <?php echo isset($ann_display['main']['humidity']) ? (int)$ann_display['main']['humidity'] : 0; ?>%</div>
                                <div id="aw-wind" style="color:#374151; font-size:14px;"><span style="font-weight:700;">Wind:</span> <?php echo isset($ann_display['wind']['speed']) ? round($ann_display['wind']['speed'] * 3.6) : 0; ?> kmph</div>
                            </div>
                        </div>
                        <div style="display:flex; flex-direction:column; align-items:flex-end; text-align:right; gap:2px;">
                            <div style="font-weight:700; color:#111827;">Weather</div>
                            <div id="aw-day" style="color:#374151;">
                                <?php $aw_day = function_exists('getDayName') ? getDayName(($ann_weather_current['dt'] ?? time()), ($ann_weather_current['timezone'] ?? 0)) : date('l'); echo htmlspecialchars($aw_day); ?>
                            </div>
                            <div id="aw-status" style="color:#374151;">
                                <?php echo htmlspecialchars($ann_display['weather'][0]['description'] ?? ''); ?>
                            </div>
                        </div>
                    </div>
                    
                </div>
                <?php if (!empty($ann_weather_daily)): ?>
                    <div class="aw-forecast" style="border-top:1px solid #f3f4f6; padding:12px 16px 16px 16px;">
                        <div class="aw-grid" style="display:grid; grid-template-columns: repeat(5, minmax(0,1fr)); gap:12px;">
                            <?php $count=0; foreach ($ann_weather_daily as $fc): if ($count++>=5) break; ?>
                                <div class="forecast-day" style="border:1px solid #f3f4f6; border-radius:12px; padding:12px; text-align:center; cursor:pointer;"
                                     data-temp="<?php echo round($fc['main']['temp']); ?>"
                                     data-humidity="<?php echo isset($fc['main']['humidity']) ? (int)$fc['main']['humidity'] : 0; ?>"
                                     data-wind="<?php echo isset($fc['wind']['speed']) ? round($fc['wind']['speed'] * 3.6) : 0; ?>"
                                     data-icon-url="<?php echo function_exists('getWeatherIconUrl') ? getWeatherIconUrl($fc['weather'][0]['icon'], '4x') : ''; ?>"
                                     data-day="<?php echo function_exists('getDayName') ? getDayName($fc['dt'], $fc['_tz'] ?? 0) : ''; ?>"
                                     data-status="<?php echo htmlspecialchars($fc['weather'][0]['description'] ?? '', ENT_QUOTES); ?>">
                                    <div class="forecast-day-name" style="font-size:12px; color:#6b7280; margin-bottom:6px;">
                                        <?php echo function_exists('getDayName') ? getDayName($fc['dt'], $fc['_tz'] ?? 0) : ''; ?>
                                    </div>
                                    <div class="forecast-icon" style="margin:0 auto; width:36px; height:36px;">
                                        <img src="<?php echo function_exists('getWeatherIconUrl') ? getWeatherIconUrl($fc['weather'][0]['icon']) : ''; ?>" alt="icon" width="36" height="36" />
                                    </div>
                                    <div class="forecast-temp" style="font-size:12px; margin-top:6px;"><?php echo round($fc['main']['temp']); ?> °c</div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                <script>
                    (function(){
                        var container = document.currentScript && document.currentScript.previousElementSibling ? document.currentScript.previousElementSibling : null;
                        try {
                            var iconEl = document.getElementById('aw-icon');
                            var tempEl = document.getElementById('aw-temp');
                            var humEl  = document.getElementById('aw-humidity');
                            var windEl = document.getElementById('aw-wind');
                            var dayEl  = document.getElementById('aw-day');
                            var statEl = document.getElementById('aw-status');
                            var cards = document.querySelectorAll('.forecast-day');
                            cards.forEach(function(card){
                                card.addEventListener('click', function(){
                                    if (iconEl && card.dataset.iconUrl) { iconEl.src = card.dataset.iconUrl; }
                                    if (tempEl && card.dataset.temp) { tempEl.textContent = card.dataset.temp + '°c'; }
                                    if (humEl && card.dataset.humidity) { humEl.innerHTML = '<span style="font-weight:700;">Humidity:</span> ' + card.dataset.humidity + '%'; }
                                    if (windEl && card.dataset.wind) { windEl.innerHTML = '<span style="font-weight:700;">Wind:</span> ' + card.dataset.wind + ' kmph'; }
                                    if (dayEl && card.dataset.day) { dayEl.textContent = card.dataset.day; }
                                    if (statEl && card.dataset.status) { statEl.textContent = card.dataset.status; }
                                });
                            });
                        } catch(e) { /* ignore */ }
                    })();
                </script>
            <?php else: ?>
                <div style="text-align:center; color:#6b7280; font-size:13px;">Weather unavailable</div>
            <?php endif; ?>
        </div>
        </div>
        <?php if (file_exists(__DIR__ . '/weather.js')): ?>
            <script src="weather.js?v=<?php echo filemtime(__DIR__ . '/weather.js'); ?>"></script>
            <script>
                // Prevent weather.js from reloading the whole page periodically
                (function(){
                    if (typeof window.refreshWeatherData === 'function') {
                        window.refreshWeatherData = function(){};
                    }
                    if (window.WeatherWidget && typeof window.WeatherWidget.refreshWeatherData === 'function') {
                        window.WeatherWidget.refreshWeatherData = function(){};
                    }
                })();
            </script>
        <?php endif; ?>

        <div class="facebook-section">
            <h3>
                <?php if ($selectedCategory === 'all'): ?>
                    Facebook Posts - All Categories
                <?php elseif ($selectedCategoryName): ?>
                    Facebook Posts - <?php echo htmlspecialchars($selectedCategoryName); ?>
                <?php endif; ?>
            </h3>
            <div id="fb-root"></div>
            <script async defer crossorigin="anonymous" 
                src="https://connect.facebook.net/en_US/sdk.js#xfbml=1&version=v18.0&appId=1961698944618800">
            </script>
            
            <?php foreach ($facebookPagesToShow as $pageId): ?>
                <?php 
                // Map page IDs to display names and URLs
                $pageInfo = [
                    'IETISanPedroTheActionCommites' => [
                        'name' => 'IETI San Pedro - The Action Committee',
                        'url' => 'https://www.facebook.com/IETISanPedroTheActionCommites'
                    ],
                    '61550926434759' => [
                        'name' => 'IETI BSBA & CA Department',
                        'url' => 'https://www.facebook.com/profile.php?id=61550926434759'
                    ],
                    '61578223748409' => [
                        'name' => 'IETI Education Department - BSED & BEED',
                        'url' => 'https://www.facebook.com/profile.php?id=61578223748409'
                    ],
                    'IETISPCollegeDepartment' => [
                        'name' => 'IETI San Pedro - Official School Page',
                        'url' => 'https://www.facebook.com/IETISPCollegeDepartment'
                    ]
                ];
                $pageData = $pageInfo[$pageId] ?? ['name' => $pageId, 'url' => 'https://www.facebook.com/' . $pageId];
                ?>
                <div class="facebook-page-item">
                    <div class="fb-page" 
                         data-href="<?php echo htmlspecialchars($pageData['url']); ?>" 
                         data-tabs="timeline" 
                         data-width="800" 
                         data-height="400" 
                         data-small-header="false" 
                         data-adapt-container-width="true" 
                         data-hide-cover="false" 
                         data-show-facepile="true"
                         data-posts="3"
                         data-hide-cta="false"
                         data-lazy="true">
                        <blockquote cite="<?php echo htmlspecialchars($pageData['url']); ?>" class="fb-xfbml-parse-ignore">
                            <a href="<?php echo htmlspecialchars($pageData['url']); ?>"><?php echo htmlspecialchars($pageData['name']); ?></a>
                        </blockquote>
                    </div>
                    
                    <div style="margin-top: 10px; text-align: center;">
                        <a href="<?php echo htmlspecialchars($pageData['url']); ?>" target="_blank" 
                           style="display: inline-block; background: #1877f2; color: white; padding: 8px 16px; 
                                  text-decoration: none; border-radius: 5px; font-weight: 600; font-size: 14px;">
                            <i class="fab fa-facebook"></i> View All Posts
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="grid">
            <?php foreach ($announcements as $a): ?>
                <div class="card <?php echo ($a['is_pinned'] ?? false) ? 'pinned' : ''; ?>">
                    <?php if ($a['is_pinned'] ?? false): ?>
                        <div class="badge pinned">Pinned</div>
                    <?php endif; ?>
                    
                    <div class="card-header">
                        <div class="meta">
                            <span class="pill"><?php echo htmlspecialchars($a['category_name'] ?? 'Uncategorized'); ?></span>
                            <span>Posted by <?php echo htmlspecialchars($a['author']); ?></span>
                            <span>·</span>
                            <span><?php echo htmlspecialchars($a['created_at']); ?></span>
                        </div>
                        
                        <?php if ($a['author'] === $currentUser): ?>
                            <div class="dropdown">
                                <button class="dropdown-toggle" onclick="toggleDropdown(<?php echo (int)$a['id']; ?>)">
                                    <i class="fa fa-ellipsis-v"></i>
                                </button>
                                <div class="dropdown-menu" id="dropdown-<?php echo (int)$a['id']; ?>">
                                    <div class="dropdown-item edit" onclick="toggleEditForm(<?php echo (int)$a['id']; ?>); toggleDropdown(<?php echo (int)$a['id']; ?>);">
                                        <i class="fa fa-edit"></i>
                                        Edit
                                    </div>
                                    <div class="dropdown-item delete" onclick="confirmDelete(<?php echo (int)$a['id']; ?>); toggleDropdown(<?php echo (int)$a['id']; ?>);">
                                        <i class="fa fa-trash"></i>
                                        Delete
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="title"><?php echo htmlspecialchars($a['title']); ?></div>
                    <div class="body"><?php echo $a['body']; ?></div>
                    <?php if (isset($a['image_path']) && $a['image_path']): ?>
                        <img src="<?php echo htmlspecialchars($a['image_path']); ?>" alt="Announcement image" class="announcement-image" />
                    <?php endif; ?>
                    <div class="actions">
                        <?php if ($currentUser): ?>
                        <form method="post">
                            <input type="hidden" name="toggle_like" value="1" />
                            <input type="hidden" name="announcement_id" value="<?php echo (int)$a['id']; ?>" />
                            <button type="submit" style="background: #f3f4f6; color: #111; border: 1px solid #e5e7eb; padding: 8px 12px; border-radius: 6px; cursor: pointer;">
                                <i class="fa fa-heart" style="color: <?php echo $a['liked_by_me'] ? '#ef4444' : '#6b7280'; ?>"></i>
                                Like (<?php echo (int)$a['like_count']; ?>)
                            </button>
                        </form>
                        <form method="post">
                            <input type="hidden" name="toggle_pin" value="1" />
                            <input type="hidden" name="announcement_id" value="<?php echo (int)$a['id']; ?>" />
                            <button type="submit" style="background: #f3f4f6; color: #111; border: 1px solid #e5e7eb; padding: 8px 12px; border-radius: 6px; cursor: pointer;">
                                <i class="fa fa-thumbtack" style="color: <?php echo ($a['is_pinned'] ?? false) ? '#3b82f6' : '#6b7280'; ?>"></i>
                                <?php echo ($a['is_pinned'] ?? false) ? 'Unpin' : 'Pin'; ?>
                            </button>
                        </form>
                        <button onclick="toggleComments(<?php echo (int)$a['id']; ?>)" style="background: #f3f4f6; color: #111; border: 1px solid #e5e7eb; padding: 8px 12px; border-radius: 6px; cursor: pointer;">
                            <i class="fa fa-comment" style="color: #6b7280;"></i>
                            Comments (<?php echo (int)$a['comment_count']; ?>)
                        </button>
                        <?php else: ?>
                        <div style="display: flex; gap: 8px; align-items: center; color: #6b7280; font-size: 14px;">
                            <i class="fa fa-heart"></i>
                            <span><?php echo (int)$a['like_count']; ?> likes</span>
                            <i class="fa fa-comment" style="margin-left: 12px;"></i>
                            <span><?php echo (int)$a['comment_count']; ?> comments</span>
                            <span style="margin-left: 12px; color: #9ca3af;">Sign in to interact</span>
                        </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($currentUser): ?>
                    <div class="comment-section">
                        <div class="comment-list" id="comments-<?php echo (int)$a['id']; ?>" style="display: none; margin-top: 10px;">
                            <?php foreach ($a['comments'] as $cm): ?>
                                <div class="comment">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                                        <div>
                                            <strong><?php echo htmlspecialchars($cm['user_name']); ?></strong>
                                            <span style="color: #9ca3af; font-size: 12px;"> · <?php echo htmlspecialchars($cm['created_at']); ?></span>
                                        </div>
                                        <?php if ($cm['user_name'] === $currentUser): ?>
                                            <div class="dropdown">
                                                <button class="dropdown-toggle" onclick="toggleDropdown('comment-<?php echo (int)$cm['id']; ?>')" style="padding: 4px 8px; font-size: 12px;">
                                                    <i class="fa fa-ellipsis-v"></i>
                                                </button>
                                                <div class="dropdown-menu" id="dropdown-comment-<?php echo (int)$cm['id']; ?>" style="min-width: 100px;">
                                                    <div class="dropdown-item edit" onclick="toggleCommentEdit(<?php echo (int)$cm['id']; ?>); toggleDropdown('comment-<?php echo (int)$cm['id']; ?>');">
                                                        <i class="fa fa-edit"></i>
                                                        Edit
                                                    </div>
                                                    <div class="dropdown-item delete" onclick="confirmDeleteComment(<?php echo (int)$cm['id']; ?>); toggleDropdown('comment-<?php echo (int)$cm['id']; ?>');">
                                                        <i class="fa fa-trash"></i>
                                                        Delete
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Comment Content -->
                                    <div id="comment-content-<?php echo (int)$cm['id']; ?>">
                                        <?php echo $cm['content']; ?>
                                    </div>
                                    
                                    <!-- Comment Edit Form (only visible to author) -->
                                    <?php if ($cm['user_name'] === $currentUser): ?>
                                        <div id="edit-comment-form-<?php echo (int)$cm['id']; ?>" style="display: none; margin-top: 8px;">
                                            <form method="post" style="display: flex; gap: 8px; align-items: center;">
                                                <input type="hidden" name="edit_comment" value="1" />
                                                <input type="hidden" name="comment_id" value="<?php echo (int)$cm['id']; ?>" />
                                                <input type="text" name="content" value="<?php echo htmlspecialchars($cm['content']); ?>" required style="flex: 1; padding: 6px; border: 1px solid #d1d5db; border-radius: 4px; font-size: 14px;" />
                                                <button type="submit" style="background: #111827; color: #fff; border: 0; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 12px;">Save</button>
                                                <button type="button" onclick="toggleCommentEdit(<?php echo (int)$cm['id']; ?>)" style="background: #6b7280; color: #fff; border: 0; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 12px;">Cancel</button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                            
                            <form method="post" class="comment-form" style="margin-top: 10px;">
                                <input type="hidden" name="add_comment" value="1" />
                                <input type="hidden" name="announcement_id" value="<?php echo (int)$a['id']; ?>" />
                                <input type="text" name="content" placeholder="Write a comment..." required style="flex: 1; padding: 8px; border: 1px solid #d1d5db; border-radius: 6px; margin-right: 8px;" />
                                <button type="submit" style="background: #111827; color: #fff; border: 0; padding: 8px 12px; border-radius: 6px; cursor: pointer;">Post</button>
                            </form>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Edit Form (only visible to author) -->
                    <?php if ($a['author'] === $currentUser): ?>
                        <div class="edit-form" id="edit-form-<?php echo (int)$a['id']; ?>">
                            <form method="post">
                                <input type="hidden" name="edit_announcement" value="1" />
                                <input type="hidden" name="announcement_id" value="<?php echo (int)$a['id']; ?>" />
                                
                                <input type="text" name="title" value="<?php echo htmlspecialchars($a['title']); ?>" placeholder="Announcement title" required />
                                
                                <textarea name="body" placeholder="Write your announcement..." required><?php echo htmlspecialchars($a['body']); ?></textarea>
                                
                                <select name="category_id">
                                    <option value="">Select category</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>" <?php echo ($cat['id'] == $a['category_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                
                                <div class="edit-actions">
                                    <button type="button" onclick="toggleEditForm(<?php echo (int)$a['id']; ?>)" style="background: #6b7280; color: white; border: 0; padding: 8px 16px; border-radius: 6px; cursor: pointer;">
                                        Cancel
                                    </button>
                                    <button type="submit" style="background: #111827; color: white; border: 0; padding: 8px 16px; border-radius: 6px; cursor: pointer;">
                                        Save Changes
                                    </button>
                                </div>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="footer">© IETI</div>
    </div>
</body>
<script src="announcements.js"></script>
</html>