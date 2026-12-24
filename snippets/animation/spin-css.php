<?php
// <Internal Doc Start>
/*
*
* @description: 
* @tags: 
* @group: animation
* @name: spin
* @type: css
* @status: published
* @created_by: 
* @created_at: 
* @updated_at: 2024-11-25 15:49:37
* @is_valid: 
* @updated_by: 
* @priority: 10
* @run_at: wp_head
* @load_as_file: 
* @condition: {"status":"no","run_if":"assertive","items":[[]]}
*/
?>
<?php if (!defined("ABSPATH")) { return;} // <Internal Doc End> ?>
.spin {
 animation: rotate 10s linear infinite;
}

@keyframes rotate {
 from {
 transform: rotate(0deg);
 }
 to {
 transform: rotate(360deg);
 }
}