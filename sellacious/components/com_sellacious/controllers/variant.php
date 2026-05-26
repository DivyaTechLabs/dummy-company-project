<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
use Joomla\CMS\Form\FormHelper;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\Cache\Record\ProductCacheRecord;
use Sellacious\Price\PriceHelper;

defined('_JEXEC') or die;

/**
 * Variant controller class.
 */
class SellaciousControllerVariant extends SellaciousControllerForm
{
	/**
	 * @var    string  The prefix to use with controller messages.
	 *
	 * @since  1.6
	 */
	protected $text_prefix = 'COM_SELLACIOUS_VARIANT';

	/**
	 * Method to check if you can add a new record.
	 *
	 * Extended classes can override this if necessary.
	 *
	 * @param   array $data An array of input data.
	 *
	 * @return  boolean
	 *
	 * @since   12.2
	 */
	protected function allowAdd($data = array())
	{
		return $this->helper->access->check('variant.create');
	}

	/**
	 * Method to check if you can edit an existing record.
	 *
	 * Extended classes can override this if necessary.
	 *
	 * @param   array   $data  An array of input data.
	 * @param   string  $key   The name of the key for the primary key; default is id.
	 *
	 * @return  boolean
	 *
	 * @since   12.2
	 */
	protected function allowEdit($data = array(), $key = 'id')
	{
		$canDo = AccessHelper::getAllowed('com_sellacious');

		if ($canDo->get('variant.edit'))
		{
			return true;
		}

		return $canDo->get('variant.edit.own') && $this->helper->variant->isOwner(JFactory::getUser()->id, $data['id']);
	}

	/**
	 * Method to get a variant record via Ajax request.
	 *
	 * @return  void
	 *
	 * @since   1.7.0
	 */
	public function getItemAjax()
	{
		// Check for request forgeries.
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		try
		{
			$me  = JFactory::getUser();
			$pk  = $this->input->post->getInt('id');

			$this->helper->core->loadPlugins('sellacious');

			// Fixme: This state value read here may be unreliable at times, not sure!
			// Fixme+ However for now this is only called from product edit context, hence valid.
			$seller_uid = $this->app->getUserState('com_sellacious.edit.product.seller_uid');

			$variant = $this->helper->variant->getItem($pk);
			$price   = $this->helper->variant->getSellerAttributes($variant->id, $seller_uid);
			$product = $this->helper->product->getItem($variant->product_id);

			$filter1 = array(
				'table_name' => 'variants',
				'record_id'  => $variant->id,
				'context'    => 'images',
			);
			$image   = $this->helper->media->getFieldValue($filter1, 'path');

			$filterN = array(
				'list.select' => 'a.id, a.path, a.state, a.original_name',
				'table_name'  => 'variants',
				'context'     => 'images',
				'record_id'   => $variant->id,
			);

			if (isset($variant->params))
			{
				$variant->params = json_decode($variant->params, true);
			}

			$cache = new ProductCacheRecord($product->id);

			$cache->getRecords();

			$variant->fields         = $this->helper->variant->getSpecifications($variant->id, null, true, $product->language);
			$variant->image          = $this->helper->media->getURL($image, true);
			$variant->images         = $this->helper->media->loadObjectList($filterN);
			$variant->price          = $price->price_mod;
			$variant->price_pc       = $price->price_mod_perc;
			$variant->product_title  = $product->title;
			$variant->product_sku    = $product->local_sku;
			$variant->eproducts      = $this->helper->product->getEProductMedia($variant->product_id, $variant->id, $seller_uid);
			$variant->state          = $variant->state != '' ? $variant->state : 1;
			$variant->invalid_reason = $cache->getInvalidReasonsFromCode(sprintf('P%dV%dS%d', $product->id, $variant->id, $seller_uid));

			$dispatcher = JEventDispatcher::getInstance();
			$dispatcher->trigger('onBeforeLoadVariant', array('com_sellacious.variant', &$variant));

			// If allowed then extend with edit form
			// Todo: Decouple this access check from here and layout, probably move to a helper function
			$isNew          = $variant->id == 0;
			$isOwner        = $this->helper->product->isOwner($me->id, $variant->product_id);
			$allowCreate    = $this->helper->access->check('variant.create');
			$allowEdit      = $isNew ? $allowCreate : $this->helper->access->check('variant.edit') || ($isOwner && $this->helper->access->check('variant.edit.own'));
			$allowDelete    = $this->helper->access->check('variant.delete') || ($isOwner && $this->helper->access->check('variant.delete.own'));
			$allowEditState = $this->helper->access->check('variant.edit.state');

			$args = new stdClass;

			$args->variant          = ArrayHelper::fromObject($variant);
			$args->seller_uid       = $seller_uid;
			$args->allow_edit       = $allowEdit;
			$args->allow_create     = $allowCreate;
			$args->allow_delete     = $allowDelete;
			$args->allow_edit_state = $allowEditState;

			$html = JLayoutHelper::render('com_sellacious.product.variant.row', $args);

			$data       = $variant;
			$data->html = preg_replace(array('|[\n\t]|', '|\s+|'), array('', ' '), $html);
			$state      = 1;
			$message    = '';
		}
		catch (Exception $e)
		{
			$data    = null;
			$state   = 0;
			$message = $e->getMessage();
		}

		echo json_encode(array('state' => $state, 'message' => $message, 'data' => $data));

		jexit();
	}

