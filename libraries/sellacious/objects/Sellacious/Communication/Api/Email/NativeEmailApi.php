<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
namespace Sellacious\Communication\Api\Email;

defined('_JEXEC') or die;

use Exception;
use JFactory;
use JText;
use Sellacious\Communication\Api\AbstractCommunicationApi;
use Sellacious\Communication\Credentials\CredentialsManager;
use Sellacious\Communication\Message\AbstractMessage;

/**
 * Email message API for email via joomla mailer
 *
 * @since   2.5.2
 */
class NativeEmailApi extends AbstractCommunicationApi
{
	/**
	 * Performs the mechanism to send the message
	 *
	 * @param   AbstractMessage  $message  The message body
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.2
	 */
	public function send($message)
	{
		$mailer = JFactory::getMailer();
		$config = JFactory::getConfig();

		$subject = $message->get('subject') ?: JText::_('COM_SELLACIOUS_COMMUNICATION_EMAIL_NO_SUBJECT');
		$sender  = $message->get('sender');
		$type    = $config->get('mailer');

		$credential = CredentialsManager::getCredential($type);

		if ($credential)
		{
			$credential->attachTo($mailer);
		}
		else
		{
			$mailer->setFrom($sender[0], $sender[1]);
		}

		$mailer->setSubject($subject);
		$mailer->setBody($message->get('body'));
		$mailer->isHtml(true);

		foreach ($message->get('recipients') as list($e, $n, $t))
		{
			switch ($t)
			{
				case 'cc':
					$mailer->addCc($e, $n);
					break;
				case 'bcc':
					$mailer->addBcc($e, $n);
					break;
				default:
					$mailer->addRecipient($e, $n);
			}
		}

		foreach ($message->get('replyTo') as $rTo)
		{
			$mailer->addReplyTo($rTo[0], $rTo[1]);
		}

		foreach ($message->get('attachments') as $att)
		{
			$mailer->addAttachment($att->getPath(true), $att->getName(), $att->getEncoding(), $att->getMime(), $att->getDisposition());
		}

		$sent = $mailer->Send();

		if ($sent !== true)
		{
			throw new Exception($mailer->ErrorInfo);
		}

		return true;
	}
}
