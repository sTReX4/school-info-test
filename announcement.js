document.addEventListener('DOMContentLoaded', function() {
    // Search button click
    const searchBtn = document.querySelector('.btn.btn-primary');
    const searchInput = document.querySelector('.search-box');
    if (searchBtn && searchInput) {
        searchBtn.addEventListener('click', function() {
            const term = (searchInput.value || '').trim().toLowerCase();
            filterAnnouncements(term);
        });
        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const term = (searchInput.value || '').trim().toLowerCase();
                filterAnnouncements(term);
            }
        });
    }

    // Basic filter: hide cards that don't match title or excerpt
    function filterAnnouncements(term) {
        const cards = document.querySelectorAll('.announcement-card');
        cards.forEach(card => {
            const title = (card.querySelector('.card-title')?.textContent || '').toLowerCase();
            const excerpt = (card.querySelector('.card-excerpt')?.textContent || '').toLowerCase();
            const matches = term.length === 0 || title.includes(term) || excerpt.includes(term);
            card.style.display = matches ? '' : 'none';
        });
    }

    // Floating action button tooltip on keyboard focus
    const newPostBtn = document.querySelector('.new-post-btn');
    if (newPostBtn) {
        newPostBtn.addEventListener('keyup', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                // Placeholder action
                alert('New Announcement action');
            }
        });
    }
});


