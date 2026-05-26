<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Template;

defined('_JEXEC') or die;

use Exception;
use JFactory;
use JLayoutHelper;
use Joomla\Event\AbstractEvent;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use JText;
use Sellacious\Media\Attachment;
use Sellacious\TestMode\TestModeHelper;
use SellaciousHelper;
use stdClass;

/**
 * @package  Sellacious\Template
 *
 * @since    2.4.0
 */
abstract class AbstractNotificationTemplate extends AbstractTemplate
{
	/**
	 * Any additional parameters in the template
	 *
	 * @var   Registry
	 *
	 * @since   2.4.0
	 */
	protected $params;

	/**
	 * Constructor
	 *
	 * Use the passed event object to extract relevant data for notification content
	 *
	 * @param   AbstractEvent  $event
	 *
	 * @since   2.4.0
	 */
	abstract public function __construct(AbstractEvent $event);

	/**
	 * Get a list of recipients of given type based on the event,
	 * For guest users we can only promise of having email and/or phone
	 *
	 * @param   string  $type  The recipient type
	 *
	 * @return  array  An array containing user id for registered users / an object [name, email, phone] for guests
	 *
	 * @since   2.4.0
	 */
	abstract public function getRecipients($type);

	/**
	 * Build an SQL query to load the list data
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	abstract protected function loadObject();

	/**
	 * Set Template Parameters
	 *
	 * @param   array|stdClass  $params  Parameters to set
	 * @param   bool            $clear   Whether to clear current parameters first
	 *
	 * @since   2.4.0
	 */
	public function setParams($params, $clear = true)
	{
		if ($clear)
		{
			$this->clearParams();
		}

		$this->params = new Registry($params);
	}

	/**
	 * Get Template parameter
	 *
	 * @param   string  $param
	 * @param   mixed   $default
	 *
	 * @return  mixed
	 *
	 * @since   2.4.0
	 */
	public function getParam($param, $default = null)
	{
		// Just set empty parameters if nothing present
		if (!$this->params)
		{
			$this->setParams(array(), false);
		}

		return $this->params->get($param, $default);
	}

	/**
	 * Get the replacement values for the variables. This will be used to parse the template.
	 *
	 * @return  string[]
	 *
	 * @since   2.4.0
	 */
	public function getValues()
	{
		if (!$this->values)
		{
			$data         = $this->loadObject();
			$this->values = $data ? ArrayHelper::fromObject($data) : array();
		}

		return parent::getValues();
	}

	/**
	 * Get a list of attachments if applicable
	 *
	 * @param   string  $type  The recipient type so that we have the flexibility to
	 *                         support different attachment for different recipient type on same event
	 *
	 * @return  Attachment[]
	 *
	 * @since   2.4.0
	 */
	public function getAttachments($type = null)
	{
		return array();
	}

	/**
	 * Indicate Test mode in the notification
	 *
	 * @param   string  $recipientType  The recipient type
	 * @param   bool    $html           Whether the indicator should be in html or simple text
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getTestModeIndicator($recipientType, $html = true)
	{
		$recipientType = $recipientType ? strtoupper($recipientType) . '_' : '';
		$text          = JText::_('COM_SELLACIOUS_COMMUNICATION_EMAIL_TEST_MODE_' . $recipientType . 'INDICATOR') . ' ';

		if (!$html)
		{
			return $text;
		}

		return JLayoutHelper::render('sellacious.testmode.header', array('text' => $text));
	}

	/**
	 * Get a list of Test mode recipients of given type
	 *
	 * @param   string  $type  The recipient type
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getTestModeRecipients($type)
	{
		if ($recipients = $this->getRecipients($type))
		{
			$helper  = SellaciousHelper::getInstance();
			$userIds = $helper->user->filterValidUsers($recipients);
			$users   = array();

			foreach ($userIds as $userId)
			{
				$users[] = TestModeHelper::getRecipients($userId, $type);
			}

			return array_reduce($users, 'array_merge', array());
		}

		return array();
	}

	/*
	 * Get a list of recipients who will copied with this notification
	 *
	 * @param   string  $type  The recipient type
	 *
	 * @return  array  An array containing objects [name, email, phone]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getCopiedRecipients($type)
	{
		$copied = array();

		if ($recipients = $this->getRecipients($type))
		{
			$helper  = SellaciousHelper::getInstance();
			$userIds = $helper->user->filterValidUsers($recipients);

			foreach ($userIds as $userId)
			{
				$copied[] = $helper->user->getMailRecipients($userId);
			}
		}

		return array_reduce($copied, 'array_merge', array());
	}

	/**
	 * Clear all template parameters
	 *
	 * @since   2.4.0
	 */
	public function clearParams()
	{
		$this->params = new Registry();
	}

	/**
	 * Set default variables and sample
	 *
	 * @since   2.4.0
	 */
	protected function loadVariables()
	{
		$this->addVariable(new SiteNameTemplateVariable('sitename', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_GLOBAL_SITENAME'), ''));
		$this->addVariable(new SiteUrlTemplateVariable('site_url', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_GLOBAL_SITE_URL'), ''));
		$this->addVariable(new EmailHeaderTemplateVariable('email_header', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_GLOBAL_EMAIL_HEADER'), ''));
		$this->addVariable(new EmailFooterTemplateVariable('email_footer', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_GLOBAL_EMAIL_FOOTER'), ''));

		parent::loadVariables();
	}
}
