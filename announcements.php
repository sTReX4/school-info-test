<?php
session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['studentname'])) {
    header('Location: index.php');
    exit();
}

$currentUser = $_SESSION['studentname'];

// Simple in-memory storage for demo purposes
if (!isset($_SESSION['announcements'])) {
    $_SESSION['announcements'] = [];
}

if (!isset($_SESSION['categories'])) {
    $_SESSION['categories'] = [
        ['id' => 1, 'name' => 'General'],
        ['id' => 2, 'name' => 'Events'],
        ['id' => 3, 'name' => 'Clubs']
    ];
}

// Handle create announcement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_announcement'])) {
    $title = trim($_POST['title'] ?? '');
    $body = trim($_POST['body'] ?? '');
    $categoryId = isset($_POST['category_id']) && $_POST['category_id'] !== '' ? (int)$_POST['category_id'] : null;
    $category = 'Uncategorized';
    
    if ($categoryId) {
        foreach ($_SESSION['categories'] as $cat) {
            if ($cat['id'] == $categoryId) {
                $category = $cat['name'];
                break;
            }
        }
    }

    if ($title !== '' && $body !== '') {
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
        
        $newAnnouncement = [
            'id' => time() + rand(1, 1000), // Simple ID generation
            'title' => htmlspecialchars($title),
            'body' => htmlspecialchars($body),
            'category' => $category,
            'author' => $currentUser,
            'created_at' => date('Y-m-d H:i:s'),
            'like_count' => 0,
            'liked_by_me' => false,
            'comment_count' => 0,
            'comments' => [],
            'image' => $imagePath
        ];
        
        array_unshift($_SESSION['announcements'], $newAnnouncement);
        header('Location: announcements.php');
        exit();
    }
}

// Handle like toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_like'])) {
    $announcementId = (int)($_POST['announcement_id'] ?? 0);
    if ($announcementId > 0) {
        foreach ($_SESSION['announcements'] as &$announcement) {
            if ($announcement['id'] == $announcementId) {
                if ($announcement['liked_by_me']) {
                    $announcement['like_count']--;
                    $announcement['liked_by_me'] = false;
                } else {
                    $announcement['like_count']++;
                    $announcement['liked_by_me'] = true;
                }
                break;
            }
        }
        header('Location: announcements.php');
        exit();
    }
}

// Handle new comment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_comment'])) {
    $announcementId = (int)($_POST['announcement_id'] ?? 0);
    $content = trim($_POST['content'] ?? '');
    if ($announcementId > 0 && $content !== '') {
        foreach ($_SESSION['announcements'] as &$announcement) {
            if ($announcement['id'] == $announcementId) {
                $announcement['comments'][] = [
                    'studentname' => $currentUser,
                    'content' => htmlspecialchars($content),
                    'created_at' => date('Y-m-d H:i:s')
                ];
                $announcement['comment_count']++;
                break;
            }
        }
        header('Location: announcements.php');
        exit();
    }
}

