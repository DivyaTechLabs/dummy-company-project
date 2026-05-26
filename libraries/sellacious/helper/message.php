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
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Media\Upload\UploaderForm;
use Sellacious\Message\AbstractReference;

/**
 * Sellacious message helper.
 *
 * @since  1.0
 */
class SellaciousHelperMessage extends SellaciousHelperBase
{
	/**
	 * Method to prepare data/view before rendering the display.
	 * Child classes can override this to alter view object before actual display is called.
	 *
	 * @return  stdClass[]
	 */
	public function getRecipientGroups()
	{
		$db     = $this->db;
		$groups = array();
		$types  = array('client', 'seller', 'staff', 'manufacturer');
		$filter = array(
			'list.select' => 'a.id, a.title, a.type',
			'list.order'  => 'a.type ASC, a.title ASC',
		);

		$item           = new stdClass();
		$item->id       = 'cat:all';
		$item->text     = JText::_('COM_SELLACIOUS_MESSAGE_RECIPIENT_OPTION_ALL');
		$item->bulk     = true;
		$item->optgroup = true;
		$groups[]       = $item;

		foreach ($types as $type)
		{
			$filter['list.where'] = array('a.state = 1', 'a.type = ' . $db->q($type));

			$cats = $this->helper->category->loadObjectList($filter);

			if (count($cats))
			{
				$item           = new stdClass();
				$item->text     = JText::_('COM_SELLACIOUS_MESSAGE_RECIPIENT_OPTION_' . strtoupper($type));
				$item->bulk     = true;
				$item->optgroup = true;
				$item->disabled = true;
				$groups[]       = $item;

				$item           = new stdClass();
				$item->id       = 'cat:' . $type;
				$item->text     = JText::_('COM_SELLACIOUS_MESSAGE_RECIPIENT_OPTION_ALL_' . strtoupper($type));
				$item->bulk     = true;
				$item->optgroup = true;
				$groups[]       = $item;

				foreach ($cats as $cat)
				{
					$item       = new stdClass();
					$item->id   = 'cat:' . $cat->id;
					$item->text = $cat->title;
					$item->bulk = true;
					$groups[]   = $item;
				}
			}
		}

		return $groups;
	}

	/**
	 * Get the user id of all users that fall into the given group-id.
	 *
	 * @param   string $group Group identifier as defined in the function above
	 *
	 * @return  int[]
	 * @see     getRecipientGroups()
	 */
	public function getRecipientsByGroup($group)
	{
		$pks = array();

		switch (true)
		{
			case $group == 'cat:all':
				$pks = $this->helper->profile->loadColumn(array('list.select' => 'a.user_id', 'state' => 1));
				break;

			case $group == 'cat:seller':
				$pks = $this->helper->seller->loadColumn(array('list.select' => 'a.user_id', 'state' => 1));
				break;

			case $group == 'cat:client':
				$pks = $this->helper->client->loadColumn(array('list.select' => 'a.user_id', 'state' => 1));
				break;

			case $group == 'cat:staff':
				$pks = $this->helper->staff->loadColumn(array('list.select' => 'a.user_id', 'state' => 1));
				break;

			case $group == 'cat:manufacturer':
				$pks = $this->helper->manufacturer->loadColumn(array('list.select' => 'a.user_id', 'state' => 1));
				break;

			case is_numeric($cid = substr($group, 4)):
				$pka[] = $this->helper->seller->loadColumn(array('list.select' => 'a.user_id', 'state' => 1, 'category_id' => $cid));
				$pka[] = $this->helper->client->loadColumn(array('list.select' => 'a.user_id', 'state' => 1, 'category_id' => $cid));
				$pka[] = $this->helper->staff->loadColumn(array('list.select' => 'a.user_id', 'state' => 1, 'category_id' => $cid));
				$pka[] = $this->helper->manufacturer->loadColumn(array('list.select' => 'a.user_id', 'state' => 1, 'category_id' => $cid));
				$pks   = array_reduce($pka, 'array_merge', array());
				break;

			default:
				// ignore
		}

		return $pks;
	}

