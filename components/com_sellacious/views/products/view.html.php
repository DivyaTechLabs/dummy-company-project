<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

use Joomla\CMS\Menu\MenuItem;
use Joomla\Registry\Registry;
use Sellacious\SEO\MetaTag\PageMetaHelper;

JLoader::register('ProductsHelper', dirname(dirname(__DIR__)) . '/helpers/ProductsHelper.php');

/**
 * View class for a list of categories.
 *
 * @since  1.0.0
 */
class SellaciousViewProducts extends SellaciousView
{
	/**
	 * @var  JObject
	 *
	 * @since  1.0.0
	 */
	protected $state;

	/**
	 * @var  Registry
	 *
	 * @since  1.0.0
	 */
	public $viewOpts;

	/**
	 * Display the view
	 *
	 * @param   string  $tpl  The sub-layout
	 *
	 * @return  mixed
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function display($tpl = null)
	{
		$this->getOpts();

		$catid = $this->state->get('filter.category_id', 0);

		// This class is extended by manufacturer view which handles things differently
		if (!$catid && $this->getName() === 'products' && $this->_layout === 'default')
		{
			$this->app->redirect(JRoute::_('index.php?option=com_sellacious&view=categories', false), 301);
		}

		if (count($errors = $this->get('Errors')))
		{
			JLog::add(implode("\n", $errors), JLog::WARNING, 'jerror');

			return false;
		}

		$pageMeta   = PageMetaHelper::getHandler('category', $catid);
		$isProducts = $this->getName() == 'products';

		if ($isProducts)
		{
			if ($categoryMeta = $this->getCategoryMeta())
			{
				if ($metakey = $categoryMeta->get('metakey'))
				{
					$this->document->setMetaData('keywords', $metakey);
				}
				else
				{
					$this->document->setMetaData('keywords', $pageMeta->generateMetaKey());
				}

				if ($metadesc = $categoryMeta->get('metadesc'))
				{
					$this->document->setMetaData('description', $metadesc);
				}
				else
				{
					$this->document->setMetaData('description', $pageMeta->generateMetaDesc());
				}
			}
			else
			{
				$this->document->setMetaData('keywords', $pageMeta->generateMetaKey());
				$this->document->setMetaData('description', $pageMeta->generateMetaDesc());
			}

			$this->document->setTitle($pageMeta->generateTitle());
		}

		if ($nofollow = $this->helper->category->noFollowProductsMeta($catid))
		{
			$this->document->setMetaData('robots', $nofollow);
		}

		$this->setPathway();

		return parent::display($tpl);
	}

	/**
	 * Method to get meta data for current category
	 *
	 * @return   Registry
	 *
	 * @since    2.4.0
	 */
	protected function getCategoryMeta()
	{
		$catid = (int) $this->state->get('filter.category_id');

		if ($catid <= 1)
		{
			return null;
		}

		/** @var  MenuItem  $menu */
		$menu    = $this->app->getMenu()->getActive();
		$useMenu = $menu &&
			$menu->query['option'] == 'com_sellacious' &&
			isset($menu->query['category_id']) &&
			$menu->query['category_id'] == $catid;

		if ($useMenu)
		{
			$params   = $menu->getParams();
			$metakey  = $params->get('menu-meta_keywords');
			$metadesc = $params->get('menu-meta_description');
		}
		else
		{
			$metakey  = $this->helper->category->getCategoryParam($catid, 'metakey');
			$metadesc = $this->helper->category->getCategoryParam($catid, 'metadesc');
		}

		$registry = new Registry;

		$registry->set('metakey', $metakey);
		$registry->set('metadesc', $metadesc);

		return $registry;
	}

	/**
	 * Method to add pathway for the breadcrumbs to the view
	 *
	 * @return  void
	 *
	 * @since   1.6.0
	 */
	public function setPathway()
	{
		$crumbs = array();
		$catid  = $this->state->get('filter.category_id');

		if ($catid)
		{
			$pks    = $this->helper->category->getParents($catid, true);
			$filter = array('id' => $pks, 'list.select' => 'a.id, a.title', 'list.where' => 'a.level > 0');
			$cats   = $this->helper->category->loadObjectList($filter);
			$crumb  = new stdClass;

			$crumb->name = JText::_('COM_SELLACIOUS_CATEGORY_CATEGORY');
			$crumb->link = JRoute::_('index.php?option=com_sellacious&view=categories');

			$crumbs[] = $crumb;

			foreach ($cats as $cat)
			{
				$crumb = new stdClass;
				$link  = JRoute::_('index.php?option=com_sellacious&view=products&category_id=' . (int) $cat->id, false);

				$crumb->name = $cat->title;
				$crumb->link = $link;

				$crumbs[] = $crumb;
			}
		}

		if ($this->state->get('list.page') && $this->state->get('list.page') > 1)
		{
			$crumb = new stdClass;

			$crumb->name = JText::sprintf('COM_SELLACIOUS_PAGINATION_PAGE', $this->state->get('list.page'));
			$crumb->link = null;

			$crumbs[] = $crumb;
		}

		$this->app->getPathway()->setPathway($crumbs);
	}

	/**
	 * Method to get view opts
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function getOpts()
	{
		$this->viewOpts = new Registry;
		$this->state    = $this->get('State');

		$registry = new Registry;
		$props    = $this->state->getProperties();

		unset($props['task'], $props['parameters.menu']);

		$props['list.limit'] = $props['list.limit'] > 0 ? $props['list.limit'] : $this->app->get('list_limit');

		$registry->loadArray($props, true);

		$this->viewOpts->loadArray(array('state' => $registry->toArray()), true);
	}
}
