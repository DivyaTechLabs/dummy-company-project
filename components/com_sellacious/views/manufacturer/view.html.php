<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Subhas Chandra Show <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

use Sellacious\SEO\MetaTag\PageMetaHelper;

JLoader::register('SellaciousViewProducts', dirname(__DIR__) . '/products/view.html.php');

/**
 * View class for a list of products by a seller
 *
 * @since   2.4.0
 */
class SellaciousViewManufacturer extends SellaciousViewProducts
{
	/**
	 * @var  JObject
	 *
	 * @since   2.4.0
	 */
	protected $state;

	/**
	 * Display the view
	 *
	 * @param   string  $tpl
	 *
	 * @return  mixed
	 *
	 * @since   2.4.0
	 */
	public function display($tpl = null)
	{
		$this->state    = $this->get('State');
		$manufacturerId = $this->state->get('manufacturer.id');

		if (!$manufacturerId)
		{
			$this->app->redirect(JRoute::_('index.php?option=com_sellacious&view=manufacturers', false), 301);
		}

		if (count($errors = $this->get('Errors')))
		{
			JLog::add(implode("\n", $errors), JLog::WARNING, 'jerror');

			return false;
		}

		$manufacturer = $this->helper->manufacturer->loadObject(array('user_id' => $manufacturerId, 'state' => 1));

		if ($manufacturer)
		{
			$meta = PageMetaHelper::getHandler('manufacturer', $manufacturerId);

			$this->document->setTitle($meta->generateTitle());

			$this->document->setMetaData('keywords', $meta->generateMetaKey());
			$this->document->setMetaData('description', $meta->generateMetaDesc());
		}

		$this->setPathway();

		return parent::display($tpl);
	}

	/**
	 * Method to add pathway for the breadcrumbs to the view
	 *
	 * @return  void
	 *
	 * @since   2.4.1
	 */
	public function setPathway()
	{
		$crumbs = array();
		$page   = $this->state->get('list.page');

		$crumb = new stdClass;

		$crumb->name = JText::_('COM_SELLACIOUS_MANUFACTURER_BREADCRUMB_LINK_TITLE');
		$crumb->link = JRoute::_('index.php?option=com_sellacious&view=manufacturers');

		$crumbs[] = $crumb;

		$manufacturer = $this->get('Item');
		$crumb        = new stdClass;

		$crumb->name = $manufacturer->title;
		$crumb->link = $page > 1 ? JRoute::_('index.php?option=com_sellacious&view=manufacturer&id=' . (int) $manufacturer->user_id) : null;

		$crumbs[] = $crumb;

		if ($page > 1)
		{
			$crumb = new stdClass;

			$crumb->name = JText::sprintf('COM_SELLACIOUS_PAGINATION_PAGE', $page);
			$crumb->link = null;

			$crumbs[] = $crumb;
		}

		$this->app->getPathway()->setPathway($crumbs);
	}
}