	/**
	 * Method to get messages between two users
	 *
	 * @param   int     $user1        User id of 1st user
	 * @param   int     $user2        User id of 2nd user
	 * @param   string  $context      Context of the message
	 * @param   int     $referenceId  Id referring the context
	 * @param   array   $params       Extra parameters to be passed here
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	public function getMessage($user1, $user2, $context = 'message', $referenceId = 0, $params = array())
	{
		// Create a new query object.
		$db    = $this->db;
		$query = $db->getQuery(true);

		// Select the required fields from the table.
		$query->select('a.*')
			->from($db->qn('#__sellacious_messages', 'a'))
			->where('a.level > 0');

		// Add the level in the tree.
		$query->select('(CASE WHEN c3.date_sent IS NOT NULL THEN MAX(c3.date_sent) ELSE a.date_sent END) AS last_update')
			->join('LEFT', '#__sellacious_messages AS c3 ON a.lft < c3.lft AND c3.rgt < a.rgt')
			->group('a.id, a.lft, a.rgt, a.parent_id')
			->order('last_update DESC');

		// Sender name
		$query->select('s.name as sender_name')
			->join('LEFT', '#__users s ON s.id = a.sender');

		// Recipient name
		$query->select('r.name as recipient_name')
			->join('LEFT', '#__users r ON r.id = a.recipient');

		// messages where current user is the recipient
		$sub = $db->getQuery(true)
			->select('r.message_id')
			->from($db->qn('#__sellacious_message_recipients', 'r'))
			->where('r.recipient = ' . (int) $user1);

		$or = array(
			'(a.sender = ' . (int) $user1 . ' AND a.recipient = ' . (int) $user2 . ')',
			'(a.sender = ' . (int) $user2 . ' AND a.recipient = ' . (int) $user1 . ')',
			'a.id IN (' . (string) $sub . ')',
		);

		$query->where('(' . implode(' OR ', $or) . ')');
		$query->where('a.context = ' . $db->q($context));
		$query->where('a.ref_id = ' . (int) $referenceId);

		// First message of the thread
		$query->where('a.parent_id = 1');

		$db->setQuery($query);

		$message = $db->loadObject();

		if ($message)
		{
			$recipients = ArrayHelper::getValue($params, 'recipients');

			// Number of messages to load at first page load
			$config    = ConfigHelper::getInstance('com_sellacious');
			$loadLimit = $config->get('messages_load_limit', 25);

			// Get all messages in a thread
			$threadOptions   = array(
				'order'        => 'DESC',
				'limit'        => $loadLimit,
				'second_order' => true,
			);
			$message->thread = $this->getThread($message->id, $threadOptions);
			$message->last   = $this->helper->message->getLastMessageByThread($message->id);
			$message->unread = $this->helper->message->getUnreadCountByThread(($message->id), $recipients);
		}
		else
		{
			$message                 = new stdClass();
			$message->thread         = null;
			$message->last           = null;
			$message->unread         = null;
			$message->id             = 0;
			$message->parent_id      = 1;
			$message->sender         = $user2;
			$message->recipient      = $user1;
			$message->is_read        = 0;
			$message->title          = '';
			$message->body           = '';
			$message->sender_name    = JFactory::getUser($user2)->get('name');
			$message->recipient_name = JFactory::getUser($user1)->get('name');
			$message->context        = $context;
			$message->ref_id         = (int) $referenceId;
		}

		return $message;
	}

	/**
	 * Get the entire thread for any selected message.
	 *
	 * @param  int|object  $item     The message object or the entire record from the db
	 * @param  array       $options  Array of options
	 *
	 * @return  stdClass[]
	 */
	public function getThread($item, $options = array())
	{
		if (is_numeric($item))
		{
			$item = $this->getItem($item);
		}

		$context     = ArrayHelper::getValue($options, 'context');
		$order       = ArrayHelper::getValue($options, 'order', 'DESC');
		$startId     = ArrayHelper::getValue($options, 'start_id', 0);
		$startSign   = ArrayHelper::getValue($options, 'start_sign', '>');
		$limit       = ArrayHelper::getValue($options, 'limit', 0);
		$secondOrder = ArrayHelper::getValue($options, 'second_order', false);

		$db    = $this->db;
		$query = $db->getQuery(true);

		$where = array(
			'(a.lft <= ' . $db->q($item->lft) . ' AND ' . $db->q($item->rgt) . ' <= a.rgt)',
			'(a.lft >= ' . $db->q($item->lft) . ' AND ' . $db->q($item->rgt) . ' >= a.rgt)',
		);

		$query->select('a.*')
			->from($db->qn('#__sellacious_messages', 'a'))
			->where('(' . implode(' OR ', $where) . ')')
			->where('a.level > 0')
			->order('a.date_sent ' . $order);

		// If records need to be fetched before or after a message id
		if ($startId > 0 && $startSign != '')
		{
			$query->where('a.id ' . $startSign . ' ' . (int) $startId);
		}

		if ($context)
		{
			$query->where('a.context = ' . $db->q($context));
		}

		try
		{
			if ($limit > 0)
			{
				// If recordset needs to be ordered again (to be used with limit)
				if ($secondOrder)
				{
					$parentOrder = $order == 'ASC' ? 'DESC' : 'ASC';
					$parentQuery = $db->getQuery(true);
					$parentQuery->select('a.*')
						->from('(' . $query->__toString() . ' LIMIT ' . $limit . ') AS a')
						->order('a.date_sent ' . $parentOrder);

					$db->setQuery($parentQuery);
				}
				else
				{
					$db->setQuery($query, 0, $limit);
				}
			}
			else
			{
				$db->setQuery($query);
			}

			$items = $db->loadObjectList();

			if (is_array($items))
			{
				// Prepare the content before rendering
				$dispatcher = $this->helper->core->loadPlugins();
				$params     = array('link' => true);

				foreach ($items as $item)
				{
					$item->text = $item->body;
					$dispatcher->trigger('onContentPrepare', array('com_sellacious.message', &$item, &$params, 0));
					$item->body = $item->text;
				}
			}
		}
		catch (Exception $e)
		{
			$items = array();

			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
		}

		return $items;
	}

