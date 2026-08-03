function filterGallery(category) {
    // 1. Find all photo items in the grid
    const items = document.querySelectorAll('.gallery-item');
    
    // 2. Hide everything that doesn't match the clicked category
    items.forEach(item => {
       const itemCategory = item.getAttribute('data-category');
       
       if (itemCategory === category) {
          item.style.display = 'block'; // Show matching category
       } else {
          item.style.display = 'none';  // Hide everything else
       }
    });
 
    // 3. Move the highlighted 'active' state to the clicked button
    const buttons = document.querySelectorAll('.filter-btn');
    buttons.forEach(btn => btn.classList.remove('active'));
    
    if (window.event && window.event.currentTarget) {
        window.event.currentTarget.classList.add('active');
    }
}