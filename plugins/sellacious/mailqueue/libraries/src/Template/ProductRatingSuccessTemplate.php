<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Bhavika Matariya <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Template;

// no access
defined('_JEXEC') or die;

use Exception;
use JFactory;
use JHtml;
use JLog;
use Joomla\Event\AbstractEvent;
use JText;
use Sellacious\User\UserHelper;
use SellaciousHelper;
use stdClass;

/**
 * @package  Sellacious\Template
 *
 * @since    2.4.0
 */
class ProductRatingSuccessTemplate extends AbstractNotificationTemplate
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
	 * Rating object
	 *
	 * @var   object
	 *
	 * @since  2.4.0
	 */
	protected $rating;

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
		$this->helper = SellaciousHelper::getInstance();
		$this->rating = $event->getArgument('rating');
	}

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
	public function getRecipients($type)
	{
		if ($type == 'admin')
		{
			return UserHelper::getSuperUsers();
		}

		if ($type == 'self')
		{
			if ($this->rating->author_id)
			{
				return array($this->rating->author_id);
			}

			// For guest users
			$recipient        = new stdClass();
			$recipient->email = $this->rating->authorEmail;
			$recipient->name  = $this->rating->authorName;

			return array($recipient);
		}

		if ($type == 'seller')
		{
			if ($this->rating->seller_uid)
			{
				return array($this->rating->seller_uid);
			}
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
				'reviewer_name'         => $this->rating->authorName,
				'reviewer_email'        => $this->rating->authorEmail,
				'product_name'          => $this->rating->product_title,
				'product_url'           => $this->rating->productUrl,
				'product_reviews_url'   => $this->rating->productReviewsUrl,
				'seller_company'        => $this->rating->seller_title,
				'seller_reviews_url'    => $this->rating->sellerReviewsUrl,
				'seller_rating'         => $this->rating->sellerRatingHtml,
				'packaging_rating'      => $this->rating->packageRatingHtml,
				'shipment_rating'       => $this->rating->shipmentRatingHtml,
				'review_rating'         => $this->rating->productRatingHtml,
				'review_title'          => $this->rating->title,
				'review_comments'       => $this->rating->comment,
				'review_date'           => JHtml::_('date', $this->rating->created, 'F d, Y h:i A T'),
				'badge_certified_buyer' => $this->rating->buyerBadge,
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
	 * Method to get the name of this template object. Must be unique for each context
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getName()
	{
		return 'product_rating_success';
	}

	/**
	 * Set default variables and sample
	 *
	 * @since   2.4.0
	 */
	protected function loadVariables()
	{
		parent::loadVariables();

		$this->addVariable(new TemplateVariable('reviewer_name', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_SUCCESS_SHORTCODE_REVIEWER_NAME'), ''));
		$this->addVariable(new TemplateVariable('reviewer_email', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_SUCCESS_SHORTCODE_REVIEWER_EMAIL'), ''));
		$this->addVariable(new TemplateVariable('product_name', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_SUCCESS_SHORTCODE_PRODUCT_NAME'), ''));
		$this->addVariable(new TemplateVariable('product_url', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_SUCCESS_SHORTCODE_PRODUCT_URL'), ''));
		$this->addVariable(new TemplateVariable('product_reviews_url', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_SUCCESS_SHORTCODE_PRODUCT_REVIEWS_URL'), ''));
		$this->addVariable(new TemplateVariable('seller_company', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_SUCCESS_SHORTCODE_SELLER_COMPANY'), ''));
		$this->addVariable(new TemplateVariable('seller_reviews_url', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_SUCCESS_SHORTCODE_SELLER_REVIEWS_URL'), ''));
		$this->addVariable(new TemplateVariable('seller_rating', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_SUCCESS_SHORTCODE_SELLER_RATING'), ''));
		$this->addVariable(new TemplateVariable('packaging_rating', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_SUCCESS_SHORTCODE_PACKAGING_RATING'), ''));
		$this->addVariable(new TemplateVariable('shipment_rating', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_SUCCESS_SHORTCODE_SHIPMENT_RATING'), ''));
		$this->addVariable(new TemplateVariable('review_rating', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_SUCCESS_SHORTCODE_REVIEW_RATING'), ''));
		$this->addVariable(new TemplateVariable('review_title', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_SUCCESS_SHORTCODE_REVIEW_TITLE'), ''));
		$this->addVariable(new TemplateVariable('review_comments', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_SUCCESS_SHORTCODE_REVIEW_COMMENTS'), ''));
		$this->addVariable(new TemplateVariable('review_date', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_SUCCESS_SHORTCODE_REVIEW_DATE'), ''));
		$this->addVariable(new TemplateVariable('badge_certified_buyer', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_SUCCESS_SHORTCODE_BADGE_CERTIFIED_BUYER'), ''));
	}
}
