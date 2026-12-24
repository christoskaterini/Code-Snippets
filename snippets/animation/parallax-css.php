<?php
// <Internal Doc Start>
/*
*
* @description: 
* @tags: 
* @group: parallax
* @name: parallax css
* @type: css
* @status: published
* @created_by: 
* @created_at: 
* @updated_at: 2025-01-10 12:45:22
* @is_valid: 
* @updated_by: 
* @priority: 10
* @run_at: wp_head
* @load_as_file: 
* @condition: {"status":"no","run_if":"assertive","items":[[]]}
*/
?>
<?php if (!defined("ABSPATH")) { return;} // <Internal Doc End> ?>
.parallax-image-container {
    position: relative;
    overflow: hidden;
    width: 100%;
    height: 100%; /* ή συγκεκριμένο ύψος */
}

.parallax-image {
    position: absolute;
    width: 100%;
    height: 120%; /* 120% για να καλύψει το parallax movement */
    object-fit: cover;
    top: -10%; /* Αρχική θέση λίγο πιο πάνω */
    left: 0;
    will-change: transform;
}