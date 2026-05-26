<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

defined('_JEXEC') or die;
?>
<div class="ctech-wrapper request-modal">
	<a class="btn request-ctechmodal-close" data-dismiss="ctech-modal"><i class="fa fa-times"></i></a>
	<div class="text-center request-completed-title">
		<h2><?php echo JText::_('COM_SELLACIOUS_FBP_ACCOUNT_REQUEST_THANK_YOU_MSG') ?></h2><br>
		<a class="ctech-btn ctech-btn-primary ctech-btn-lg strong no-underline strong"
		   data-dismiss="ctech-modal"
		   href="javascript:void;">
			<?php echo JText::_('COM_SELLACIOUS_FBP_ACCOUNT_REQUEST_CONTINUE') ?></a>
	</div>
</div>
