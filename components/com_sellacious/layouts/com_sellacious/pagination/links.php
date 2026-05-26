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

JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('version' => S_VERSION_CORE, 'relative' => true));

/**
 * Layout variables
 * -----------------
 * @var   \Joomla\CMS\Pagination\Pagination $pagination Pagination object.
 */
?>
<div class="ctech-text-center" id="pagination-footer-block">
	<div class="pagination-footer ctech-row">
		<div class="ctech-col-md-12 ctech-col-sm-6 center-xs">
			<div class="ctech-pagination sell-pagination">
				<?php echo $pagination->getPaginationLinks('joomla.pagination.links', ['showLimitBox' => false]); ?>
			</div>
		</div>
		<div class="ctech-col-md-12 ctech-col-sm-6 center-xs">
			<div class="pagecounter"><?php echo $pagination->getResultsCounter(); ?></div>
		</div>
	</div>
</div>
