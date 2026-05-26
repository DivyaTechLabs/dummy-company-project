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
use Joomla\CMS\Response\JsonResponse;
use Sellacious\Access\AccessHelper;
use Sellacious\Cache\CacheHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Media\MediaCleanup;
use Sellacious\Media\MediaIndexHelper;
use Sellacious\TestMode\TestModeHelper;

defined('_JEXEC') or die;

class SellaciousController extends SellaciousControllerBase
{
	/**
	 * Constructor.
	 *
	 * @param   array $config An optional associative array of configuration settings.
	 *
	 * @throws  Exception
	 *
	 * @see     JControllerLegacy
	 *
	 * @since   1.0.0
	 */
	public function __construct(array $config = array())
	{
		parent::__construct($config);

		$this->registerTask('refreshTableAndMedia', 'systemAutofix');
	}

	/**
	 * Method to display a view.
	 *
	 * @param   bool   $cacheable  if true, the view output will be cached
	 * @param   mixed  $urlparams  An array of safe url parameters and their variable types,
	 *                             for valid values see {@link JFilterInput::clean()}.
	 *
	 * @return  JControllerLegacy  This object to support chaining.
	 * @since   1.5
	 */
	public function display($cacheable = false, $urlparams = false)
	{
		$view = $this->input->get('view', 'dashboard');
		$this->input->set('view', $view);

		if (!$this->helper->core->isRegistered())
		{
			$this->input->set('tmpl', 'component');
			$this->input->set('view', 'activation');
		}
		elseif (!$this->helper->core->isConfigured())
		{
			$this->input->set('tmpl', 'component');
			$this->input->set('view', 'setup');
		}
		elseif (!$this->canView())
		{
			$tmpl   = $this->input->get('tmpl', null);
			$suffix = !empty($tmpl) ? '&tmpl=' . $tmpl : '';
			$return = JRoute::_('index.php?option=com_sellacious' . $suffix, false);

			if ($tmpl != 'raw')
			{
				$this->setRedirect($return);

				JLog::add(JText::_('COM_SELLACIOUS_ACCESS_NOT_ALLOWED'), JLog::WARNING, 'jerror');
			}

			return $this;
		}

		return parent::display($cacheable, $urlparams);
	}

