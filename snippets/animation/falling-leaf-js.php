<?php
// <Internal Doc Start>
/*
*
* @description: data-fall-duration="6s"         (διάρκεια κίνησης)
data-fall-delay="0s"           (καθυστέρηση έναρξης)
data-timing="ease-in-out"      (τύπος κίνησης: linear, ease, ease-in, ease-out κλπ)
data-iterations="infinite"      (πόσες φορές: infinite ή αριθμός πχ "3")
data-start-y="-50px"           (σημείο εκκίνησης)
data-end-y="350px"             (σημείο τερματισμού)
data-move-x="100px"            (πλευρική κίνηση)
data-start-rotate="0deg"       (αρχική περιστροφή)
data-rotate-25="90deg"         (περιστροφή στο 25%)
data-rotate-50="180deg"        (περιστροφή στο 50%)
data-rotate-75="270deg"        (περιστροφή στο 75%)
data-end-rotate="360deg"       (τελική περιστροφή)
data-rotate-origin="center"    (σημείο περιστροφής: center, top, bottom κλπ)
data-max-opacity="1"           (μέγιστη διαφάνεια)
data-end-opacity="1"           (τελική διαφάνεια)
* @tags: 
* @group: animation
* @name: animation falling leaf to img
* @type: js
* @status: draft
* @created_by: 
* @created_at: 
* @updated_at: 2025-01-10 12:39:43
* @is_valid: 
* @updated_by: 
* @priority: 10
* @run_at: wp_footer
* @load_as_file: 
* @condition: {"status":"no","run_if":"assertive","items":[[]]}
*/
?>
<?php if (!defined("ABSPATH")) { return;} // <Internal Doc End> ?>
function initLeafElements() {
    const elements = document.querySelectorAll('.leaf-element');
    elements.forEach(element => {
        // Βασικές ρυθμίσεις κίνησης
        const duration = element.getAttribute('data-fall-duration') || '6s';
        const delay = element.getAttribute('data-fall-delay') || '0s';
        const timing = element.getAttribute('data-timing') || 'ease-in-out';
        const iterations = element.getAttribute('data-iterations') || 'infinite';
        
        // Θέση και κίνηση
        const startY = element.getAttribute('data-start-y') || '-50px';
        const endY = element.getAttribute('data-end-y') || '350px';
        const moveX = element.getAttribute('data-move-x') || '100px';
        
        // Περιστροφή
        const startRotate = element.getAttribute('data-start-rotate') || '0deg';
        const rotate25 = element.getAttribute('data-rotate-25') || '90deg';
        const rotate50 = element.getAttribute('data-rotate-50') || '180deg';
        const rotate75 = element.getAttribute('data-rotate-75') || '270deg';
        const endRotate = element.getAttribute('data-end-rotate') || '360deg';
        const rotateOrigin = element.getAttribute('data-rotate-origin') || 'center';
        
        // Διαφάνεια
        const maxOpacity = element.getAttribute('data-max-opacity') || '1';
        const endOpacity = element.getAttribute('data-end-opacity') || '1';
        
        // Εφαρμογή όλων των ρυθμίσεων
        element.style.setProperty('--fall-duration', duration);
        element.style.setProperty('--fall-delay', delay);
        element.style.setProperty('--timing-function', timing);
        element.style.setProperty('--iteration-count', iterations);
        element.style.setProperty('--start-y', startY);
        element.style.setProperty('--end-y', endY);
        element.style.setProperty('--move-x', moveX);
        element.style.setProperty('--start-rotate', startRotate);
        element.style.setProperty('--rotate-25', rotate25);
        element.style.setProperty('--rotate-50', rotate50);
        element.style.setProperty('--rotate-75', rotate75);
        element.style.setProperty('--end-rotate', endRotate);
        element.style.setProperty('--rotate-origin', rotateOrigin);
        element.style.setProperty('--max-opacity', maxOpacity);
        element.style.setProperty('--end-opacity', endOpacity);
    });
}

document.addEventListener('DOMContentLoaded', initLeafElements);