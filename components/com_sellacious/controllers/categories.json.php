<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
use Joomla\CMS\Response\JsonResponse;
use Sellacious\Config\ConfigHelper;
use Sellacious\Response\ResponseHeader;

defined('_JEXEC') or die;

/**
 * Categories list controller class
 *
 * @since  2.5.1
 */
class SellaciousControllerCategories extends SellaciousControllerBase
{
	/**
	 * @var   string  The prefix to use with controller messages.
	 *
	 * @since  1.6
	 */
	protected $text_prefix = 'COM_SELLACIOUS_CATEGORIES';

	/**
	 * Method to get a model object, loading it if required.
	 *
	 * @param   string $name   The model name. Optional.
	 * @param   string $prefix The class prefix. Optional.
	 * @param   array  $config Configuration array for model. Optional.
	 *
	 * @return  object  The model.
	 *
	 * @since   12.2
	 */
	public function getModel($name = 'Categories', $prefix = 'SellaciousModel', $config = null)
	{
		return parent::getModel($name, $prefix, ['ignore_request' => false]);
	}

	public function getListAjax()
	{
		try
		{
			if (!$this->checkToken('get', false))
			{
				throw new Exception(JText::_('JINVALID_TOKEN_NOTICE'));
			}

			/** @var  SellaciousModelCategories  $model */
			$model  = $this->getModel();
			$config = ConfigHelper::getInstance('com_sellacious');

			// Enum: no, top_parent_only, all_parents
			$nLink = $config->get('category_remove_hotlink', 'no');

			// Enum: no, all, all_children, lowest_level_only
			$showCount = $config->get('show_category_product_count', 'all');

			// Translate for B/C
			$showCount = $showCount == 1 ? 'all' : ($showCount === 0 ? 'no' : $showCount);

			$items = $model->getItems();

			foreach ($items as $category)
			{
				$category->url = JRoute::_('index.php?option=com_sellacious&view=products&category_id=' . $category->id, false);
			}

			$texts = [
				'COM_SELLACIOUS_CATEGORIES_VIEW_DEFAULT_TITLE' => JText::_('COM_SELLACIOUS_CATEGORIES_VIEW_DEFAULT_TITLE')
			];

			$response = [
				'items'   => $items,
				'options' => [
					'show_count'  => $showCount,
					'remove_link' => $nLink,
				],
				'strings' => $texts
			];

			ResponseHeader::setCache(24 * 60 * 60);
			ResponseHeader::send();

			echo new JsonResponse($response);
		}
		catch (Exception $e)
		{
			echo new JsonResponse($e);
		}
	}
}
