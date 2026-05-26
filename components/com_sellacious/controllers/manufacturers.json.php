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
 * Manufacturers list controller class
 *
 * @since  2.5.0
 */
class SellaciousControllerManufacturers extends SellaciousControllerBase
{
	/**
	 * @var   string  The prefix to use with controller messages.
	 *
	 * @since  1.6
	 */
	protected $text_prefix = 'COM_SELLACIOUS_MANUFACTURERS';

	/**
	 * Method to get a model object, loading it if required.
	 *
	 * @param   string  $name    The model name. Optional.
	 * @param   string  $prefix  The class prefix. Optional.
	 * @param   array   $config  Configuration array for model. Optional.
	 *
	 * @return  object  The model.
	 *
	 * @since   12.2
	 */
	public function getModel($name = 'Manufacturers', $prefix = 'SellaciousModel', $config = null)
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

			/** @var  SellaciousModelManufacturers  $model */
			$model  = $this->getModel();
			$config = ConfigHelper::getInstance('com_sellacious');

			$items = $model->getItems();

			foreach ($items as $mfr)
			{
				$mfr->url = JRoute::_('index.php?option=com_sellacious&view=manufacturer&id=' . $mfr->user_id);
			}

			$count = $config->getBool('manufacturers_show_products_count', true);

			$response = [
				'items'   => $items,
				'options' => [
					'show_count'  => $count,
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