	/**
	 * AJAX Method to get variants and show them in a layout
	 *
	 * @since   2.4.0
	 */
	public function getItemsAjax()
	{
		try
		{
			$product_id = $this->app->input->getInt('product_id');
			$seller_uid = $this->app->input->getInt('seller_uid');
			$list_start = $this->app->input->getInt('list_start');
			$language   = $this->app->input->getString('language');

			$config   = JFactory::getConfig();
			$limit    = $config->get('list_limit', 20);
			$variants = $this->helper->product->getVariants($product_id, true, false, $language, $list_start, $limit);
			$total    = $this->helper->variant->count(array('product_id' => $product_id));

			$cache = new ProductCacheRecord($product_id);

			$cache->getRecords();

			// Process variants
			foreach ($variants as $key => $variant)
			{
				$variant->invalid_reason = $cache->getInvalidReasonsFromCode(sprintf('P%dV%dS%d', $product_id, $variant->id, $seller_uid));

				$variants[$key] = ArrayHelper::fromObject($variant);
			}

			$data = array('variants' => $variants, 'total_variants' => $total, 'product_id' => $product_id, 'seller_uid' => $seller_uid);
			$html = JLayoutHelper::render('com_sellacious.product.variant.rows', (object) $data);

			$list_start += $limit;
			$pageCount  = JText::sprintf('COM_SELLACIOUS_PAGINATION_SHOWING_ITEMS', $list_start, $total);

			echo new JResponseJson(array('html' => $html, 'total' => $total, 'start' => $list_start, 'page_count' => $pageCount));
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}

		jexit();
	}

	/**
	 * AJAX Method to get prices of variants and show them in a layout
	 *
	 * @since   2.4.0
	 */
	public function getPricesAjax()
	{
		try
		{
			$field_name = $this->app->input->getString('field_name');
			$field_id   = $this->app->input->getString('field_id');
			$product_id = $this->app->input->getInt('product_id');
			$seller_uid = $this->app->input->getInt('seller_uid');
			$price_type = $this->app->input->getString('price_type');
			$list_start = $this->app->input->getInt('list_start');

			$item = new stdClass();

			if ($price_type)
			{
				$priceHandler = PriceHelper::getHandler($price_type);
				$priceHandler->processFormData($item, $product_id, $seller_uid);
			}

			$config   = JFactory::getConfig();
			$limit    = $config->get('list_limit', 20);
			$variants = $this->helper->product->getVariants($product_id, true, true, null, $list_start, $limit);
			$total    = $this->helper->variant->count(array('product_id' => $product_id));
			$prices   = isset($item->prices->variants) ? $item->prices->variants : array();
			$decimals = (int) $this->helper->currency->forSeller($seller_uid, 'decimal_places');
			$decimals = $decimals ?: 2;

			// Process variants
			$product = $this->helper->product->getItem($product_id);
			$prices  = ArrayHelper::pivot($prices, 'variant_id');

			foreach ($variants as &$variant)
			{
				$value = ArrayHelper::getValue($prices, $variant->id);
				$value = is_object($value) ? ArrayHelper::fromObject($value) : (array) $value;

				$variant->product_title  = $product->title;
				$variant->product_sku    = $product->local_sku;
				$variant->seller_uid     = $seller_uid;
				$variant->price_mod      = number_format(ArrayHelper::getValue($value, 'price_mod'), $decimals  , '.', '');
				$variant->price_mod_perc = ArrayHelper::getValue($value, 'price_mod_perc', 0, 'int');
				$variant->stock          = ArrayHelper::getValue($value, 'stock', 0, 'int');
				$variant->over_stock     = ArrayHelper::getValue($value, 'over_stock', 0, 'int');
			}

			$formField = array('variants' => $variants, 'name' => $field_name, 'id' => $field_id);
			$layout    = 'com_sellacious.formfield.variantprices.rows';
			$options   = array('client' => 2, 'debug' => 0);

			$html = JLayoutHelper::render($layout, (object) $formField, '', $options);

			$list_start += $limit;
			$pageCount  = JText::sprintf('COM_SELLACIOUS_PAGINATION_SHOWING_ITEMS', $list_start, $total);

			echo new JResponseJson(array('html' => $html, 'total' => $total, 'start' => $list_start, 'page_count' => $pageCount));
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}

		jexit();
	}

