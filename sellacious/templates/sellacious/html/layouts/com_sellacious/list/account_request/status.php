<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

// No direct access
defined('_JEXEC') or die;

extract($displayData);

/**
 * Layout variables
 * -----------------
 * @var   int $status Status value of account request record.
 */
switch ($status)
{
	case 1:
		?>
		<i style="color: #219221;" class="fa fa-check-circle"></i>
		<?php echo JText::_('COM_SELLACIOUS_FBP_ACCOUNT_REQUEST_STATUS_APPROVED'); ?>
		<?php
		break;
	case 0:
		?>
		<i style="color: #dc3545;" class="fa fa-times-circle"></i>
		<?php echo JText::_('COM_SELLACIOUS_FBP_ACCOUNT_REQUEST_STATUS_REJECTED'); ?>
		<?php
		break;
	case -1:
	default:
		?>
		<i style="color: #c79121;" class="fa fa-warning"></i>
		<?php echo JText::_('COM_SELLACIOUS_FBP_ACCOUNT_REQUEST_STATUS_PENDING'); ?>
		<?php
		break;
}
