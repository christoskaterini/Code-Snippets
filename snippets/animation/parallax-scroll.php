<?php
// <Internal Doc Start>
/*
*
* @description: 
* @tags: 
* @group: parallax
* @name: parallax js
* @type: js
* @status: published
* @created_by: 
* @created_at: 
* @updated_at: 2025-01-10 12:45:24
* @is_valid: 
* @updated_by: 
* @priority: 10
* @run_at: wp_footer
* @load_as_file: 
* @condition: {"status":"no","run_if":"assertive","items":[[]]}
*/
?>
<?php if (!defined("ABSPATH")) { return;} // <Internal Doc End> ?>
document.addEventListener("DOMContentLoaded", function() {
    let ticking = false;
    const parallaxImages = document.querySelectorAll('.parallax-image');
    
    function updateParallax() {
        parallaxImages.forEach(image => {
            const speed = parseFloat(image.getAttribute('speed')) || 0.5;
            const rect = image.getBoundingClientRect();
            const parentRect = image.parentElement.getBoundingClientRect();
            const scrolled = window.scrollY;
            
            if (parentRect.top < window.innerHeight && parentRect.bottom > 0) {
                const scrollPosition = (parentRect.top - window.innerHeight) * speed;
                requestAnimationFrame(() => {
                    image.style.transform = `translateY(${scrollPosition}px)`;
                });
            }
        });
        ticking = false;
    }

    window.addEventListener('scroll', function() {
        if (!ticking) {
            requestAnimationFrame(updateParallax);
            ticking = true;
        }
    });
    
    // Initial position
    updateParallax();
});