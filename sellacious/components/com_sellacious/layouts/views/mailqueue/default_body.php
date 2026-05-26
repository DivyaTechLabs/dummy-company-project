<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

use Sellacious\Config\ConfigHelper;
use Sellacious\Media\Attachment;

/** @var  SellaciousViewMailQueue $this */
$config = ConfigHelper::getInstance('com_sellacious');

$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));

$show_product_detail = $config->get('product_detail_page', 0);

JHtml::_('jquery.framework');

JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/view.mailqueue.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/view.mailqueue.js', array('version' => S_VERSION_CORE, 'relative' => true));

JTable::getInstance('MailQueue', 'SellaciousTable');
foreach ($this->items as $i => $item)
{
	/** @var Attachment[] $attachments */
	$attachments = $item->attachments;
	?>
	<tr role="row">
		<td class="nowrap center hidden-phone">
			<label>
				<input type="checkbox" name="cid[]" id="cb<?php echo $i ?>"
					   class="checkbox style-0" value="<?php echo $item->id ?>" onclick="Joomla.isChecked(this.checked);"/>
				<span></span>
			</label>
		</td>
		<td class="nowrap">
			<?php echo $this->escape($item->context); ?>
		</td>
		<td class="message-subject">
			<i class="fa fa-search-plus btn-modal"></i>
			<div class="mail-content"><?php echo ($show_product_detail == 0) ? str_replace('<i class="fa fa-external-link" aria-hidden="true"></i>', '', $item->body) : $item->body ?></div>

			<?php if ($attachments): ?>
				<?php if (count($item->attachments) == 1):
					$attachment = $attachments[0]; ?>
					<a class="mail-attachment hasTooltip"
					   download href="<?php echo JUri::root() . $attachment->getPath(false); ?>"
					   title="<?php echo $attachment->getName(); ?>">
						<i class="<?php echo $this->getIconForMime($attachment->getMime()); ?>"></i>
					</a>
				<?php else:
					$mimeTypes = $this->getAttachmentTypes($attachments); ?>
				<div class="mail-attachments">
					<a class="mail-attachment hasTooltip dropdown-toggle" data-toggle="dropdown" href="#"
					   title="<?php echo JText::_('COM_SELLACIOUS_MAILQUEUE_ATTACHMENT_TOOLTIP'); ?>">
						<i class="<?php echo count($mimeTypes) == 1 ? $this->getIconForMime($mimeTypes[0]) : 'fa fa-paperclip'; ?>"></i>
					</a>
					<ul class="dropdown-menu">
						<?php foreach ($attachments as $attachment): ?>
							<li>
								<a class="mail-attachment" download href="<?php echo JUri::root() . $attachment->getPath(false); ?>">
									<i class="<?php echo $this->getIconForMime($attachment->getMime()); ?>"></i>
									<?php echo $attachment->getName(); ?>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
				<?php endif; ?>
			<?php endif; ?>
			<span class="hasTooltip subject-title" title="<?php echo $this->escape($item->subject); ?>"><?php echo $this->escape($item->subject); ?></span>
		</td>
		<td class="nowrap center" style="width: 220px;">
			<?php
			$r = array();

			foreach ($item->recipients as $rc)
			{
				if (is_string($rc))
				{
					$r[] = $rc;
				}
				elseif (is_array($rc))
				{
					$fmt = '';

					if (isset($rc[2]) && strlen($rc[2]))
					{
						$fmt .= ucfirst($rc[2]) . ': ';
					}

					if (isset($rc[1]) && strlen($rc[1]))
					{
						$fmt .= $rc[1] . ' &lt;' . $rc[0] . '&gt;';
					}
					else
					{
						$fmt .= $rc[0];
					}

					$r[] = $fmt;
				}
			}

			echo implode('<br/>', (array) $r);
			?>
		</td>
		<td class="nowrap center">
			<?php echo JText::plural('COM_SELLACIOUS_MAILQUEUE_FILTER_STATE_N', $item->state); ?>
		</td>
		<td class="nowrap center">
			<?php echo JHtml::_('date', $item->created, 'M d, Y h:i A'); ?>
		</td>
		<td class="nowrap center">
			<?php echo $item->sent_date ? JHtml::_('date', $item->sent_date, 'M d, Y h:i A') : '-'; ?>
		</td>
		<td class="nowrap center">
			<?php if ($item->retries > 0): ?>
				<label class="label label-danger"><?php echo intval($item->retries); ?></label>
			<?php endif; ?>

			<?php if ($item->state == SellaciousTableMailQueue::STATE_SENT): ?>
				<button type="button" onclick="listItemTask2('<?php echo $i ?>', 'mailqueue.resend', 'cb', this.form)" class="hasTooltip btn btn-xs btn-success" title="<?php echo JText::sprintf('COM_SELLACOIUS_MAILQUEUE_RESEND_SUCCESSFUL');?>"><i class="fas fa-paper-plane"></i></button>
			<?php elseif ($item->state == SellaciousTableMailQueue::STATE_IGNORED):?>
				<button type="button" onclick="listItemTask2('<?php echo $i ?>', 'mailqueue.resend', 'cb', this.form)" class="hasTooltip btn btn-xs btn-success" title="<?php echo JText::sprintf('COM_SELLACOIUS_MAILQUEUE_RETRY_FAILED');?>"><i class="fas fa-redo-alt"></i></button>
			<?php endif; ?>
		</td>
		<td class="nowrap">
			<?php echo $this->escape($item->response); ?>
		</td>
		<td class="center hidden-phone">
			<?php echo (int) $item->id; ?>
		</td>
	</tr>
<?php
}
