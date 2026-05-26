<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;

/**
 * Listings list controller class.
 *
 * @since   1.0.0
 */
class SellaciousControllerListings extends SellaciousControllerAdmin
{
	/**
	 * @var    string  The prefix to use with controller messages.
	 *
	 * @since   1.0.0
	 */
	protected $text_prefix = 'COM_SELLACIOUS_LISTINGS';

	/**
	 * Constructor.
	 *
	 * @param   array  $config  An optional associative array of configuration settings.
	 *
	 * @see     JControllerAdmin
	 *
	 * @since   1.0.0
	 */
	public function __construct(array $config)
	{
		parent::__construct($config);

		$this->registerTask('setNotSelling', 'setSelling');
	}

	/**
	 * Proxy for getModel.
	 *
	 * @param   string  $name
	 * @param   string  $prefix
	 * @param   null    $config
	 *
	 * @return  object
	 *
	 * @since   1.0.0
	 */
	public function getModel($name = 'Product', $prefix = 'SellaciousModel', $config = null)
	{
		return parent::getModel($name, $prefix, array('ignore_request' => true));
	}

	/**
	 * Method to manage listing of one or more existing items.
	 *
	 * @return  boolean  True if access level check and checkout passes, false otherwise.
	 *
	 * @since   1.0.0
	 */
	public function listing()
	{
		$cid = $this->input->post->get('cid', array(), 'array');
		$cid = ArrayHelper::toInteger($cid);

		if (count($cid) == 0)
		{
			$this->setMessage(JText::_('COM_SELLACIOUS_PRODUCTLISTING_NO_ITEM_SELECTED'), 'warning');
			$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=listings', false));

			return false;
		}

		try
		{
			$applicable = $this->helper->listing->isApplicable();
		}
		catch (Exception $e)
		{
			$applicable = false;
		}

		if (!$applicable)
		{
			// Automatically renews basic listings and special listing is handled by $this->specialListing();
			$this->setMessage(JText::_('COM_SELLACIOUS_PRODUCTLISTING_FEATURE_UNAVAILABLE_CONFIG'), 'notice');
			$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=listings', false));

			return false;
		}

		$this->app->setUserState('com_sellacious.productlisting.products', $cid);
		$this->app->setUserState('com_sellacious.edit.productlisting.data', array('seller_uid' => '', 'splcat_id' => ''));

		$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=productlisting', false));

		return true;
	}

	/**
	 * Method to manage special listing of one or more existing items.
	 *
	 * @return  boolean  True if access level check and checkout passes, false otherwise.
	 *
	 * @since   1.0.0
	 */
	public function sellerListing()
	{
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		try
		{
			$cid        = $this->input->post->get('cid', array(), 'array');
			$cat_id     = $this->input->post->getInt('catid');
			$seller_uid = $this->input->post->getInt('seller_uid');
			$cid        = ArrayHelper::toInteger($cid);

			if (count($cid) == 0)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_PRODUCTLISTING_NO_ITEM_SELECTED'));
			}

			if (!$seller_uid)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_PRODUCTLISTING_NO_SELLER_SELECTED'));
			}

