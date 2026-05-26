<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
/**
 * @var   string  $code      The product code to access
 * @var   string  $label     The label for the button
 * @var   string  $class     The button class attribute
 * @var   bool    $checkout  Whether this is a buy now action. False = Add to cart, True = Buy Now
 */
?>
<button type="button" class="btn-content-cart gtag-buynow <?php echo $class ?>"
        data-item="<?php echo $code ?>" <?php echo $checkout ? 'data-checkout="true"' : '' ?>><?php
	echo htmlspecialchars($label, ENT_COMPAT, 'UTF-8'); ?></button>