	/**
	 * Get the last message of a thread.
	 *
	 * @param   int  $threadId Id of thread
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getLastMessageByThread($threadId)
	{
		$query = $this->db->getQuery(true);

		$query->select('*')
			->from('#__sellacious_messages')
			->where('parent_id = ' . $threadId)
			->order('id DESC');

		try
		{
			$result = $this->db->setQuery($query, 0, 1)->loadAssoc();

			if (!$result) {
				$nQuery = $this->db->getQuery(true);
				$nQuery->select('*')
					->from('#__sellacious_messages')
					->where('id = ' . $threadId)
					->order('id DESC');

				$result = $this->db->setQuery($nQuery, 0, 1)->loadAssoc();
			}

			$result['created'] = $this->helper->core->relativeDateTime($result['created']);
		}
		catch (Exception $e)
		{
			$result = array();

			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
		}

		if (isset($result['parent_id']) && $result['parent_id'] == '0') return array();

		return $result;
	}

	/**
	 * Get the recipients list for the selected message. Only applicable for broadcast messages.
	 *
	 * @param   int  $msg_id  Message id for the query
	 *
	 * @return  int[]
	 *
	 * @since   1.2.0
	 */
	public function getRecipients($msg_id)
	{
		$db    = $this->db;
		$query = $db->getQuery(true);

		$query->select('recipient')
			->from('#__sellacious_message_recipients')
			->where('message_id = ' . (int) $msg_id);

		try
		{
			$result = $db->setQuery($query)->loadColumn();
		}
		catch (Exception $e)
		{
			$result = array();

			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
		}

		return $result;
	}

