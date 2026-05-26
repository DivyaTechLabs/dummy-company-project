<?php
/**
* @version     2.6.2
* @package     sellacious
*
* @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
* @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
* @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
*/
namespace Sellacious\Communication\Queue;

// no direct access.
defined('_JEXEC') or die;

use Exception;
use JFactory;
use JLog;
use JTable;
use JText;
use Sellacious\Communication\CommunicationHelper;
use SellaciousTableMailQueue as QueueTable;

class MessageQueue
{
	/**
	 * The lock token
	 *
	 * @var  string|null
	 *
	 * @since   2.4.0
	 */
	protected ?string $token;

	/**
	 * The message footers
	 *
	 * @var  string[]
	 *
	 * @since   2.4.0
	 */
	protected array $footers;

	/**
	 * Method to lock the communication queue in a batch
	 *
	 * @param   int  $limit
	 *
	 * @return  string  The lock token if locked, null if lock failed
	 *
	 * @since   2.4.0
	 */
	public function lock($limit = 10)
	{
		JTable::getInstance('MailQueue', 'SellaciousTable');

		$db    = JFactory::getDbo();
		$now   = JFactory::getDate()->toUnix();
		$query = $db->getQuery(true);
		$token = uniqid();

		// Attempt lock using an atomic query to check and update atomically
		$query->update('#__sellacious_mailqueue')
			->set('lock_token = ' . $db->q($token))
			->set('lock_time = ' . $now)
			->where(sprintf('(state = %d OR state = %d)', QueueTable::STATE_QUEUED, QueueTable::STATE_FORCE_RETRY));

		// Lock only if unlocked or lock expired (120 sec.)
		$query->where("(lock_token = '' OR lock_time + 120 < $now)");

		$db->setQuery($query, 0, $limit)->execute();

		// Check whether the lock was acquired
		$locked = $db->getAffectedRows();

		$this->token = $locked ? $token : null;

		return $this->token;
	}

	/**
	 * Method to prepare the messages in queue for sending
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function send()
	{
		if (!$this->token)
		{
			throw new Exception(JText::_('COM_SELLACIOUS_COMMUNICATION_QUEUE_BATCH_NOT_LOCKED'));
		}

		JTable::getInstance('MailQueue', 'SellaciousTable');

		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		// Get records locked by current thread
		$query->select('id, type')
			->from('#__sellacious_mailqueue')
			->where(sprintf('(state = %d OR state = %d)', QueueTable::STATE_QUEUED, QueueTable::STATE_FORCE_RETRY))
			->where('lock_token =' . $db->quote($this->token));

		$iterator = $db->setQuery($query)->getIterator();

		if ($iterator->count())
		{
			foreach ($iterator as $item)
			{
				try
				{
					$message = CommunicationHelper::getHandler($item->type);
					$footer  = $this->getFooter($item->type);

					if ($footer)
					{
						$message->setBody($message->get('body') . $footer);
					}

					$message->loadFromQueue($item->id);

					if ($message->isQueued() || $message->getRetries() < 5)
					{
						$message->send(5, true);
					}
					else
					{
						$message->send($message->getRetries() + 1, true);
					}
				}
				catch (Exception $e)
				{
					JLog::add('Message failed: ' . $e->getMessage(), JLog::INFO);
				}
			}
		}
	}

	/**
	 * Method to set additional footer for messages in the queue based on the message handler
	 *
	 * @param   string  $type
	 * @param   string  $content
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function setFooter($type, $content)
	{
		$this->footers[$type] = $content;
	}

	/**
	 * Method to get additional footer for messages in the queue based on the message handler
	 *
	 * @param   string  $type
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getFooter($type)
	{
		if (isset($this->footers[$type]))
		{
			return $this->footers[$type];
		}
		elseif (isset($this->footers['default']))
		{
			return $this->footers['default'];
		}

		return null;
	}
}
