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
defined('_JEXEC') or die;

use Sellacious\User\UserHelper;

$helper = SellaciousHelper::getInstance();

/** @var  stdClass  $displayData */
$me         = JFactory::getUser();
$introtext  = isset($displayData->introtext) ? $displayData->introtext : '';
$sender     = $displayData->sender;
$recipient  = $displayData->recipient;
$recipients = array_merge(array($recipient), UserHelper::getSuperUsers());
$context    = $displayData->context;
$ref_id     = $displayData->ref_id ?: 0;
$allowSend  = isset($displayData->allow_send) ? (bool) $displayData->allow_send : true;
$form       = JForm::getInstance('com_sellacious.message.attachment', 'message_attachment', array('control' => 'jform'));
$fieldset   = $form->getFieldset('message');
$message    = $helper->message->getMessage($sender, $recipient, $context, $ref_id, array('recipients' => $recipients));
$thread     = $message->thread;

$lastMsgId  = 0;
$firstMsgId = 0;

if (!empty($thread))
{
	$lastMsg    = end($thread);
	$lastMsgId  = $lastMsg->id;
	$firstMsg   = reset($thread);
	$firstMsgId = $firstMsg->id;
}
?>
<div class="message-introtext"><?php echo $introtext; ?></div>
<div class="message-thread">
	<div class="message-history message-history-<?php echo $ref_id ?>"
	     data-thread-id="<?php echo $message->id ?>"
	     data-context="<?php echo $context; ?>"
	     data-ref-id="<?php echo $ref_id; ?>"
	     data-last-message-id="<?php echo $lastMsgId ?>"
	     data-first-message-id="<?php echo $firstMsgId ?>"
	>
		<ul>
			<li class="ctech-clearfix loading-messages ctech-text-center" style="display:none;">
				<i class="fa fa-spinner fa-spin"></i>
			</li>
			<li class="ctech-clearfix no-more-messages ctech-text-center" style="display:none;">
				<?php echo JText::_('COM_SELLACIOUS_MESSAGE_NO_MORE_MESSAGES'); ?>
			</li>
			<?php echo JLayoutHelper::render('com_sellacious.messages.thread_modal.thread', array('thread' => $thread));?>
		</ul>
	</div>
	<?php if ($allowSend): ?>
	<div class="message clearfix">
		<form action="" method="post" name="messageForm<?php echo $ref_id ?>" id="messageForm<?php echo $ref_id ?>" enctype="multipart/form-data">
			<textarea name="jform[body]" id="message-to-send-<?php echo $ref_id ?>" placeholder="<?php echo JText::_('COM_SELLACIOUS_MESSAGE_TYPE_CHAT'); ?>" rows="3"></textarea>
			<div>
				<div class="ctech-float-left">
					<?php foreach ($fieldset as $field): ?>
						<?php echo $field->input; ?>
					<?php endforeach; ?>
				</div>
				<button type="button" class="ctech-float-right ctech-btn ctech-btn-primary btn-send-<?php echo $ref_id ?>"><?php echo JText::_('COM_SELLACIOUS_MESSAGE_SEND_TITLE')?> </button>
				<div class="ctech-clearfix"></div>
			</div>
			<div class="ctech-clearfix"></div>
			<input type="hidden" name="jform[sender]" value="<?php echo $sender; ?>">
			<input type="hidden" name="jform[recipient]" value="<?php echo $recipient; ?>">
			<input type="hidden" name="jform[parent_id]" value="<?php echo $message->id; ?>">
			<input type="hidden" name="jform[context]" value="<?php echo isset($message->context) ? $message->context : ''; ?>">
			<input type="hidden" name="jform[ref_id]" value="<?php echo isset($message->ref_id) ? $message->ref_id : ''; ?>">
			<input type="hidden" name="message_template" value="com_sellacious.messages.thread_modal.message">
			<input type="hidden" name="option" value="com_sellacious">
			<input type="hidden" name="format" value="json">
			<input type="hidden" name="task" value="messages.sendMessageAjax">
			<input type="hidden" name="<?php echo JSession::getFormToken() ?>" value="1"/>
		</form>
	</div>
	<?php endif; ?>
</div>