	/**
	 * Get unread messages count for a particular user
	 *
	 * @param   int  $userId Id of the user whose unread count is requested for
	 *
	 * @return  int
	 *
	 * @since   1.2.0
	 */
	public function getUnreadCount($userId)
	{
		$db = $this->db;
		$query = $db->getQuery(true);

		$query->select('id')
			->from('#__sellacious_messages')
			->where('recipient = ' . (int) $userId)
			->where('is_read = 0')
			->where('state = 1');

		try
		{
			$result = $db->setQuery($query)->loadColumn();
		}
		catch (Exception $e)
		{
			$result = array();

			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
		}

		return count($result);
	}

	/**
	 * Get unread messages count for a particular thread
	 *
	 * @param   int        $threadId   Id of the thread whose unread count is requested for
	 * @param   int|int[]  $recipient  Id(s) of the recipient whose unread count is requested for
	 *
	 * @return  int
	 *
	 * @since   1.2.0
	 */
	public function getUnreadCountByThread($threadId, $recipient = null)
	{
		$me    = JFactory::getUser();
		$db    = $this->db;
		$query = $db->getQuery(true);

		$recipients = (array) ($recipient ?: (int) $me->id);

		$query->select('id')
			->from('#__sellacious_messages')
			->where('(parent_id = ' . (int) $threadId . ' OR (id = ' . (int) $threadId . ' AND parent_id = 1))')
			->where('is_read = 0')
			->where('state = 1')
			->where('recipient IN (' . implode(',', $recipients) . ')');

		try
		{
			$result = $db->setQuery($query)->loadColumn();
		}
		catch (Exception $e)
		{
			$result = array();

			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
		}

		return count($result);
	}

	/**
	 * Method to save Message
	 *
	 * @param   array  $data  The message data
	 *
	 * @return  object
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function save($data)
	{
		$app        = JFactory::getApplication();
		$date       = JFactory::getDate();
		$parentId   = ArrayHelper::getValue($data, 'parent_id', 0);
		$sender     = ArrayHelper::getValue($data, 'sender', 0);
		$context    = ArrayHelper::getValue($data, 'context', 'message');
		$ref        = array_filter(ArrayHelper::getValue($data, 'ref', array()));
		$attachment = ArrayHelper::getValue($data, 'attachment', array(), 'array');
		$senderUser = JFactory::getUser($sender);

		unset($data['ref']);

		// Save reference
		if (!empty($ref))
		{
			$context      = ArrayHelper::getValue($ref, 'context', '');
			$value        = ArrayHelper::getValue($ref, 'value', '');
			$refMessageId = $this->helper->message->saveMessageReference($data, $context, $value);

			if ($refMessageId && !$data['parent_id'])
			{
				$data['parent_id'] = $refMessageId;
			}
		}

		if ($senderUser->block)
		{
			throw new Exception(JText::_('COM_SELLACIOUS_MESSAGE_USER_BLOCKED_ERROR'));
		}

		$parentMessage = JTable::getInstance('Message', 'SellaciousTable');
		$parentMessage->load($parentId);

		$params = new Registry($parentMessage->get('params'));

		$array = array(
			'title'     => $parentMessage->get('title', ''),
			'context'   => $context,
			'date_sent' => $date->toSql(),
			'state'     => 1,
			'remote_ip' => $app->input->server->getString('REMOTE_ADDR'),
			'params'    => $params->toArray(),
		);

		$data = array_merge($data, $array);

		if (!isset($data['parent_id']) || !$data['parent_id'])
		{
			$data['parent_id'] = 1;
		}

		if (empty($data['title']))
		{
			$data['title'] = substr($data['body'], 0, 15);
		}

		if (empty($data['params']))
		{
			$sel_cats = array($data['sender'], $data['recipient']);
			$user_ids = array($data['sender'], $data['recipient']);

			$data['params'] = array('recipients' => $sel_cats, 'users' => $user_ids);
		}

		/** @var SellaciousTableMessage $table */
		$table = JTable::getInstance('Message', 'SellaciousTable');
		$table->bind($data);

		$table->setLocation($table->parent_id, 'last-child');

		$table->check();
		$table->store();

		$message = (object) $table->getProperties();

		$form = new UploaderForm;

