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
use JLog;
use Joomla\Event\AbstractEvent;
use JRoute;
use JText;
use JUri;
use Sellacious\Cache\Reader\ProductsCacheReader;
use Sellacious\User\UserHelper;
use SellaciousHelper;
use stdClass;

/**
 * @package  Sellacious\Template
 *
 * @since    2.4.0
 */
class QuestionNotificationTemplate extends AbstractNotificationTemplate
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
	 * Question object
	 *
	 * @var   object
	 *
	 * @since  2.4.0
	 */
	protected $question;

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
		$this->helper   = SellaciousHelper::getInstance();
		$this->question = $event->getArgument('question');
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
		elseif ($type == 'self' || $type == 'reply')
		{
			if ($this->question->created_by > 0)
			{
				return array($this->question->created_by);
			}
			else
			{
				$guestUser        = new stdClass;
				$guestUser->name  = $this->question->questioner_name;
				$guestUser->email = $this->question->questioner_email;

				return array($guestUser);
			}
		}
		elseif ($type == 'seller')
		{
			return array($this->question->seller_uid);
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
			$product       = $this->getProductOfQuestion();
			$productName   = $this->getProductName($product);
			$sellerCompany = $this->getSellerName();

			$data = array(
				'date'            => $this->question->created,
				'sender_name'     => $this->question->questioner_name,
				'sender_email'    => $this->question->questioner_email,
				'question'        => $this->question->question,
				'answer'          => $this->question->answer,
				'previous_answer' => $this->question->previous_answer,
				'product_name'    => $productName,
				'product_url'     => JRoute::_(JUri::root() . 'index.php?option=com_sellacious&view=product&p=' . $product->code),
				'seller_company'  => $sellerCompany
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
	 * @return  object|stdClass
	 *
	 * @since   2.4.0
	 */
	protected function getProductOfQuestion()
	{
		try
		{
			$loader = new ProductsCacheReader;

			$loader->filterValue('product_id', (int) $this->question->product_id);
			$loader->filterValue('variant_id', (int) $this->question->variant_id);
			$loader->filterValue('seller_uid', (int) $this->question->seller_uid);

			return $loader->getItem();
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::ALERT);
		}

		return null;
	}

	/**
	 * @param   stdClass  $product
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected function getProductName($product)
	{
		$productName = $product->product_title;

		if ($product->variant_title)
		{
			$productName .= ' -' . $product->variant_title;
		}

		return $productName;
	}

	/**
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected function getSellerName()
	{
		$seller     = $this->getSeller();
		$sellerName = $seller ? ($seller->store_name ?: $seller->title) : '';

		return $sellerName;
	}

	/**
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	protected function getSeller()
	{
		$seller = $this->helper->seller->getItem(array('user_id' => $this->question->seller_uid));

		return $seller;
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
		return 'question';
	}

	/**
	 * Set default variables and sample
	 *
	 * @since   2.4.0
	 */
	protected function loadVariables()
	{
		parent::loadVariables();

		$this->addVariable(new TemplateVariable('date', JText::_('PLG_SELLACIOUS_MAILQUEUE_QUESTION_SHORTCODE_DATE'), ''));
		$this->addVariable(new TemplateVariable('sender_name', JText::_('PLG_SELLACIOUS_MAILQUEUE_QUESTION_SHORTCODE_SENDER_NAME'), ''));
		$this->addVariable(new TemplateVariable('sender_email', JText::_('PLG_SELLACIOUS_MAILQUEUE_QUESTION_SHORTCODE_SENDER_EMAIL'), ''));
		$this->addVariable(new TemplateVariable('question', JText::_('PLG_SELLACIOUS_MAILQUEUE_QUESTION_SHORTCODE_QUESTION'), ''));
		$this->addVariable(new TemplateVariable('answer', JText::_('PLG_SELLACIOUS_MAILQUEUE_QUESTION_SHORTCODE_ANSWER'), ''));
		$this->addVariable(new TemplateVariable('previous_answer', JText::_('PLG_SELLACIOUS_MAILQUEUE_QUESTION_SHORTCODE_PREVIOUS_ANSWER'), ''));
		$this->addVariable(new TemplateVariable('product_name', JText::_('PLG_SELLACIOUS_MAILQUEUE_QUESTION_SHORTCODE_PRODUCT_NAME'), ''));
		$this->addVariable(new TemplateVariable('product_url', JText::_('PLG_SELLACIOUS_MAILQUEUE_QUESTION_SHORTCODE_PRODUCT_URL'), ''));
		$this->addVariable(new TemplateVariable('seller_company', JText::_('PLG_SELLACIOUS_MAILQUEUE_QUESTION_SHORTCODE_SELLER_COMPANY'), ''));
	}
}
