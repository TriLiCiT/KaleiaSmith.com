function filterVideos(category) {
    // 1. Find all video container items
    const items = document.querySelectorAll('.video-item');
    
    // 2. Loop through every element to show, hide, or pause them
    items.forEach(item => {
       const itemCategory = item.getAttribute('data-category');
       // Select all videos within this container item just in case
       const videoElements = item.querySelectorAll('video');
       
       if (itemCategory === category) {
          item.style.display = 'block'; // Show matching category
       } else {
          item.style.display = 'none';  // Hide mismatching category
          
          // SAFETY: If a hidden video block contains playing videos, pause all of them instantly
          if (videoElements.length > 0) {
              videoElements.forEach(video => {
                  video.pause();
              });
          }
       }
    });
 
    // 3. Move the highlighted 'active' button layout tag
    const buttons = document.querySelectorAll('.filter-btn');
    buttons.forEach(btn => btn.classList.remove('active'));
    
    if (window.event && window.event.currentTarget) {
        window.event.currentTarget.classList.add('active');
    }
}