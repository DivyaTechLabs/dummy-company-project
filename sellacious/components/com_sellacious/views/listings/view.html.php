<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Toolbar\Button\ConfirmButton;
use Sellacious\Toolbar\Button\StandardButton;
use Sellacious\Toolbar\ButtonGroup;
use Sellacious\Toolbar\Toolbar;
use Sellacious\Toolbar\ToolbarHelper;
use Sellacious\User\User;

defined('_JEXEC') or die;

/**
 * View class for a list of listings.
 *
 * @since  1.0.0
 */
class SellaciousViewListings extends SellaciousViewList
{
	/**
	 * @var  string
	 *
	 * @since   1.4.7
	 */
	protected $action_prefix = 'product';

	/**
	 * @var  string
	 *
	 * @since   1.4.7
	 */
	protected $view_item = 'product';

	/**
	 * @var  string
	 *
	 * @since   1.4.7
	 */
	protected $view_list = 'listings';

	/**
	 * @var  string
	 *
	 * @since   1.6.0
	 */
	var $languages = array();

	/**
	 * @var  boolean
	 *
	 * @since   2.4.0
	 */
	var $hasSplCategories = false;

	/**
	 * Display the view
	 *
	 * @param   string  $tpl  The name of the template file to parse; automatically searches through the template paths.
	 *
	 * @return  mixed
	 *
	 * @throws  Exception
	 *
	 * @since   1.6.0
	 */
	public function display($tpl = null)
	{
		$defLanguage = JFactory::getLanguage();
		$tag         = $defLanguage->getTag();
		$languages   = JLanguageHelper::getContentLanguages();

		$this->languages = array_filter($languages, function ($item) use ($tag){
			return ($item->lang_code != $tag);
		});

		return parent::display($tpl);
	}

	/**
	 * Add the page title and the toolbar.
	 *
	 * @since   1.0.0
	 */
	protected function addToolbar()
	{
		$this->setPageTitle();

		$canDo   = AccessHelper::getAllowed('com_sellacious');
		$toolbar = Toolbar::getInstance();

		if (count($this->items))
		{
			if ($this->_layout == 'bulk')
			{
				if (!$this->helper->access->isSubscribed())
				{
					if ($this->helper->core->getLicense('free_forever'))
					{
						$this->app->enqueueMessage(JText::_('COM_SELLACIOUS_PREMIUM_FEATURE_NOTICE_INVENTORY_MANAGER'), 'premium');
					}
					else
					{
						$this->app->enqueueMessage(JText::_('COM_SELLACIOUS_PREMIUM_FEATURE_NOTICE_INVENTORY_MANAGER_TRIAL'), 'premium');
					}
				}
				elseif ($canDo->some(array('listing.edit', 'listing.edit.product.own', 'listing.edit.own')))
				{
					ToolBarHelper::addNew('listings.save', 'JTOOLBAR_APPLY', true);

					$config = ConfigHelper::getInstance('com_sellacious');

					if ($config->get('multi_variant'))
					{
						ToolBarHelper::custom('variants.manage', 'edit', 'edit', 'COM_SELLACIOUS_PRODUCTS_VARIANTS_BUTTON', true);
					}
				}
			}
			else
			{
				$gState = new ButtonGroup('state', 'COM_SELLACIOUS_BUTTON_GROUP_BULK_OPTIONS');

				$toolbar->appendGroup($gState);

				if ($canDo->some(array('listing.edit.state', 'listing.edit.state.product.own', 'listing.edit.state.own')))
				{
					$gState->appendButton(new StandardButton('publish', 'COM_SELLACIOUS_PRODUCTS_SELLING_ENABLE', $this->view_list . '.setSelling', true));
					$gState->appendButton(new StandardButton('unpublish', 'COM_SELLACIOUS_PRODUCTS_SELLING_DISABLE', $this->view_list . '.setNotSelling', true));
				}

				if ($canDo->some(array('listing.delete', 'listing.delete.product.own', 'listing.delete.own')))
				{
					$msg = JText::_('COM_SELLACIOUS_LISTINGS_CONFIRM_DELETE');

					$gState->appendButton(new ConfirmButton($msg, 'delete', 'COM_SELLACIOUS_PRODUCTS_SELLING_DELETE', $this->view_list . '.deleteListing', true));
				}

				// Todo: verify permissions usage for this
				if ($this->helper->listing->isApplicable())
				{
					ToolBarHelper::custom('listings.listing', 'edit.png', 'edit.png', 'COM_SELLACIOUS_PRODUCTS_LISTING_BUTTON', true);
				}

				if ($canDo->some(array('product.list', 'product.list.own')))
				{
					ToolbarHelper::drawer('index.php?option=com_sellacious&view=productsearch', 'search', 'COM_SELLACIOUS_PRODUCTS_SEARCH_BY_UNIQUE_FIELDS_BUTTON');
				}
			}
		}
	}

	/**
	 * Get a form object for the bulk editor view
	 *
	 * @param   int  $index  The repeat index
	 *
	 * @return  JForm
	 *
	 * @since   1.0.0
	 */
	public function getRepeatableForm($index)
	{
		$form = JForm::getInstance('com_sellacious.products.row', 'product_bulk_price', array('control' => 'jform'));

		$me     = JFactory::getUser();
		$canDo  = AccessHelper::getAllowed('com_sellacious');
		$canLA  = $canDo->some(array('listing.create', 'listing.edit'));
		$canLPO = $canDo->some(array('listing.create.product.own', 'listing.edit.product.own'));
		$canLO  = $canDo->some(array('listing.create.own', 'listing.edit.own'));

		if ($form instanceof JForm)
		{
			$item = ArrayHelper::getValue($this->items, $index);

			$form->repeatCounter = $index;

			$isOwner = $this->helper->product->isOwner($me->id, $item->product_id);
			$canEdit = $canLA || ($canLPO && $isOwner) || ($canLO && $item->seller_uid == $me->id);

			if (!$this->helper->access->isSubscribed() || !$canEdit)
			{
				$form->setFieldAttribute('stock', 'readonly', 'true');
			}

			$data = new stdClass;

			$data->seller_uid = $item->seller_uid;
			$data->stock      = $item->stock;

			$form->bind($data);
		}

		return $form;
	}

	/**
	 * Method to prepare data/view before rendering the display.
	 * Child classes can override this to alter view object before actual display is called.
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function prepareDisplay()
	{
		$filter        = array('list.select' => 'a.id, a.title, a.usergroups', 'list.where' => array('a.state = 1', 'a.level > 0'), 'list.order' => 'a.lft');
		$splCategories = $this->helper->splCategory->loadObjectList($filter);

		$user   = User::getInstance();
		$groups = $user->getAuthorisedGroups();

		foreach ($this->items as $item)
		{
			$availableSplCategories = array();

			foreach ($splCategories as $splCategory)
			{
				$userGroups = isset($splCategory->usergroups) ? json_decode($splCategory->usergroups) : array();
				$active = in_array($splCategory->id, $item->spl_categories);

				if ((empty($userGroups) || !empty(array_intersect($userGroups, $groups)) || $user->authorise('app.admin')))
				{
					$splCategory->isDisabled  = false;
					$this->hasSplCategories   = true;
					$availableSplCategories[] = $splCategory;
				}
				elseif ($active)
				{
					$splCategory->isDisabled  = true;
					$this->hasSplCategories   = true;
					$availableSplCategories[] = $splCategory;
				}
			}

			$item->availableSplCategories = $availableSplCategories;
		}

		parent::prepareDisplay();
	}
}
