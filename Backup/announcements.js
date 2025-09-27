// IETI Announcements JavaScript

// Unsaved changes tracking
let hasUnsavedChanges = false;
let originalContents = new Map();

function checkForChanges() {
    const textareas = document.querySelectorAll('textarea[name="body"], textarea[name="content"]');
    let hasChanges = false;
    
    textareas.forEach(textarea => {
        const key = textarea.name + '_' + (textarea.closest('.edit-form') ? textarea.closest('.edit-form').id : 'create');
        const original = originalContents.get(key);
        
        // Get current content - use TinyMCE content if editor exists, otherwise use textarea value
        let current;
        if (tinymce.get(textarea.id)) {
            current = tinymce.get(textarea.id).getContent();
        } else {
            current = textarea.value;
        }
        
        if (original !== undefined && original !== current) {
            hasChanges = true;
        }
    });
    
    hasUnsavedChanges = hasChanges;
    updatePageTitle();
    
    // Update visual indicators
    document.querySelectorAll('.composer, .edit-form').forEach(container => {
        if (hasChanges) {
            container.classList.add('has-unsaved-changes');
        } else {
            container.classList.remove('has-unsaved-changes');
        }
    });
}

function resetChangeTracking() {
    hasUnsavedChanges = false;
    originalContents.clear();
    updatePageTitle();
    
    // Reset visual indicators
    document.querySelectorAll('.composer, .edit-form').forEach(container => {
        container.classList.remove('has-unsaved-changes');
    });
}

function updatePageTitle() {
    const baseTitle = 'IETI Announcements';
    document.title = hasUnsavedChanges ? `* ${baseTitle}` : baseTitle;
}

function confirmLogout() {
    if (confirm('Log out?')) { 
        window.location.href = 'logout.php'; 
    }
}

function toggleComments(announcementId) {
    const commentsDiv = document.getElementById('comments-' + announcementId);
    if (commentsDiv.style.display === 'none') {
        commentsDiv.style.display = 'block';
    } else {
        commentsDiv.style.display = 'none';
    }
}

function toggleEditForm(announcementId) {
    const editForm = document.getElementById('edit-form-' + announcementId);
    if (editForm.classList.contains('show')) {
        editForm.classList.remove('show');
        // Remove TinyMCE editor when closing edit form
        const textarea = editForm.querySelector('textarea[name="body"]');
        if (textarea && tinymce.get(textarea.id)) {
            tinymce.get(textarea.id).remove();
        }
        // Reset change tracking when closing edit form
        resetChangeTracking();
    } else {
        editForm.classList.add('show');
        // Initialize TinyMCE for the edit form after a short delay
        setTimeout(() => {
            const textarea = editForm.querySelector('textarea[name="body"]');
            if (textarea && !tinymce.get(textarea.id)) {
                tinymce.init({
                    selector: '#' + textarea.id,
                    height: 200,
                    menubar: false,
                    plugins: [
                        'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
                        'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
                        'insertdatetime', 'media', 'table', 'help', 'wordcount'
                    ],
                    toolbar: 'undo redo | blocks | ' +
                        'bold italic backcolor | alignleft aligncenter ' +
                        'alignright alignjustify | bullist numlist outdent indent | ' +
                        'removeformat | help',
                    content_style: 'body { font-family: Arial, sans-serif; font-size: 14px; }',
                    setup: function (editor) {
                        editor.on('change', function () {
                            editor.save();
                            checkForChanges();
                        });
                        editor.on('init', function () {
                            // Store original content when editor is initialized
                            const key = 'body_edit-form-' + announcementId;
                            originalContents.set(key, editor.getContent());
                        });
                    }
                });
            }
        }, 100);
    }
}

