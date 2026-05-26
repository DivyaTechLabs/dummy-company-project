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

use Sellacious\SEO\MetaTag\PageMeta\SellerPageMeta;
use Sellacious\SEO\MetaTag\PageMetaHelper;

JLoader::register('SellaciousViewProducts', dirname(__DIR__) . '/products/view.html.php');


/**
 * View class for a list of products by a seller
 *
 * @since   1.2.0
 */
class SellaciousViewStore extends SellaciousViewProducts
{
	/**
	 * Display the view
	 *
	 * @param   string  $tpl
	 *
	 * @return  mixed
	 *
	 * @throws  Exception
	 *
	 * @since   1.2.0
	 */
	public function display($tpl = null)
	{
		$storeId = $this->app->input->getInt('id');

		if (!$storeId)
		{
			JLog::add(JText::_('COM_SELLACIOUS_STORE_SELECTED_INVALID_SHOWING_ALL_STORES_MESSAGE'), JLog::WARNING, 'jerror');

			$this->app->redirect(JRoute::_('index.php?option=com_sellacious&view=products', false));
		}

		$this->getOpts();

		if (count($errors = $this->get('Errors')))
		{
			JLog::add(implode("\n", $errors), JLog::WARNING, 'jerror');

			return false;
		}

		/** @var SellerPageMeta $meta */
		$meta          = PageMetaHelper::getHandler('seller', $storeId);
		$totalProducts = (int) $this->get('total');

		$meta->setData(['total_items' => $totalProducts]);

		$this->document->setTitle($meta->generateTitle());

		$this->document->setMetaData('keywords', $meta->generateMetaKey());
		$this->document->setMetaData('description', $meta->generateMetaDesc());

		return parent::display($tpl);
	}
}
