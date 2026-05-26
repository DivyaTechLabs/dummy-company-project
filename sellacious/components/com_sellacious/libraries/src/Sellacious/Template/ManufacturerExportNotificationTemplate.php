<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Template;

// No direct access.
defined('_JEXEC') or die;

use Exception;
use JLog;
use Joomla\Event\AbstractEvent;
use JText;
use Sellacious\Media\Attachment;
use Sellacious\User\UserHelper;
use stdClass;

/**
 * Manufacturer export notification.
 *
 * @since  2.6.2
 */
class ManufacturerExportNotificationTemplate extends AbstractNotificationTemplate
{
	/**
	 * @var stdClass
	 *
	 * @since  2.6.2
	 */
	protected stdClass $request;

	/**
	 * Constructor
	 *
	 * @param   AbstractEvent  $event
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.2
	 */
	public function __construct(AbstractEvent $event)
	{
		$this->request = (object) $event->getArgument('request');
	}

	/**
	 * Get a list of recipients of given type based on the event,
	 * For guest users we can only promise of having email and/or phone
	 *
	 * @param   string  $type  The recipient type
	 *
	 * @return  array  An array containing user id for registered users / an object [name, email, phone] for guests
	 *
	 * @since   2.6.2
	 */
	public function getRecipients($type): array
	{
		if ($type == 'admin')
		{
			return UserHelper::getSuperUsers();
		}

		if ($type == 'seller')
		{
			return [$this->request->seller_uid];
		}

		return [];
	}

	/**
	 * Add Invoice as attachment
	 *
	 * @param   string  $type  The recipient type so that we have the flexibility to
	 *                         support different attachment for different recipient type on same event
	 *
	 * @return  Attachment[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.2
	 */
	public function getAttachments($type = null): array
	{
		if ($this->request->export_file_path && $this->request->export_file_name)
		{
			$attachments   = [];
			$attachments[] = new Attachment($this->request->export_file_path, $this->request->export_file_name);

			return $attachments;
		}

		return [];
	}

	/**
	 * Build an SQL query to load the list data
	 *
	 * @return  stdClass
	 *
	 * @since   2.6.2
	 */
	protected function loadObject(): stdClass
	{
		$obj = new stdClass;

		try
		{
			$obj->seller_name = $this->request->seller_name;
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING);
		}

		return $obj;
	}

	/**
	 * Method to get the name of this template object. Must be unique for each context
	 *
	 * @return  string
	 *
	 * @since   2.6.2
	 */
	public function getName(): string
	{
		return 'manufacturer_alias_export';
	}

	/**
	 * Set default variables and sample
	 *
	 * @return  void
	 *
	 * @since   2.6.2
	 */
	protected function loadVariables()
	{
		parent::loadVariables();

		$prefix = 'COM_SELLACIOUS_MANUFACTURER_ALIAS_EXPORT_SHORTCODE';

		$this->addVariable(new TemplateVariable('seller_name', JText::_($prefix . '_SELLER_NAME'), ''));
	}
}
