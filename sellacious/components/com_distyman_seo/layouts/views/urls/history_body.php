<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

// No direct access
use Sellacious\SEO\SeoFactory;
use Sellacious\SEO\Sitemap\SitemapBuilder;

defined('_JEXEC') or die('Restricted access');

JHtml::_('bootstrap.framework');

$homeUrl = SitemapBuilder::getInstance()->getHomeUrl();

foreach ($this->items as $i => $item)
{
	?>
	<tr role="row">
		<td class="sef-url">
			<?php echo $homeUrl === $item->sef_url ? '<i class="fa fa-home"></i>' : ''; ?>
			<span data-clipboardjs="text" data-copy-text="<?php echo JUri::root() . ltrim($item->sef_url, '/'); ?>">
				<i class="fa fa-clipboard"></i>
			</span>
			<a target="_blank" href="<?php echo JUri::root(true) . $item->sef_url; ?>">
				<?php echo $item->sef_url ?>
			</a>
		</td>
		<td class="nowrap text-center">
			<?php if ($item->expired && $item->expired_at !== '0000-00-00 00:00:00'): ?>
			<span class="hasTooltip" title="<?php echo JHtml::_('date', $item->expired_at, 'l h:i A'); ?>">
				<?php echo JHtml::_('date', $item->expired_at, 'M d, Y'); ?>
			</span>
			<?php else: ?>
				<span class="light-text">&mdash;</span>
			<?php endif; ?>
		</td>
		<td class="nowrap text-right">
			<?php echo $item->id; ?>
		</td>
	</tr>
	<?php
}