$categories = $_SESSION['categories'];
$announcements = $_SESSION['announcements'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body { font-family: Arial, sans-serif; background: #ffffff; color: #111; margin: 0; }
        .navbar { display: flex; justify-content: space-between; align-items: center; padding: 12px 20px; border-bottom: 1px solid #e5e7eb; position: sticky; top:0; background:#fff; z-index:10; }
        .navbar .brand { font-weight: 700; }
        .container { max-width: 900px; margin: 20px auto; padding: 0 12px; }
        .composer { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 16px; margin-bottom: 20px; }
        .composer h3 { margin: 0 0 12px 0; }
        .composer .row { display: grid; grid-template-columns: 1fr 160px; gap: 10px; margin-bottom: 10px; }
        .composer input[type=text] { padding: 10px; border: 1px solid #d1d5db; border-radius: 8px; width: 100%; box-sizing: border-box; }
        .composer textarea { padding: 10px; border: 1px solid #d1d5db; border-radius: 8px; width: 100%; min-height: 100px; resize: vertical; box-sizing: border-box; }
        .composer select { padding: 10px; border: 1px solid #d1d5db; border-radius: 8px; width: 100%; box-sizing: border-box; }
        .composer input[type=file] { padding: 8px; border: 1px solid #d1d5db; border-radius: 8px; width: 100%; box-sizing: border-box; background: #fff; }
        .composer button { background: #111827; color: #fff; border: 0; padding: 10px 16px; border-radius: 8px; cursor: pointer; }
        .announcement-image { 
            width: 75%; 
            height: auto; 
            border-radius: 8px; 
            margin: 10px auto; 
            display: block;
            max-width: 810px; /* 75% of 1080p width */
            aspect-ratio: 16/9; /* 1080p aspect ratio */
            object-fit: contain;
        }
        .grid { display: grid; gap: 16px; }
        .card { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 14px; }
        .meta { display:flex; gap:8px; font-size: 12px; color:#6b7280; align-items:center; }
        .title { font-size: 18px; font-weight: 700; margin: 8px 0; }
        .body { white-space: pre-wrap; line-height: 1.5; }
        .actions { display:flex; gap:10px; margin-top: 10px; }
        .actions form { display:inline; }
        .pill { background:#f3f4f6; color:#374151; padding: 2px 8px; border-radius: 999px; font-size: 12px; }
        .comment-box { margin-top: 8px; display:flex; gap:8px; }
        .comment-box input { flex:1; padding:8px; border:1px solid #d1d5db; border-radius: 8px; }
        .comment { border-top:1px solid #f3f4f6; padding-top:8px; margin-top:8px; font-size: 14px; }
        .footer { text-align:center; color:#9ca3af; padding:20px 0; }
    </style>
    <script>
        function confirmLogout() {
            if (confirm('Log out?')) { window.location.href = 'logout.php'; }
        }
    </script>
    </head>
<body>
    <div class="navbar">
        <div class="brand">IETI Announcements</div>
        <div>Signed in as <strong><?php echo htmlspecialchars($currentUser); ?></strong> · <a href="#" onclick="confirmLogout(); return false;">Logout</a></div>
    </div>

    <div class="container">
        <form method="get" style="margin-bottom:14px; display:flex; gap:8px; align-items:center;">
            <label for="category" style="font-size:14px; color:#6b7280;">Filter:</label>
            <select id="category" name="category" onchange="this.form.submit()" style="padding:8px; border:1px solid #d1d5db; border-radius:8px;">
                <option value="">All</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?php echo (int)$c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <div class="composer">
            <h3>Create announcement</h3>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="create_announcement" value="1" />
                <div class="row">
                    <input type="text" name="title" placeholder="Title" required />
                    <select name="category_id">
                        <option value="">No category</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?php echo (int)$c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <textarea name="body" placeholder="Write your announcement..." required></textarea>
                </div>
                <div style="margin-top:10px">
                    <input type="file" name="image" accept="image/*" />
                    <small style="color: #6b7280; font-size: 12px;">Optional: Upload an image (JPEG, PNG, GIF, WebP)</small>
                </div>
                <div style="margin-top:10px">
                    <button type="submit"><i class="fa fa-paper-plane"></i> Post</button>
                </div>
            </form>
        </div>

        <div class="grid">
            <?php foreach ($announcements as $a): ?>
                <div class="card">
                    <div class="meta">
                        <span class="pill"><?php echo $a['category'] ? htmlspecialchars($a['category']) : 'Uncategorized'; ?></span>
                        <span>Posted by <?php echo htmlspecialchars($a['author']); ?></span>
                        <span>·</span>
                        <span><?php echo htmlspecialchars($a['created_at']); ?></span>
                    </div>
                    <div class="title"><?php echo htmlspecialchars($a['title']); ?></div>
                    <div class="body"><?php echo nl2br(htmlspecialchars($a['body'])); ?></div>
                    <?php if (isset($a['image']) && $a['image']): ?>
                        <img src="<?php echo htmlspecialchars($a['image']); ?>" alt="Announcement image" class="announcement-image" />
                    <?php endif; ?>
                    <div class="actions">
                        <form method="post">
                            <input type="hidden" name="toggle_like" value="1" />
                            <input type="hidden" name="announcement_id" value="<?php echo (int)$a['id']; ?>" />
                            <button type="submit" style="background:#f3f4f6;color:#111;border:1px solid #e5e7eb;">
                                <i class="fa <?php echo $a['liked_by_me'] ? 'fa-heart' : 'fa-heart'; ?>" style="color:<?php echo $a['liked_by_me'] ? '#ef4444' : '#6b7280'; ?>"></i>
                                Like (<?php echo (int)$a['like_count']; ?>)
                            </button>
                        </form>
                        <div class="pill">Comments: <?php echo (int)$a['comment_count']; ?></div>
                    </div>

                    <div class="comment-list">
                        <?php foreach ($a['comments'] as $cm): ?>
                            <div class="comment">
                                <strong><?php echo htmlspecialchars($cm['studentname']); ?></strong>
                                <span style="color:#9ca3af; font-size:12px;"> · <?php echo htmlspecialchars($cm['created_at']); ?></span>
                                <div><?php echo nl2br(htmlspecialchars($cm['content'])); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <form method="post" class="comment-box">
                        <input type="hidden" name="add_comment" value="1" />
                        <input type="hidden" name="announcement_id" value="<?php echo (int)$a['id']; ?>" />
                        <input type="text" name="content" placeholder="Write a comment..." required />
                        <button type="submit">Comment</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="footer">© IETI</div>
    </div>
</body>
</html>


