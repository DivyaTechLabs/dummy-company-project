<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Ruchit Parikh <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Template;

// no access
defined('_JEXEC') or die;

use Exception;
use JHtml;
use JLog;
use Joomla\Event\AbstractEvent;
use JRoute;
use JText;
use JUri;
use Sellacious\User\UserHelper;
use SellaciousHelper;
use stdClass;

/**
 * @package  Sellacious\Template
 *
 * @since    2.4.0
 */
class ProductSaveNotificationTemplate extends AbstractNotificationTemplate
{
	/**
	 * Sellacious Helper
	 *
	 * @var   SellaciousHelper
	 *
	 * @since  2.4.0
	 */
	protected $helper;

	/**
	 * Product object
	 *
	 * @var   object
	 *
	 * @since  2.4.0
	 */
	protected $product;

	/**
	 * Constructor
	 *
	 * @param   AbstractEvent  $event
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct(AbstractEvent $event)
	{
		$this->helper  = SellaciousHelper::getInstance();
		$this->product = $event->getArgument('product');
	}

	/**
	 * Get a list of recipients of given type based on the event,
	 *
	 * @param   string  $type  The recipient type
	 *
	 * @return  array  An array containing user id for registered users / an object [name, email, phone] for guests
	 *
	 * @since   2.4.0
	 */
	public function getRecipients($type)
	{
		if ($type == 'admin')
		{
			return UserHelper::getSuperUsers();
		}

		return array();
	}

	/**
	 * Load the list data
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	protected function loadObject()
	{
		$obj = null;

		try
		{
			$data = array(
				'date'           => JHtml::_('date', $this->product->created, 'F d, Y h:i A T'),
				'status'         => $this->getProductStatus(),
				'product_name'   => $this->product->title,
				'product_url'    => JRoute::_(JUri::root() . 'index.php?option=com_sellacious&view=product&p=' . $this->product->code),
				'seller_company' => $this->product->seller_company
			);

			$obj = (object) $data;
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING);
		}

		return $obj;
	}

	/**
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected function getProductStatus()
	{
		if ($this->product->state == 1)
		{
			return JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_STATUS_PUBLISHED');
		}
		elseif ($this->product->state == -1)
		{
			return JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_STATUS_APPROVAL_PENDING');
		}
		else
		{
			return JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_STATUS_UNPUBLISHED');
		}
	}

	/**
	 * Method to get the name of this template object. Must be unique for each context
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getName()
	{
		return 'product';
	}

	/**
	 * Set default variables and sample
	 *
	 * @since   2.4.0
	 */
	protected function loadVariables()
	{
		parent::loadVariables();

		$this->addVariable(new TemplateVariable('date', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_SHORTCODE_DATE'), ''));
		$this->addVariable(new TemplateVariable('status', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_SHORTCODE_STATUS'), ''));
		$this->addVariable(new TemplateVariable('product_name', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_SHORTCODE_PRODUCT_NAME'), ''));
		$this->addVariable(new TemplateVariable('product_url', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_SHORTCODE_PRODUCT_URL'), ''));
		$this->addVariable(new TemplateVariable('seller_company', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_SHORTCODE_SELLER_COMPANY'), ''));
	}
}
