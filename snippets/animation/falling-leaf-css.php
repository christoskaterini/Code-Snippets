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
* @tags: animation
* @group: animation
* @name: animation falling leaf to img
* @type: css
* @status: draft
* @created_by: 
* @created_at: 
* @updated_at: 2025-01-10 12:39:41
* @is_valid: 
* @updated_by: 
* @priority: 10
* @run_at: wp_head
* @load_as_file: 
* @condition: {"status":"no","run_if":"assertive","items":[[]]}
*/
?>
<?php if (!defined("ABSPATH")) { return;} // <Internal Doc End> ?>
.leaf-container {
  position: relative;
  overflow: hidden;
}

.leaf-element {
  position: absolute;
  background-size: contain;
  background-repeat: no-repeat;
  opacity: 0;
  top: var(--start-y, -50px);
  /* Προσθήκη transform-origin για καλύτερο έλεγχο της περιστροφής */
  transform-origin: var(--rotate-origin, center);
}

@keyframes falling {
  0% {
    top: var(--start-y, -50px);
    opacity: 0;
    transform: rotate(var(--start-rotate, 0deg));
  }
  10% {
    opacity: var(--max-opacity, 1);
  }
  25% {
    transform: translateX(var(--move-x, 100px)) 
               rotate(var(--rotate-25, 90deg));
  }
  50% {
    transform: translateX(calc(var(--move-x, 100px) * -1)) 
               rotate(var(--rotate-50, 180deg));
  }
  75% {
    transform: translateX(calc(var(--move-x, 100px) * 0.5)) 
               rotate(var(--rotate-75, 270deg));
  }
  90% {
    opacity: var(--max-opacity, 1);
  }
  100% {
    top: var(--end-y, 350px);
    opacity: var(--end-opacity, 1);
    transform: translateX(calc(var(--move-x, 100px) * -0.25)) 
               rotate(var(--end-rotate, 360deg));
  }
}

.leaf-animation {
  animation: falling var(--fall-duration, 6s) 
             var(--timing-function, ease-in-out) 
             var(--iteration-count, infinite);
  animation-delay: var(--fall-delay, 0s);
}