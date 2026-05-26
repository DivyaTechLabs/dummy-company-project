<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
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
			<span data-clipboardjs="text" data-copy-text="<?php echo JUri::root() . ltrim($item->sef_url, '/'); ?>">
				<i class="fa fa-clipboard"></i>
			</span>
			<a target="_blank" href="<?php echo JUri::root(true) . $item->sef_url; ?>">
				<?php echo $item->sef_url ?>
			</a>
			<?php echo $homeUrl === $item->sef_url ? '<i class="fa fa-home"></i>' : ''; ?>
			<?php if ($item->versions > 1): ?>
				<span data-drawer-url="<?php echo JRoute::_('index.php?option=com_distyman_seo&view=urls&layout=history&tmpl=component&url_id=' . $item->id) ?>"
					  class="pull-right cursor-pointer txt-color-redLight">
					<i class="fa fa-history"></i> <?php echo ($item->versions - 1) ?>
				</span>
			<?php endif; ?>
		</td>
		<td class="nowrap center">
			<?php
			$indexer = SeoFactory::getIndexer($item->context);

			echo $indexer ? $indexer->getLabel() : $item->context;
			?>
		</td>
		<td class="nowrap center">
			<?php if ($item->expired): ?>
				<i class="fa fa-minus-circle hasTooltip text-warning" title="<?php echo JText::_('COM_DISTYMAN_SEO_URLS_EXPIRED') ?>"></i>
			<?php elseif ($item->filename): ?>
			<a target="_blank" href="<?php echo JUri::root(true) . '/sitemaps/files/' . $item->filename ?>">
				<?php echo $item->filename; ?>
			</a>
			<?php else: ?>
				<span class="light-text">&mdash;</span>
			<?php endif; ?>
		</td>
		<td class="nowrap center">
			<?php if ($item->expired): ?>
				<i class="fa fa-minus-circle hasTooltip text-warning" title="<?php echo JText::_('COM_DISTYMAN_SEO_URLS_EXPIRED') ?>"></i>
			<?php elseif ($item->noindex): ?>
				<i class="fa fa-times hasTooltip text-danger" title="<?php echo JText::_('COM_DISTYMAN_SEO_URLS_INDEXABILITY_NON_INDEXABLE') ?>"></i>
			<?php else: ?>
				<i class="fa fa-check hasTooltip text-success" title="<?php echo JText::_('COM_DISTYMAN_SEO_URLS_INDEXABILITY_INDEXABLE') ?>"></i>
			<?php endif; ?>
		</td>
		<td class="nowrap center">
			<?php if ($item->expired): ?>
				<i class="fa fa-minus-circle hasTooltip text-warning" title="<?php echo JText::_('COM_DISTYMAN_SEO_URLS_EXPIRED') ?>"></i>
			<?php elseif ($item->noindex): ?>
				<i class="fa fa-times hasTooltip text-danger" title="<?php echo JText::_('COM_DISTYMAN_SEO_URLS_CANONICAL_NON_SELF_CANONICAL') ?>"></i>
			<?php else: ?>
				<i class="fa fa-check hasTooltip text-success" title="<?php echo JText::_('COM_DISTYMAN_SEO_URLS_CANONICAL_SELF_CANONICAL') ?>"></i>
			<?php endif; ?>
		</td>
		<td class="nowrap center">
			<?php if ($item->paginated): ?>
				<i class="fa fa-check hasTooltip text-success" title="<?php echo JText::_('COM_DISTYMAN_SEO_URLS_PAGINATED') ?>"></i>
			<?php else: ?>
				<i class="fa fa-times hasTooltip text-danger" title="<?php echo JText::_('COM_DISTYMAN_SEO_URLS_NON_PAGINATED') ?>"></i>
			<?php endif; ?>
		</td>
		<td class="nowrap center">
			<span class="hasTooltip" title="<?php echo JHtml::_('date', $item->updated_at, 'l h:i A'); ?>">
				<?php echo JHtml::_('date', $item->updated_at, 'M d, Y'); ?>
			</span>
		</td>
		<td class="nowrap center">
			<span class="hasTooltip" title="<?php echo JHtml::_('date', $item->created_at, 'l h:i A'); ?>">
				<?php echo JHtml::_('date', $item->created_at, 'M d, Y'); ?>
			</span>
		</td>
		<td class="nowrap center">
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