	/**
	 * Checks whether a user can see this view.
	 *
	 * @return  bool
	 *
	 * @since   1.6
	 */
	protected function canView()
	{
		$view   = $this->input->get('view', 'dashboard');
		$layout = $this->input->get('layout');
		$format = $this->input->get('format');
		$id     = $this->input->getInt('id', null);
		$basic  = array(
			'option' => 'com_sellacious',
			'view'   => $view,
			'layout' => $layout,
			'format' => $format,
		);
		$query  = $this->input->get->getArray();
		$query  = array_merge($basic, $query);

		if ($layout == 'edit')
		{
			$editId = $this->app->getUserState('com_sellacious.edit.' . $view . '.id');

			if ($id === null && $editId)
			{
				$query['id'] = $editId;

				// We should allow default edit id if not set in Request URI
				$this->app->redirect(JRoute::_('index.php?' . http_build_query($query), false));
			}

			if ($editId != $id)
			{
				/**
				 * Somehow the person just went to the form - we don't allow that.
				 * But instead of stopping him just switch the context
				 * if already editing something else, clear it from session to prevent data in new form
				 */
				$query['id'] = $id;
				$this->app->setUserState('com_sellacious.edit.' . $view . '.id', $id);
				$this->app->setUserState('com_sellacious.edit.' . $view . '.data', null);
				$this->app->redirect(JRoute::_('index.php?' . http_build_query($query), false));
			}
		}

		$canDo = AccessHelper::getAllowed('com_sellacious');

		/**
		 * Todo: Below we assume all (backend) singular views to be edit layout only.
		 * Todo: This may not be true. 'create' etc permissions need to be checked too.
		 */
		switch ($view)
		{
			case 'accountrequest':
				$allow = $canDo->get('fbp.accountrequest.view');
				break;
			case 'accountrequests':
				$allow = $canDo->get('fbp.accountrequest.list');
				break;
			case 'addresspresets':
				$allow = $canDo->some(array('addresspreset.list', 'addresspreset.list.own'));
				break;
			case 'addresspreset':
				$allow = $canDo->some(array('addresspreset.create', 'addresspreset.edit', 'addresspreset.edit.own'));
				break;
			case 'order':
			case 'productlisting':
			case 'variants':
			case 'dashboard':
				$allow = true;
				break;
			case 'coupons':
				$allow = $canDo->some(array('coupon.list', 'coupon.list.own'));
				break;
			case 'coupon':
				$allow = $canDo->some(array('coupon.create', 'coupon.edit', 'coupon.edit.own'));
				break;
			case 'orders':
			case 'orderitems':
			case 'orderstatusform':
			case 'paymentstatusform':
				$allow = $canDo->some(array('order.list', 'order.list.own'));
				break;
			case 'rmarequest':
				$allow = $canDo->some(array('rmarequest.edit', 'rmarequest.edit.own'));
				break;
			case 'rmarequests':
				$allow = $canDo->some(array('rmarequest.list', 'rmarequest.list.own'));
				break;
			case 'products':
			case 'productsearch':
				$allow = $canDo->some(array('product.list', 'product.list.own'));
				break;
			case 'listings':
				$allow = $canDo->some(array('listing.list', 'listing.list.product.own', 'listing.list.own'));
				break;
			case 'productbuttons':
				$allow = $canDo->some(array('productbutton.list', 'productbutton.list.own'));
				break;
			case 'productbutton':
				$allow = $canDo->some(array('productbutton.create', 'productbutton.edit', 'productbutton.edit.own'));
				break;
			case 'product':
			case 'productmedia':
				$allow = $canDo->some(array(
					'product.edit',
					'product.edit.related',
					'product.edit.seo',

					'product.edit.own',
					'product.edit.related.own',
					'product.edit.seo.own',

					'listing.create',
					'listing.create.product.own',
					'listing.create.own',

					'listing.edit',
					'listing.edit.product.own',
					'listing.edit.own',
				));
				break;
			case 'ratings':
				$allow = $canDo->some(array('rating.list', 'rating.list.own'));
				break;
			case 'rating':
				$allow = false;
				break;
			case 'mailqueue':
				$allow = $canDo->some(array('mailqueue.list', 'mailqueue.list.own'));
				break;
			case 'activation':
				$allow = AccessHelper::allow('app.manage');
				break;
			case 'setup':
			case 'setting':
			case 'config':
				$allow = AccessHelper::allow('config.edit');
				break;
			case 'emailtemplate':
				$allow = $canDo->some(array('emailtemplate.edit', 'emailtemplate.edit.options'));
				break;
			case 'emailtemplates':
				$allow = $canDo->get('emailtemplate.list');
				break;
			case 'questions':
				$allow = $canDo->some(array('question.list', 'question.list.own'));
				break;
			case 'question':
				$allow = $canDo->some(array('question.create', 'question.edit', 'question.edit.own'));
				break;
			case 'location':
				$allow = $canDo->some(array('location.create', 'location.edit'));
				break;
			case 'locations':
				$allow = $canDo->get('location.list');
				break;
			case 'licenses':
				$allow = $canDo->get('license.list');
				break;
			case 'inventorylog':
				$allow = $canDo->get('inventorylog.list');
				break;
			case 'license':
				$allow = $canDo->some(array('license.create', 'license.edit'));
				break;
			case 'permissions':
				$allow = AccessHelper::allow('permissions.edit');
				break;
			case 'categories':
			case 'commissions':
				$allow = $canDo->get('category.list');
				break;
			case 'category':
				$allow = $canDo->some(array('category.create', 'category.edit'));
				break;
			case 'shoprule':
			case 'shoprules':
				$allow = $canDo->some(array('shoprule.list', 'shoprule.list.own'));
				break;
			case 'splcategories':
				$allow = $canDo->get('splcategory.list');
				break;
			case 'splcategory':
				$allow = $canDo->some(array('splcategory.create', 'splcategory.edit'));
				break;
			case 'fields':
				$allow = $canDo->get('field.list');
				break;
			case 'field':
				$allow = $canDo->some(array('field.create', 'field.edit'));
				break;
			case 'listingtypes':
				$allow = $canDo->some(array('listingtype.list', 'listingtype.list.own'));
				break;
			case 'listingtype':
				$allow = $canDo->some(array('listingtype.edit', 'listingtype.edit.own'));
				break;
			case 'currencies':
				$allow = $canDo->get('currency.list');
				break;
			case 'currency':
				$allow = $canDo->some(array('currency.create', 'currency.edit'));
				break;
			case 'users':
				$allow = $canDo->get('user.list');
				break;
			case 'user':
				$allow = $canDo->some(array('user.create', 'user.edit'));
				break;
			case 'useragreement':
			case 'profile':
				$allow = $canDo->some(array('user.edit', 'user.edit.own'));
				break;
			case 'variant':
				$allow = $canDo->some(array('variant.create', 'variant.edit', 'variant.edit.own'));
				break;
			case 'shippingrules':
				$allow = $canDo->some(array('shippingrule.list', 'shippingrule.list.own'));
				break;
			case 'shippingrule':
				$allow = $canDo->some(array('shippingrule.create', 'shippingrule.edit', 'shippingrule.edit.own'));
				break;
			case 'statuses':
				$allow = $canDo->get('status.list');
				break;
			case 'status':
				$allow = $canDo->some(array('status.create', 'status.edit'));
				break;
			case 'relatedproductgroup':
				$allow = $canDo->some(array('relatedproductgroup.create', 'relatedproductgroup.edit'));
				break;
			case 'relatedproductgroups':
				$allow = $canDo->some(array('relatedproductgroup.list', 'relatedproductgroup.list.own'));
				break;
			case 'transactions':
				$allow = $canDo->some(array('transaction.list', 'transaction.list.own'));
				break;
			case 'transaction':
				$allow = $canDo->some(array('transaction.withdraw.direct', 'transaction.withdraw.direct.own', 'transaction.withdraw.gateway', 'transaction.withdraw.gateway.own', 'transaction.addfund.direct', 'transaction.addfund.direct.own', 'transaction.addfund.gateway', 'transaction.addfund.gateway.own'));
				break;
			case 'messages':
				$allow = $canDo->some(array('message.list', 'message.list.own'));
				break;
			case 'message':
				$allow = $canDo->some(array('message.create', 'message.create.bulk', 'message.reply', 'message.reply.own'));
				break;
			case 'downloads':
				$allow = $canDo->some(array('download.list', 'download.list.own'));
				break;
			case 'paymentmethods':
				$allow = $canDo->some(array('paymentmethod.list', 'paymentmethod.list.own'));
				break;
			case 'paymentmethod':
				$allow = $canDo->some(array('paymentmethod.create', 'paymentmethod.edit', 'paymentmethod.edit.own'));
				break;
			case 'manufacturers':
				$allow = $canDo->some(array('manufacturer.alias', 'manufacturer.alias.own'));
				break;
			default:
				$allow = false;
		}

		return $allow;
	}

