<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Response\JsonResponse;
use Sellacious\Config\ConfigHelper;
use Sellacious\Response\ResponseHeader;

/**
 * Stores list controller class
 *
 * @since  2.6.2
 */
class SellaciousControllerStores extends SellaciousControllerBase
{
	/**
	 * @var   string  The prefix to use with controller messages.
	 *
	 * @since  2.6.2
	 */
	protected string $text_prefix = 'COM_SELLACIOUS_STORES';

	/**
	 * Method to get a model object, loading it if required.
	 *
	 * @param   string  $name    The model name. Optional.
	 * @param   string  $prefix  The class prefix. Optional.
	 * @param   array   $config  Configuration array for model. Optional.
	 *
	 * @return  object  The model.
	 *
	 * @since   2.6.2
	 */
	public function getModel($name = 'Stores', $prefix = 'SellaciousModel', $config = null): object
	{
		return parent::getModel($name, $prefix, ['ignore_request' => false]);
	}

	/**
	 * Get List of Stores
	 *
	 * @return  void
	 *
	 * @since   2.6.2
	 */
	public function getListAjax()
	{
		try
		{
			if (!$this->checkToken('get', false))
			{
				throw new Exception(JText::_('JINVALID_TOKEN_NOTICE'));
			}

			/** @var  SellaciousModelStores $model */
			$model  = $this->getModel();
			$config = ConfigHelper::getInstance('com_sellacious');
			$items  = $model->getItems();

			foreach ($items as $store)
			{
				$store->url = JRoute::_('index.php?option=com_sellacious&view=store&id=' . $store->user_id);
			}

			$count = $config->getBool('stores_show_products_count', true);

			$response = [
				'items'   => $items,
				'options' => [
					'show_count' => $count,
				],
				'strings' => []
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