	/**
	 * AJAX method to check whether a field is unique or not
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function validateUniqueFieldAjax()
	{
		try
		{
			if (!JSession::checkToken('request'))
			{
				throw new Exception(JText::_('JINVALID_TOKEN'));
			}

			$data  = new Registry($this->input->get('jform', array(), 'Array'));
			$group = $this->input->get('uniquefield_group', '', 'string');
			$name  = $this->input->get('uniquefield_name', '', 'string');
			$value = trim($this->input->get('uniquefield_value', '', 'string'));

			/** @var SellaciousModelVariant $model */
			$model = $this->getModel();
			$form  = $model->getForm();
			$field = $form->getFieldXml($name, $group);

			if ($field)
			{
				$type = (string) $field['validate'];
				$rule = FormHelper::loadRuleType($type);

				if ($rule)
				{
					$valid = $rule->test($field, $value, $group, $data, $form);
				}
			}

			$response = new JResponseJson('');
		}
		catch (Exception $e)
		{
			$response = new JResponseJson($e);
		}

		echo $response;
		jexit();
	}

	/**
	 * Method to change state of a variant via Ajax request.
	 *
	 * @return  void
	 */
	public function changeStateAjax()
	{
		// Check for request forgeries.
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		$pk      = $this->input->post->getInt('id');
		$publish = $this->input->post->getInt('state');
		/** @var \SellaciousModelVariant $model */
		$model = $this->getModel('Variant');

		try
		{
			$pks = array($pk);
			$model->publish($pks, $publish);
			$state   = 1;
			$message = JText::plural($this->text_prefix . '_' . ($publish == 1 ? 'PUBLISH' : 'UNPUBLISH') . '_SUCCESS_N', 1);
		}
		catch (Exception $e)
		{
			$variant = null;
			$state   = 0;
			$message = JText::sprintf($this->text_prefix . '_' . ($publish == 1 ? 'PUBLISH' : 'UNPUBLISH') . '_FAILED', $e->getMessage());
		}

		echo json_encode(array('state' => $state, 'message' => $message, 'data' => null));

		jexit();
	}

	/**
	 * Method to get a variant record via Ajax request.
	 *
	 * @return  void
	 */
	public function deleteAjax()
	{
		// Check for request forgeries.
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		$pk = $this->input->post->getInt('id');

		try
		{
			$this->helper->variant->delete($pk);
			$state   = 1;
			$message = JText::plural($this->text_prefix . '_REMOVE_SUCCESS_N', 1);;
		}
		catch (Exception $e)
		{
			$variant = null;
			$state   = 0;
			$message = JText::sprintf($this->text_prefix . '_REMOVE_FAILED', $e->getMessage());
		}

		echo json_encode(array('state' => $state, 'message' => $message, 'data' => null));

		jexit();
	}

	/**
	 * Method to cancel an edit.
	 *
	 * @param  string  $key  The name of the primary key of the URL variable.
	 *
	 * @return  boolean  True if access level checks pass, false otherwise.
	 *
	 * @since   12.2
	 */
	public function cancel($key = null)
	{
		if (!parent::cancel($key))
		{
			return false;
		}

		$model = $this->getModel();

		$variantId = $model->getState('variant.id');
		$productId = $model->getState('variant.productId');
		$sellerUid = $model->getState('variant.sellerUid');

		$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=variant&layout=close&id=' . $variantId . '&product_id=' . $productId . '&seller_uid=' . $sellerUid, false));

		return true;
	}

	/**
	 * Function that allows child controller access to model data
	 * after the data has been saved.
	 *
	 * @param   JModelLegacy  $model      The data model object
	 * @param   array         $validData  The validated data
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function postSaveHook(JModelLegacy $model, $validData = array())
	{
		$task = $this->getTask();

		$variantId = $model->getState('variant.id');
		$productId = $model->getState('variant.productId');
		$sellerUid = $model->getState('variant.sellerUid');

		if ($task == 'apply' || $task == 'save2copy' || $task == 'quicksave')
		{
			$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=variant&layout=apply&id=' . $variantId . '&product_id=' . $productId . '&seller_uid=' . $sellerUid, false));
		}
		else
		{
			$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=variant&layout=close&id=' . $variantId . '&product_id=' . $productId . '&seller_uid=' . $sellerUid, false));
		}

		parent::postSaveHook($model, $validData);
	}

	/**
	 * Method to quick save a record without updating cache.
	 *
	 * @param   string  $key     The name of the primary key of the URL variable.
	 * @param   string  $urlVar  The name of the URL variable if different from the primary key (sometimes required to avoid router collisions).
	 *
	 * @return  boolean  True if successful, false otherwise.
	 *
	 * @since   2.4.6
	 */
	public function quickSave($key = null, $urlVar = null)
	{
		// Check for request forgeries.
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		try {
			$this->app->setUserState('quickSave', true);
			$saved = parent::save($key, $urlVar);

			$this->app->enqueueMessage(JText::sprintf('COM_SELLACIOUS_SAVE_CACHE_REBUILD_NOTICE'), 'warning');

			return $saved;
		} catch (Exception $e) {
			$this->setMessage($e->getMessage(), 'error');

			return false;
		}
	}
}
