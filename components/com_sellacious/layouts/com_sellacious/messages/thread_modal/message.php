<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
use Sellacious\Media\File\MediaFileHelper;
use Sellacious\Media\Image\ImageHelper;
use Sellacious\Media\Image\ResizeImage;
use Sellacious\Media\MediaHelper;

defined('_JEXEC') or die;

/** @var  stdClass $displayData */
$me      = JFactory::getUser();
$helper  = SellaciousHelper::getInstance();
$message = $displayData['message'];

$owner      = $message->sender > 0 ? $message->sender : 0;
$owner      = $message->created_by == $owner ? $owner : $message->created_by;
$ownerName  = JFactory::getUser($owner)->get('name');
$attachment = MediaFileHelper::getFile('messages', $message->id, 'attachments');
?>
<div class="message-bubble <?php echo $me->id == $message->created_by ? 'ctech-bg-me my-message ctech-float-right' : 'ctech-bg-them'; ?>">
	<div class="message-body">
		<?php echo nl2br($message->body, false); ?>
		<?php if ($attachment):
			if (MediaHelper::isImage($attachment->getPath(true))):
				$attachment = ImageHelper::getImage('messages', $message->id, 'attachments');
				$attachUrl = $attachment->getResized(50, 50, 100, ResizeImage::RESIZE_EXACT_HEIGHT)->getUrl();
			?>
				<a href="<?php echo $attachment->getUrl(); ?>" target="_blank">
					<img src="<?php echo $attachUrl; ?>" />
				</a>
			<?php else: ?>
				<a href="<?php echo $attachment->getUrl(); ?>" target="_blank">
					<i class="fa fa-file"></i>
					<?php echo $attachment->getName(); ?>
				</a>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</div>
<div class="ctech-clearfix"></div>
<div class="message-data <?php echo $me->id == $message->created_by ? 'ctech-text-right' : ''; ?>">
	<span class="message-data-name">
		<?php echo $ownerName; ?>
	</span>
	<span class="message-data-time ctech-text-secondary"><?php echo $helper->core->relativeDateTime($message->date_sent); ?></span>
</div>