	/**
	 * Rebuild backoffice menu from the xml
	 *
	 * @since   1.5.0
	 */
	public function rebuildMenu()
	{
		$this->setRedirect(JRoute::_('index.php?option=com_sellacious'));

		if (AccessHelper::allow('app.manage'))
		{
			$this->helper->core->rebuildMenu(true);
		}
	}

	/**
	 * Refresh the media from folders into our media table.
	 * Rebuild the nested set tree for all nested structured sellacious tables.
	 *
	 * @return  bool
	 *
	 * @since   1.6.1
	 */
	public function systemAutofix()
	{
		$this->checkToken();

		$this->setRedirect($this->getReturnURL());

		$cleanup = new MediaCleanup;

		try
		{
			$cleanup->execute();
		}
		catch (Exception $e)
		{
			$this->app->enqueueMessage($e->getMessage(), 'error');
		}

		// Table: #__sellacious_category_types
		// Table: #__sellacious_permissions
		// Table: #__sellacious_messages (removed)

		try
		{
			// Table: #__sellacious_categories
			/** @var  SellaciousTableCategory $table */
			$table = JTable::getInstance('Category', 'SellaciousTable');
			$table->rebuild();
		}
		catch (Exception $e)
		{
			$this->app->enqueueMessage($e->getMessage(), 'error');
		}

		try
		{
			// Table: #__sellacious_fields
			/** @var  SellaciousTableField $table */
			$table = JTable::getInstance('Field', 'SellaciousTable');
			$table->rebuild();
		}
		catch (Exception $e)
		{
			$this->app->enqueueMessage($e->getMessage(), 'error');
		}

		try
		{
			// Table: #__sellacious_shoprules
			/** @var  SellaciousTableShopRule $table */
			$table = JTable::getInstance('ShopRule', 'SellaciousTable');
			$table->rebuild();
		}
		catch (Exception $e)
		{
			$this->app->enqueueMessage($e->getMessage(), 'error');
		}

		try
		{
			// Table: #__sellacious_splcategories
			/** @var  SellaciousTableSplCategory $table */
			$table = JTable::getInstance('SplCategory', 'SellaciousTable');
			$table->rebuild();
		}
		catch (Exception $e)
		{
			$this->app->enqueueMessage($e->getMessage(), 'error');
		}

		// Fix products alias
		$filters  = array('list.select' => 'a.id');
		$iterator = $this->helper->product->getIterator($filters);

		foreach ($iterator as $obj)
		{
			$table = SellaciousTable::getInstance('Product');

			try
			{
				$table->load($obj->id);

				$value = $table->alias;

				$table->check();

				if ($value != $table->alias)
				{
					$table->store();
				}
			}
			catch (Exception $e)
			{
				// Ignore
			}
		}

		// Fix variants alias
		$filters  = array('list.select' => 'a.id');
		$iterator = $this->helper->variant->getIterator($filters);

		foreach ($iterator as $obj)
		{
			$table = SellaciousTable::getInstance('Variant');

			try
			{
				$table->load($obj->id);

				$value = $table->alias;

				$table->check();

				if ($value !== $table->alias)
				{
					$table->store();
				}
			}
			catch (Exception $e)
			{
				// Ignore
			}
		}

		$this->executeMediaIndexCli();

		$this->setMessage(JText::_('COM_SELLACIOUS_REFRESH_SUCCESS'));

		return true;
	}

