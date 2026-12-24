<?php
// <Internal Doc Start>
/*
*
* @description: 
* @tags: 
* @group: woocommerce
* @name: Live search alternative for woo products filter element
* @type: js
* @status: published
* @created_by: 1
* @created_at: 2026-07-13 10:06:55
* @updated_at: 2026-07-13 12:33:56
* @is_valid: 1
* @updated_by: 1
* @priority: 10
* @run_at: wp_footer
* @load_as_file: 
* @load_in_block_editor: 
* @condition: {"status":"no","run_if":"assertive","items":[[]]}
*/
?>
<?php if (!defined("ABSPATH")) { return;} // <Internal Doc End> ?>
document.addEventListener('DOMContentLoaded', function() {
  // Check if URL has filter params (indicates a filter was applied)
  if (window.location.search.includes('b_product') || 
      window.location.search.includes('b_search') ||
      window.location.search.includes('orderby') ||
      window.location.search.includes('min_price') ||
      window.location.search.includes('max_price')) {
    
    // Scroll to the products section
    const productsSection = document.querySelector('#brxe-olfaca') || 
                           document.querySelector('.brxe-products') ||
                           document.querySelector('.woocommerce-products-header');
    
    if (productsSection) {
      // Small delay to let page settle
      setTimeout(function() {
        productsSection.scrollIntoView({ behavior: 'auto', block: 'start' });
      }, 100);
    }
  }
});