		$form->setControl('jform.attachment')
			->setTableName('messages')
			->setContext('attachments')
			->setRecordId($message->id)
			->setExtensions(array('jpg', 'png', 'jpeg', 'pdf'))
			->setOptions($attachment);

		$form->upload();

		$dispatcher = $this->helper->core->loadPlugins();
		$dispatcher->trigger('onContentAfterSave', array('com_sellacious.message', $message, $isNew = true));

		return $message;
	}

	/**
	 * Method to set unread messages in a thread as read
	 *
	 * @param   int  $messageId  The message id
	 *
	 * @return  bool
	 *
	 * @throws  \Exception
	 *
	 * @since   2.4.0
	 */
	public function markThreadAsRead($messageId)
	{
		$messageId = (int) $messageId;
		$me        = JFactory::getUser();
		$date      = JFactory::getDate();
		$db        = $this->db;
		$query     = $db->getQuery(true);

		$query->update($db->qn('#__sellacious_messages'))
			->set(array('is_read = 1', 'modified = ' . $db->q($date->toSql()), 'modified_by = ' . $me->get('id', 0)))
			->where('(parent_id = ' . $messageId . ' OR id = ' . $messageId . ')')
			->where('recipient = ' . $me->id)
			->where('is_read = 0');

		$db->setQuery($query);
		$db->execute();

		return true;
	}

	/**
	 * Method to save a reference message (System message)
	 *
	 * @param   array   $messageData  The message data
	 * @param   string  $refContext   Context of the reference
	 * @param   mixed   $refValue     Value of the reference
	 *
	 * @return  int
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function saveMessageReference($messageData, $refContext, $refValue)
	{
		$date     = JFactory::getDate();
		$app      = JFactory::getApplication();
		$parentId = ArrayHelper::getValue($messageData, 'parent_id', 1);
		$parentId = $parentId == 0 ? 1 : $parentId;

		$reference = $this->getReferenceAsText($refContext, $refValue);

		/** @var SellaciousTableMessage $table */
		$table = JTable::getInstance('Message', 'SellaciousTable');

		if ($reference)
		{
			if (empty($messageData['title']))
			{
				$messageData['title'] = substr($messageData['body'], 0, 15);
			}

			$messageData['body']      = $reference;
			$messageData['parent_id'] = $parentId;

			$array = array(
				'context'   => 'system_message',
				'date_sent' => $date->toSql(),
				'state'     => 1,
				'remote_ip' => $app->input->server->getString('REMOTE_ADDR'),
			);

			$messageData = array_merge($messageData, $array);

			$table->bind($messageData);

			$table->setLocation($table->parent_id, 'last-child');

			$table->check();
			$table->store();
		}

		return $table->get('id');
	}

	/**
	 * Method to get the last system message for sender+recipient pair
	 *
	 * @param   int  $sender     User id of the sender
	 * @param   int  $recipient  User id of the recipient
	 *
	 * @return  object
	 *
	 * @since   2.4.0
	 */
	public function getLastSystemMessage($sender, $recipient)
	{
		$db    = $this->db;
		$query = $db->getQuery(true);

		$query->select('a.*')
			->from($db->qn('#__sellacious_messages' ,'a'))
			->where('a.sender = ' . (int) $sender)
			->where('a.recipient = ' . (int) $recipient)
			->where('a.context = ' . $db->q('system_message'))
			->order('a.created DESC');

		$db->setQuery($query, 0, 1);

		return $db->loadObject();
	}

	/**
	 * Method to get reference value as text depending on the context
	 *
	 * @param   string  $context  Context of the reference
	 * @param   mixed   $value    Value of the reference
	 *
	 * @return  bool|string
	 *
	 * @since   2.4.0
	 */
	public function getReferenceAsText($context, $value)
	{
		if (!$context || !$value)
		{
			return false;
		}

		$class = 'Sellacious\Message\\' . ucfirst($context) . 'Reference';

		/** @var AbstractReference $obj */
		$obj  = new $class($value);

		return $obj->asText();
	}
}