	/**
	 * Launch media indexing
	 *
	 * @return  bool
	 *
	 * @since   2.5.2
	 */
	protected function executeMediaIndexCli()
	{
		$now     = JFactory::getDate();
		$ts      = $now->format('Ymd-His');
		$config  = JFactory::getConfig();
		$logfile = $config->get('tmp_path') . '/index-media-logs/' . $now->format('Y-m-d') . '/s-index-media-' . $now->format('His') . '.log';

		if (ConfigHelper::hasCli() && ConfigHelper::hasExec())
		{
			$userId     = JFactory::getUser()->id;
			$history    = $config->get('tmp_path') . '/s-index-media.log';
			$config     = JFactory::getConfig();
			$executable = $config->get('php_executable', 'php');
			$script     = escapeshellarg(JPATH_SELLACIOUS . '/cli/sellacious_index_media.php');
			$logfileE   = escapeshellarg($logfile);
			$rootUri    = escapeshellarg(rtrim(JUri::root(), '/'));

			if (!JFolder::exists(dirname($logfile)))
			{
				JFolder::create(dirname($logfile));
			}

			file_put_contents($logfile, '');

			if (IS_WIN)
			{
				$CMD = "{$executable} {$script} --user={$userId} --siteurl={$rootUri} --log={$logfileE} > {$logfileE}";

				$pid = shell_exec($CMD);
			}
			else
			{
				$CMD = "{$executable} {$script} --user={$userId} --siteurl={$rootUri} --log={$logfileE} > {$logfileE} 2> {$logfileE} & echo \$!";

				$pid = exec($CMD);
			}

			if ($pid)
			{
				$this->app->setUserState('com_sellacious.index.media.state.pid', $pid);

				$entry = array('TS' => $ts, 'PID' => $pid, 'LOG' => basename($logfile));

				file_put_contents($history, json_encode($entry) . PHP_EOL, FILE_APPEND);

				$this->setMessage(JText::_('COM_SELLACIOUS_PRODUCTS_INDEX_MEDIA_STARTED'));

				return true;
			}
			else
			{
				$this->setMessage(JText::_('COM_SELLACIOUS_PRODUCTS_INDEX_MEDIA_FAILED'));

				return false;
			}
		}
		else
		{
			set_time_limit(0);

			MediaIndexHelper::startIndexers($logfile);

			$this->setMessage(JText::_('COM_SELLACIOUS_PRODUCTS_INDEX_MEDIA_SUCCESS'));

			return true;
		}
	}

