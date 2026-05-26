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
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Sellacious\Access\AccessHelper;
use Sellacious\Toolbar\ToolbarHelper;

/**
 * View to edit
 *
 * @property int counter
 */
class SellaciousViewProduct extends SellaciousViewForm
{
	/** @var  string */
	protected $action_prefix = 'product';

	/** @var  string */
	protected $view_item = 'product';

	/** @var  string */
	protected $view_list = 'products';

	/** @var  array */
	protected $variants;

	/**
	 * Display the view
	 *
	 * @param  string $tpl
	 *
	 * @return mixed
	 * @throws Exception
	 */
	public function display($tpl = null)
	{
		try
		{
			$this->state = $this->get('State');
			$this->form  = $this->get('Form');

			if (!$this->form) throw new Exception(implode('<br>', $this->get('Errors')));

			$item       = $this->form->getData();
			$this->item = $item instanceOf Registry ? $item : new Registry;
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');

			return false;
		}

		return parent::display($tpl);
	}

	/**
	 * Add the page title and toolbar.
	 */
	protected function addToolbar()
	{
		$isNew = $this->item->get('id') == 0;

		$this->setPageTitle();

		$me    = JFactory::getUser();
		$canDo = AccessHelper::getAllowed('com_sellacious');

		$allowCreate = $canDo->some(array('product.create', 'product.create.own'));

		$actionsA = array('product.edit', 'product.edit.related', 'product.edit.seo', 'listing.create', 'listing.edit');
		$actionsO = array('product.edit.own', 'product.edit.related.own', 'product.edit.seo.own', 'listing.create.product.own', 'listing.edit.product.own');
		$actionsS = array('listing.create.own', 'listing.edit.own');

		$allowEdit = $canDo->some($actionsA) ||
			($canDo->some($actionsO) && $this->helper->product->isOwner($me->id, $this->item->get('id'), $this->item->get('basic.owned_by'), $this->item->get('basic.manufacturer_id'))) ||
			($canDo->some($actionsS) && $this->item->get('seller_uid') == $me->id);

		if ($isNew ? $allowCreate : $allowEdit)
		{
			ToolBarHelper::apply('product.apply', 'JTOOLBAR_APPLY');
			ToolBarHelper::apply('product.quickSave', 'COM_SELLACIOUS_QUICK_SAVE');
			ToolBarHelper::save('product.save', 'JTOOLBAR_SAVE');
		}

		if ($allowCreate)
		{
			ToolBarHelper::custom('product.save2new', 'save-new.png', 'save-new_f2.png', 'JTOOLBAR_SAVE_AND_NEW', false);
		}

		ToolBarHelper::cancel('product.cancel', $isNew ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');
	}

	/**
	 * To set the document page title based on appropriate logic.
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function setPageTitle()
	{
		$isNew  = $this->item->get('id') == 0;
		$title  = JText::_(strtoupper($this->getOption() . '_TITLE_' . $this->getName()));
		$pTitle = $this->item->get('basic.title');
		$pTitle = $pTitle ? ': ' . $pTitle : '';
		$title  = $isNew ? $title : $title . $pTitle;

		JToolBarHelper::title($title, 'file');

		$this->document->setTitle($this->app->get('sitename') . ' - ' . strip_tags($title));
	}
}
