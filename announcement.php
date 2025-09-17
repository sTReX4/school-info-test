<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>School Announcements - IET</title>
    <link rel="stylesheet" href="announcement.css">
</head>
<body>
    <header class="header">
        <div class="header-content">
            <div class="logo">
                <h1>IET Announcements</h1>
            </div>
            <div class="search-container">
                <input type="text" class="search-box" placeholder="Search announcements...">
                <button class="btn btn-primary">Search</button>
            </div>
        </div>
    </header>

    <div class="container">
        <aside class="sidebar">
            <div class="filter-section">
                <h3>Categories</h3>
                <label class="filter-item">
                    <input type="checkbox" checked>
                    Important <span class="filter-count">5</span>
                </label>
                <label class="filter-item">
                    <input type="checkbox">
                    For Parents <span class="filter-count">12</span>
                </label>
                <label class="filter-item">
                    <input type="checkbox">
                    Student Council <span class="filter-count">8</span>
                </label>
                <label class="filter-item">
                    <input type="checkbox">
                    Class Suspensions <span class="filter-count">3</span>
                </label>
                <label class="filter-item">
                    <input type="checkbox">
                    School Events <span class="filter-count">15</span>
                </label>
                <label class="filter-item">
                    <input type="checkbox">
                    Club Announcements <span class="filter-count">9</span>
                </label>
            </div>

            <div class="filter-section">
                <h3>Grade Levels</h3>
                <label class="filter-item">
                    <input type="checkbox">
                    Grade 7 <span class="filter-count">4</span>
                </label>
                <label class="filter-item">
                    <input type="checkbox">
                    Grade 8 <span class="filter-count">6</span>
                </label>
                <label class="filter-item">
                    <input type="checkbox">
                    Grade 9 <span class="filter-count">5</span>
                </label>
                <label class="filter-item">
                    <input type="checkbox">
                    Grade 10 <span class="filter-count">7</span>
                </label>
            </div>

            <div class="filter-section">
                <h3>Source</h3>
                <label class="filter-item">
                    <input type="checkbox" checked>
                    Manual Posts <span class="filter-count">25</span>
                </label>
                <label class="filter-item">
                    <input type="checkbox" checked>
                    Facebook Posts <span class="filter-count">18</span>
                </label>
            </div>
        </aside>

        <main class="main-content">
            <!-- Pinned/Featured Announcement -->
            <article class="announcement-card pinned">
                <div class="pin-badge">📌 PINNED</div>
                <img src="https://images.unsplash.com/photo-1523580494863-6f3031224c94?w=400&h=300&fit=crop" alt="School Event" class="card-image">
                <div class="card-content">
                    <div class="card-header">
                        <span class="card-category">Important</span>
                        <div class="card-source">Manual Post</div>
                    </div>
                    <h2 class="card-title">Emergency: Classes Suspended Tomorrow</h2>
                    <div class="card-author">Principal's Office</div>
                    <div class="card-time">2 hours ago</div>
                    <p class="card-excerpt">Due to the incoming typhoon, all classes for tomorrow, September 18, 2025, are suspended for the safety of our students and faculty...</p>
                    <a href="#" class="read-more">Read more</a>
                </div>
            </article>

            <!-- Facebook Post -->
            <article class="announcement-card">
                <img src="https://images.unsplash.com/photo-1523240795612-9a054b0db644?w=400&h=300&fit=crop" alt="School Event" class="card-image">
                <div class="card-content">
                    <div class="card-header">
                        <span class="card-category">School Events</span>
                        <div class="card-source">
                            <span class="facebook-icon">f</span> Facebook Post
                        </div>
                    </div>
                    <h2 class="card-title">Annual Science Fair - September 25, 2025</h2>
                    <div class="card-author">IET Science Department</div>
                    <div class="card-time">5 hours ago</div>
                    <p class="card-excerpt">Get ready to showcase your scientific creativity! The Annual Science Fair is happening next week. Registration is now open for all grade levels...</p>
                    <a href="#" class="read-more">Read more</a>
                </div>
            </article>

            <!-- Student Council Post -->
            <article class="announcement-card">
                <img src="https://images.unsplash.com/photo-1497486751825-1233686d5d80?w=400&h=300&fit=crop" alt="Meeting" class="card-image">
                <div class="card-content">
                    <div class="card-header">
                        <span class="card-category">Student Council</span>
                        <div class="card-source">Manual Post</div>
                    </div>
                    <h2 class="card-title">Student Council Elections - Candidate Registration Open</h2>
                    <div class="card-author">Current Student Council</div>
                    <div class="card-time">1 day ago</div>
                    <p class="card-excerpt">Attention all students! The registration for Student Council positions is now open. Show your leadership skills and make a difference...</p>
                    <a href="#" class="read-more">Read more</a>
                </div>
            </article>

            <!-- Club Announcement -->
            <article class="announcement-card">
                <img src="https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b?w=400&h=300&fit=crop" alt="Basketball" class="card-image">
                <div class="card-content">
                    <div class="card-header">
                        <span class="card-category">Club Announcements</span>
                        <div class="card-source">
                            <span class="facebook-icon">f</span> Facebook Post
                        </div>
                    </div>
                    <h2 class="card-title">Basketball Club Tryouts This Friday</h2>
                    <div class="card-author">IET Basketball Club</div>
                    <div class="card-time">2 days ago</div>
                    <p class="card-excerpt">Calling all aspiring basketball players! Join us this Friday at 4:00 PM in the school gymnasium for our annual tryouts...</p>
                    <a href="#" class="read-more">Read more</a>
                </div>
            </article>

            <!-- Parent-focused Post -->
            <article class="announcement-card">
                <img src="https://images.unsplash.com/photo-1427504494785-3a9ca7044f45?w=400&h=300&fit=crop" alt="Parent Meeting" class="card-image">
                <div class="card-content">
                    <div class="card-header">
                        <span class="card-category">For Parents</span>
                        <div class="card-source">Manual Post</div>
                    </div>
                    <h2 class="card-title">Parent-Teacher Conference Schedule Released</h2>
                    <div class="card-author">Guidance Office</div>
                    <div class="card-time">3 days ago</div>
                    <p class="card-excerpt">Dear parents, the schedule for this quarter's Parent-Teacher Conference has been finalized. Please check your assigned time slots...</p>
                    <a href="#" class="read-more">Read more</a>
                </div>
            </article>

            <!-- Grade-specific Post -->
            <article class="announcement-card">
                <img src="https://images.unsplash.com/photo-1434030216411-0b793f4b4173?w=400&h=300&fit=crop" alt="Study" class="card-image">
                <div class="card-content">
                    <div class="card-header">
                        <span class="card-category">Grade 10</span>
                        <div class="card-source">Manual Post</div>
                    </div>
                    <h2 class="card-title">Grade 10 Final Exam Schedule</h2>
                    <div class="card-author">Academic Affairs Office</div>
                    <div class="card-time">4 days ago</div>
                    <p class="card-excerpt">Grade 10 students, please take note of the final examination schedule for the second quarter. Preparation materials are available...</p>
                    <a href="#" class="read-more">Read more</a>
                </div>
            </article>
        </main>
    </div>

    <button class="new-post-btn" title="Create New Announcement">+</button>
    <script src="announcement.js"></script>
</body>
</html>