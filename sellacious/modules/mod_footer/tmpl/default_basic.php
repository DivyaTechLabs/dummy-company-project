<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Sellacious\Config\ConfigHelper;

/**
 * @var  Registry  $license
 * @var  bool      $showCopyright
 * @var  string    $copyright
 * @var  bool      $canConnect
 * @var  bool      $devModeOn
 * @var  bool      $proxyDisabled
 * @var  string    $proxyLastRefreshedAt
 * @var  string    $devModeLastRefreshedAt
 */

$helper = SellaciousHelper::getInstance();
$config = ConfigHelper::getInstance('com_sellacious');
?>
<div class="page-footer">
	<div class="row">
		<div class="col-xs-12 col-sm-9">
			<?php if ($config->get('show_license_to', 1) || !$helper->access->isSubscribed()) : ?>
				<?php if (!$license->get('name') || !$license->get('sitekey')): ?>

					<i class="fa fa-warning txt-color-white"></i>
					<span class="txt-color-yellow"> &nbsp;<?php echo JText::_('MOD_FOOTER_LICENSED_NOT_REGISTERED') ?></span>

				<?php else: ?>

					<span class="txt-color-white"><?php echo JText::_('MOD_FOOTER_LICENSED_TO_LABEL') ?>:
						<?php echo $license->get('name') ?></span>

					<?php if (!$license->get('active')): ?>

						&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
						<i class="fa fa-warning txt-color-white"></i>
						<span class="txt-color-yellow"> &nbsp;<?php echo JText::_('MOD_FOOTER_LICENSED_NOT_ACTIVATED') ?></span>

					<?php endif; ?>

				<?php endif; ?>
			<?php endif; ?>

			<?php if ($showCopyright && $helper->access->isSubscribed()): ?>
				<span style="white-space: nowrap; padding-left: 10px;" class="txt-color-white">
					<?php echo $copyright ?>
				</span>
			<?php endif; ?>

		</div>
		<div class="col-xs-12 col-sm-3">
			<div class="page-end">
				<?php if ($config->get('show_rate_us', 1) || !$helper->access->isSubscribed()) : ?>
					<a href="https://extensions.joomla.org/write-review/review/add?extension_id=11448"
					   target="_blank" title="More info"><i class="fa fa-star"></i><?php echo JText::_('TPL_SELLACIOUS_RATE_US_ON_JED'); ?>  </a>
				<?php endif; ?>
				<?php if ($config->get('show_sellacious_version', 1) || !$helper->access->isSubscribed()) : ?>
					<span class="app-version-footer">v<?php echo S_VERSION_CORE ?></span>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>
