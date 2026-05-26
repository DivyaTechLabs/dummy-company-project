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
use Sellacious\SEO\Google\GoogleSearchConsole;

defined('_JEXEC') or die('Restricted access');

JHtml::_('behavior.framework');
JHtml::_('jquery.framework');
JHtml::_('bootstrap.framework');

foreach ($this->items as $i => $item)
{
	?>
	<tr role="row">
		<td class="nowrap">
			<span data-clipboardjs="text" data-copy-text="<?php echo JUri::root() . 'sitemaps/files/' . $item->filename ?>">
				<i class="fa fa-clipboard"></i>
			</span>
			<a target="_blank" href="<?php echo JUri::root(true) . '/sitemaps/files/' . $item->filename ?>">
				<?php echo $item->filename ?>
			</a>
		</td>
		<td class="nowrap">
			<?php
				$taxonomies = json_decode($item->taxonomies, true);

				echo is_array($taxonomies) && count($taxonomies) > 0 ? ucwords(str_replace('_', ' ', implode(', ', $taxonomies))) : '-';
			?>
		</td>
		<td class="nowrap">
			<?php if ($item->frequencies): ?>
				<span class="hasTooltip" title="<?php echo implode('<br/>', $item->frequency_tooltips); ?>">
					<?php echo implode(', ', array_unique($item->frequencies)); ?>
				</span>
			<?php else: ?>
				-
			<?php endif; ?>
		</td>
		<td class="nowrap">
			<?php if ($item->priorities): ?>
				<span class="hasTooltip" title="<?php echo implode('<br/>', $item->priority_tooltips); ?>">
					<?php echo implode(', ', array_unique($item->priorities)); ?>
				</span>
			<?php else: ?>
				-
			<?php endif; ?>
		</td>
		<td class="center nowrap">
			<?php echo $item->urls_count ?>
		</td>
		<?php if ($item->submitted_status != GoogleSearchConsole::SUBMIT_PENDING): ?>
			<td class="center nowrap">
				<?php
				if ($item->submitted_status == GoogleSearchConsole::SUBMIT_FAILED)
				{
					echo JText::_('COM_DISTYMAN_SEO_SITEMAPS_SUBMISSION_FAILED');
				}
				else
				{
					echo JText::_('COM_DISTYMAN_SEO_SITEMAPS_SUBMISSION_SUCCESS');
				}
				?>
			</td>
			<td class="center nowrap">
				<?php $time = JHtml::_('date', $item->submitted_at, 'h:i A'); ?>
				<span class="hasTooltip" title="<?php echo $time ?>"><?php echo JHtml::_('date', $item->submitted_at, 'M d, Y'); ?></span>
			</td>
			<td class="center nowrap">
				<?php
					if ($item->submitted_status == GoogleSearchConsole::SUBMIT_SUCCESS):
						if (empty($item->errors)):
							if ($item->status == GoogleSearchConsole::VALIDATE_PENDING):
								echo JText::_('COM_DISTYMAN_SEO_SITEMAPS_VALIDATION_NOT_VALIDATED');
							else:
								echo JText::_('COM_DISTYMAN_SEO_SITEMAPS_VALIDATION_SUCCESS');
							endif;
						else:
							echo JText::sprintf('COM_DISTYMAN_SEO_SITEMAPS_VALIDATION_FAILED', $item->errors);
						endif;
					else:
						echo '-';
					endif;
				?>
			</td>
		<?php else: ?>
			<td class="center nowrap">
				<?php echo JText::_('COM_DISTYMAN_SEO_SITEMAPS_SUBMISSION_NOT_SUBMITTED'); ?>
			</td>
			<td class="center nowrap">
				<?php echo '-'; ?>
			</td>
			<td class="center nowrap">
				<?php echo '-'; ?>
			</td>
		<?php endif; ?>
		<td class="center nowrap">
			<?php echo JHtml::_('number.bytes', $item->filesize); ?>
		</td>
		<td class="nowrap">
			<?php $time = JHtml::_('date', $item->modified_at, 'h:i A'); ?>
			<span class="hasTooltip" title="<?php echo $time ?>"><?php echo JHtml::_('date', $item->modified_at, 'M d, Y'); ?></span>
		</td>
		<td class="center nowrap">
			<a download href="<?php echo JUri::root(true) . '/sitemaps/files/' . $item->filename ?>"><i class="fa fa-download"></i></a>
		</td>
	</tr>
	<?php
}