function confirmDelete(announcementId) {
    if (confirm('Are you sure you want to delete this announcement? This action cannot be undone.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = '<input type="hidden" name="delete_announcement" value="1">' +
                       '<input type="hidden" name="announcement_id" value="' + announcementId + '">';
        document.body.appendChild(form);
        form.submit();
    }
}

function toggleCommentEdit(commentId) {
    const editForm = document.getElementById('edit-comment-form-' + commentId);
    const commentContent = document.getElementById('comment-content-' + commentId);
    
    if (editForm.style.display === 'none' || editForm.style.display === '') {
        editForm.style.display = 'block';
        commentContent.style.display = 'none';
    } else {
        editForm.style.display = 'none';
        commentContent.style.display = 'block';
    }
}

function confirmDeleteComment(commentId) {
    if (confirm('Are you sure you want to delete this comment? This action cannot be undone.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = '<input type="hidden" name="delete_comment" value="1">' +
                       '<input type="hidden" name="comment_id" value="' + commentId + '">';
        document.body.appendChild(form);
        form.submit();
    }
}

function toggleDropdown(dropdownId) {
    // Close all other dropdowns
    document.querySelectorAll('.dropdown-menu').forEach(menu => {
        if (menu.id !== 'dropdown-' + dropdownId) {
            menu.classList.remove('show');
        }
    });
    
    // Toggle current dropdown
    const dropdown = document.getElementById('dropdown-' + dropdownId);
    if (dropdown) {
        dropdown.classList.toggle('show');
    }
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(event) {
    if (!event.target.closest('.dropdown')) {
        document.querySelectorAll('.dropdown-menu').forEach(menu => {
            menu.classList.remove('show');
        });
    }
});

// Initialize TinyMCE
function initializeTinyMCE() {
    tinymce.init({
        selector: 'textarea[name="body"]',
        height: 300,
        menubar: false,
        plugins: [
            'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
            'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
            'insertdatetime', 'media', 'table', 'help', 'wordcount'
        ],
        toolbar: 'undo redo | blocks | ' +
            'bold italic backcolor | alignleft aligncenter ' +
            'alignright alignjustify | bullist numlist outdent indent | ' +
            'removeformat | help',
        content_style: 'body { font-family: Arial, sans-serif; font-size: 14px; }',
        setup: function (editor) {
            editor.on('change', function () {
                editor.save();
                checkForChanges();
            });
            editor.on('init', function () {
                // Store original content when editor is initialized
                const textarea = editor.getElement();
                const key = textarea.name + '_' + (textarea.closest('.edit-form') ? textarea.closest('.edit-form').id : 'create');
                originalContents.set(key, editor.getContent());
            });
        }
    });
}

// Initialize Facebook SDK
window.fbAsyncInit = function() {
    FB.init({
        appId: '1961698944618800',
        cookie: true,
        xfbml: true,
        version: 'v18.0'
    });
};

// Auto-submit form when filters change
document.addEventListener('DOMContentLoaded', function() {
    // Get the search form
    const searchForm = document.querySelector('.search-filters form');
    
    if (searchForm) {
        // Create loading indicator
        const loadingIndicator = document.createElement('span');
        loadingIndicator.className = 'auto-filter-loading';
        loadingIndicator.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Filtering...';
        searchForm.appendChild(loadingIndicator);
        
        // Add change event listeners to all form elements
        const formElements = searchForm.querySelectorAll('select, input[type="checkbox"]');
        
        formElements.forEach(element => {
            element.addEventListener('change', function() {
                // Show loading indicator
                loadingIndicator.classList.add('show');
                
                // Small delay to ensure the value is updated
                setTimeout(() => {
                    searchForm.submit();
                }, 100);
            });
        });
        
        // For text input, also trigger on input (as user types)
        const searchInput = searchForm.querySelector('input[type="text"]');
        if (searchInput) {
            let searchTimeout;
            searchInput.addEventListener('input', function() {
                // Show loading indicator
                loadingIndicator.classList.add('show');
                
                // Clear previous timeout
                clearTimeout(searchTimeout);
                // Set new timeout to submit after user stops typing for 500ms
                searchTimeout = setTimeout(() => {
                    searchForm.submit();
                }, 500);
            });
        }
    }
    
    // Initialize unsaved changes tracking
    initializeChangeTracking();
    
    // Initialize TinyMCE after a short delay to ensure DOM is ready
    setTimeout(initializeTinyMCE, 100);
});

function initializeChangeTracking() {
    // Store original content for create form (will be updated when TinyMCE initializes)
    const createTextarea = document.querySelector('.composer textarea[name="body"]');
    if (createTextarea) {
        originalContents.set('body_create', createTextarea.value);
    }
    
    // Add event listeners to regular textareas (comments)
    const commentTextareas = document.querySelectorAll('textarea[name="content"]');
    commentTextareas.forEach(textarea => {
        textarea.addEventListener('input', checkForChanges);
        textarea.addEventListener('paste', () => {
            setTimeout(checkForChanges, 10); // Small delay to ensure paste content is processed
        });
    });
    
    // Add beforeunload warning
    window.addEventListener('beforeunload', function(e) {
        if (hasUnsavedChanges) {
            e.preventDefault();
            e.returnValue = 'You have unsaved changes. Are you sure you want to leave?';
            return 'You have unsaved changes. Are you sure you want to leave?';
        }
    });
    
    // Reset change tracking when forms are submitted
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function() {
            // Save TinyMCE content before form submission
            tinymce.triggerSave();
            resetChangeTracking();
        });
    });
}