	/**
	 * Index file paths for case-insensitive search.
	 *
	 * @return  bool
	 *
	 * @since   2.5.1
	 */
	public function indexFilePaths()
	{
		$this->checkToken();

		$this->setRedirect($this->getReturnURL());

		$this->executeMediaIndexCli();

		return true;
	}

	/**
	 * Check whether a cache process is running in the background
	 *
	 * @return  void
	 *
	 * @since   1.6.1
	 */
	public function checkCacheAjax()
	{
		$state = CacheHelper::isRunning();

		if ($state)
		{
			$data = array('state' => 2, 'message' => 'Cache is running', 'data'  => null);
		}
		else
		{
			$data = array('state' => 1, 'message' => 'Cache is not running', 'data'  => null);
		}

		echo json_encode($data);

		jexit();
	}

	/**
	 * Check whether a indexing of media process is running in the background
	 *
	 * @return  void
	 *
	 * @since   2.5.2
	 */
	public function checkIndexingMediaAjax()
	{
		if (MediaIndexHelper::isIndexingRunning())
		{
			$data = array('state' => 2, 'message' => 'Media indexing is running', 'data'  => null);
		}
		else
		{
			$data = array('state' => 1, 'message' => 'Media indexing is not running', 'data'  => null);
		}

		echo json_encode($data);

		jexit();
	}

	/**
	 * Save Joomla Configuration
	 *
	 * @return  void
	 *
	 * @since   1.7.0
	 */
	public function saveConfig()
	{
		try
		{
			if (!$this->checkToken('post', false))
			{
				throw new Exception(JText::_('JINVALID_TOKEN_NOTICE'));
			}

			$config = $this->input->get('config', array(), 'Array');
			$this->helper->config->saveJConfig($config);

			echo new JsonResponse(true);
		}
		catch (Exception $e)
		{
			echo new JsonResponse($e);
		}

		jexit();
	}

	/**
	 * Set backoffice in TEST mode
	 *
	 * @since   2.4.0
	 */
	public function setTestModeAjax()
	{
		try
		{
			if (!$this->checkToken('post', false))
			{
				throw new Exception(JText::_('JINVALID_TOKEN_NOTICE'));
			}

			$test_mode = $this->input->getInt('test_mode', 0);
			TestModeHelper::set($test_mode);

			$message = $test_mode ? JText::_('COM_SELLACIOUS_TEST_MODE_ENABLED_SUCCESS') : JText::_('COM_SELLACIOUS_TEST_MODE_DISABLED_SUCCESS');

			echo new JsonResponse(true, $message);
		}
		catch (Exception $e)
		{
			echo new JsonResponse($e);
		}

		jexit();
	}
}