			if ($cat_id === null)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_PRODUCTLISTING_NO_CATEGORY_SELECTED'));
			}

			if (!$this->helper->listing->isApplicable($cat_id > 0))
			{
				// Automatically renew special listings = 365 days.
				foreach ($cid as $product_id)
				{
					$this->helper->listing->extend($product_id, $seller_uid, $cat_id, 365, true);
				}

				$cTitle = $this->helper->splCategory->getFieldValue($cat_id, 'title', JText::_('COM_SELLACIOUS_PRODUCTLISTING_FIELD_CATEGORY_BASIC'));

				if (count($cid) == 1)
				{
					$pTitle = $this->helper->product->loadResult(array('id' => $cid, 'list.select' => 'a.title'));
					$this->setMessage(JText::sprintf('COM_SELLACIOUS_PRODUCTLISTING_UPDATE_SUCCESS_LABELLED', $cTitle, $pTitle));
				}
				else
				{
					$this->setMessage(JText::sprintf('COM_SELLACIOUS_PRODUCTLISTING_UPDATE_SUCCESS_PRODUCT_COUNT', $cTitle, count($cid)));
				}

				$this->setRedirect($this->getReturnURL());
			}
			else
			{
				$this->app->setUserState('com_sellacious.productlisting.products', $cid);
				$this->app->setUserState('com_sellacious.edit.productlisting.data', array('seller_uid' => $seller_uid, 'splcat_id' => $cat_id));

				$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=productlisting', false));
			}
		}
		catch (Exception $e)
		{
			$this->setMessage($e->getMessage(), 'error');
			$this->setRedirect($this->getReturnURL());

			return false;
		}

		return true;
	}

	/**
	 * Method to set selling active of psx.
	 *
	 * @return  boolean
	 *
	 * @since   1.0.0
	 */
	public function setSelling()
	{
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		$this->setRedirect($this->getReturnURL());

		$cid   = $this->input->post->get('cid', array(), 'array');
		$value = strtolower($this->getTask()) == strtolower('setNotSelling') ? 0 : 1;

		$pIds = array();
		$sIds = array();
		$skip = 0;

		$me    = JFactory::getUser();
		$canDo = AccessHelper::getAllowed('com_sellacious');

		foreach ($cid as $psx)
		{
			if (strpos($psx, ':'))
			{
				list($productId, $sellerUid) = explode(':', $psx);

				if ((int) $productId && (int) $sellerUid)
				{
					if ($canDo->get('listing.edit.state')
						|| ($canDo->get('listing.edit.state.product.own') && $this->helper->product->isOwner($me->id, $productId))
						|| ($canDo->get('listing.edit.state.own') && $sellerUid == $me->id))
					{
						$pIds[] = (int) $productId;
						$sIds[] = (int) $sellerUid;
					}
					else
					{
						$skip++;
					}
				}
			}
		}

		if (count($pIds) == 0)
		{
			if ($skip === 0)
			{
				$this->setMessage(JText::_($this->text_prefix . '_NO_ITEM_SELECTED'), 'warning');
			}
			else
			{
				$this->app->enqueueMessage(JText::plural($this->text_prefix . '_N_ITEMS_ACCESS_DENIED', $skip), 'warning');
			}

			return false;
		}

		/** @var  SellaciousModelProduct  $model */
		$model = $this->getModel();
		$pks   = $model->setSelling($pIds, $sIds, $value);

		if (count($pks))
		{
			$this->app->enqueueMessage(JText::sprintf($this->text_prefix . '_SELLING_SET_N_OF_N', count($pks), count($cid)));

			if ($skip)
			{
				$this->app->enqueueMessage(JText::plural($this->text_prefix . '_N_ITEMS_ACCESS_DENIED', $skip), 'warning');
			}
		}
		else
		{
			$this->setMessage(JText::_($this->text_prefix . '_SELLING_SET_NONE'), 'warning');
		}

		return true;
	}

	/**
	 * Method to remove seller's listing for one or more items
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	public function deleteListing()
	{
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		$this->setRedirect($this->getReturnURL());

		$cid = $this->input->post->get('cid', array(), 'array');
		$psx = array();

		foreach ($cid as $value)
		{
			if (strpos($value, ':'))
			{
				list($pid, $sid) = explode(':', $value);


				if ((int) $pid && (int) $sid)
				{
					$psx[] = array((int) $pid, (int) $sid);
				}
			}
		}

		if (!$psx)
		{
			$this->setMessage(JText::_($this->text_prefix . '_NO_ITEM_SELECTED'), 'warning');

			return false;
		}

		try
		{
			/** @var  SellaciousModelProduct  $model */
			$model = $this->getModel();
			$pks   = $model->deleteListing($psx);

			if (count($pks))
			{
				$this->setMessage(JText::sprintf($this->text_prefix . '_SELLING_SET_N_OF_N', count($pks), count($psx)));
			}
			else
			{
				$this->setMessage(JText::_($this->text_prefix . '_SELLING_SET_NONE'), 'warning');
			}
		}
		catch (Exception $e)
		{
			$this->setMessage($e->getMessage(), 'warning');

			return false;
		}

		return true;
	}

	/**
	 * Method to manage special listing of one or more existing items via Ajax call.
	 *
	 * @return  void
	 *
	 * @since   1.0.0
	 */
	public function sellerListingAjax()
	{
		try
		{
			if (!JSession::checkToken())
			{
				throw new Exception(JText::_('JINVALID_TOKEN'));
			}

			$cid        = $this->input->post->get('cid', array(), 'array');
			$cat_id     = $this->input->post->getInt('catid');
			$seller_uid = $this->input->post->getInt('seller_uid');
			$remove     = $this->input->post->getInt('remove');
			$cid        = ArrayHelper::toInteger($cid);

			if (count($cid) == 0)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_PRODUCTLISTING_NO_ITEM_SELECTED'));
			}

			if (!$seller_uid)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_PRODUCTLISTING_NO_SELLER_SELECTED'));
			}

			if ($cat_id === null)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_PRODUCTLISTING_NO_CATEGORY_SELECTED'));
			}

			$splCategory = $this->helper->splCategory->getItem($cat_id);

			if ($remove)
			{
				// Automatically renew special listings = 365 days.
				$this->helper->listing->unList($cid, $seller_uid, $cat_id);

				$object = new stdClass;

				$object->seller_uid  = $seller_uid;
				$object->product_ids = $cid;
				$object->listing_ids = array();

				$dispatcher = $this->helper->core->loadPlugins();
				$dispatcher->trigger('onContentAfterSave', array('com_sellacious.productlisting', $object, false));

				$cTitle = $this->helper->splCategory->getFieldValue($cat_id, 'title', 'Basic');

				if (count($cid) == 1)
				{
					$pTitle  = $this->helper->product->loadResult(array('id' => $cid, 'list.select' => 'a.title'));
					$message = JText::sprintf('COM_SELLACIOUS_PRODUCTLISTING_REMOVE_SUCCESS_LABELLED', $cTitle, $pTitle);
				}
				else
				{
					$message = JText::sprintf('COM_SELLACIOUS_PRODUCTLISTING_REMOVE_SUCCESS_PRODUCT_COUNT', $cTitle, count($cid));
				}

				$redirect = null;
			}
			elseif (!$splCategory->fee_amount || !$this->helper->listing->isApplicable($cat_id > 0))
			{
				$listing_ids = array();
				$days        = 365;

				if (!$splCategory->fee_amount)
				{
					$days = 365 * 10;   // 10 Years for Free Spl Category
				}

				// Automatically renew special listings = 365 days.
				foreach ($cid as $product_id)
				{
					$listing_ids[] = $this->helper->listing->extend($product_id, $seller_uid, $cat_id, $days, true);
				}

				$object = new stdClass;

				$object->seller_uid  = $seller_uid;
				$object->product_ids = $cid;
				$object->listing_ids = $listing_ids;

				$dispatcher = $this->helper->core->loadPlugins();
				$dispatcher->trigger('onContentAfterSave', array('com_sellacious.productlisting', $object, false));

				$cTitle = $this->helper->splCategory->getFieldValue($cat_id, 'title', 'Basic');

				if (count($cid) == 1)
				{
					$pTitle  = $this->helper->product->loadResult(array('id' => $cid, 'list.select' => 'a.title'));
					$message = JText::sprintf('COM_SELLACIOUS_PRODUCTLISTING_UPDATE_SUCCESS_LABELLED', $cTitle, $pTitle);
				}
				else
				{
					$message = JText::sprintf('COM_SELLACIOUS_PRODUCTLISTING_UPDATE_SUCCESS_PRODUCT_COUNT', $cTitle, count($cid));
				}

				$redirect = null;
			}
			else
			{
				$this->app->setUserState('com_sellacious.productlisting.products', $cid);
				$this->app->setUserState('com_sellacious.edit.productlisting.data', array('seller_uid' => $seller_uid, 'splcat_id' => $cat_id));

				$message = '';
				$redirect = JRoute::_('index.php?option=com_sellacious&view=productlisting', false);
			}

			$response = array(
				'message'  => $message,
				'data'     => null,
				'status'   => 1,
				'redirect' => $redirect,
			);
		}
		catch (Exception $e)
		{
			$response = array(
				'message' => $e->getMessage(),
				'data'    => null,
				'status'  => 0,
			);
		}

		echo json_encode($response);
		jexit();
	}

	/**
	 * Save the prices and stock
	 *
	 * @return  bool
	 *
	 * @since   1.0.0
	 */
	public function save()
	{
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		$cid   = $this->input->get('cid', array(), 'array');
		$items = $this->input->get('jform', array(), 'array');

		$this->setRedirect($this->getReturnURL());

		if (!$this->helper->access->isSubscribed())
		{
			$this->setMessage(JText::_('COM_SELLACIOUS_ACCESS_PREMIUM_NOT_ALLOWED'), 'error');

			return false;
		}

		if (count($cid) == 0 || count($items) == 0)
		{
			$this->setMessage(JText::_($this->text_prefix . '_NO_ITEM_SELECTED'), 'warning');

			return false;
		}

		$records = array();

		/** @var  SellaciousModelProduct  $model */
		$model = $this->getModel();

		foreach ($items as $item)
		{
			$key = (int) $item['product_id'] . ':' . (int) $item['seller_uid'];

			if (in_array($key, $cid))
			{
				$records[] = $item;
			}
		}

		try
		{
			$model->savePriceAndStock($records);
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
		}

		return true;
	}
}
