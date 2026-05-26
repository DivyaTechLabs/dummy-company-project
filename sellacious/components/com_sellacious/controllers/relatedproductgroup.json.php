<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\Response\JsonResponse;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\Marketplace\CrossReference\RelatedGroup;
use Sellacious\Marketplace\CrossReference\RelatedGroups;

/**
 * List controller class
 *
 * @since   2.4.0
 */
class SellaciousControllerRelatedProductGroup extends SellaciousControllerBase
{
	/**
	 * Provides autocomplete interface to javascript functions
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function autoComplete()
	{
		try
		{
			$query   = $this->input->getString('query');
			$offset  = $this->input->getInt('list_start');
			$limit   = $this->input->getInt('list_limit');
			$access  = $this->input->getString('access') == 'true';
			$exclude = array_filter(explode(',', $this->input->getString('exclude_ids')));

			$items = RelatedGroups::suggest(trim($query), null, array($offset, $limit), $exclude, $access);

			echo new JResponseJson($items);
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}

		$this->app->close();
	}

	/**
	 * Get details of given item
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getInfoAjax()
	{
		try
		{
			$keys  = $this->input->get('id', array(), 'array');
			$items = RelatedGroups::suggest('', $keys);

			echo new JResponseJson($items);
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}

		$this->app->close();
	}

	/**
	 * Method to get a group record via Ajax request.
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function getItemAjax()
	{
		// Check for request forgeries.
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		try
		{
			$pk         = $this->input->post->getInt('id');
			$product_id = $this->input->post->getInt('product_id');
			$field_id   = $this->input->post->getString('field_id');
			$field_name = $this->input->post->getString('field_name');

			$allowed = AccessHelper::getAllowed('com_sellacious');
			$group   = RelatedGroup::getInstance($pk);

			$arg = array(
				'group'          => $group,
				'product_id'     => $product_id,
				'field_id'       => $field_id,
				'field_name'     => $field_name,
				'allow_edit'     => $allowed->get('relatedproductgroup.edit'),
				'allow_edit_own' => $allowed->get('relatedproductgroup.edit.own')
			);

			$html = JLayoutHelper::render('com_sellacious.formfield.relatedproductgroups.row', $arg);

			$data       = new stdClass();
			$data->id   = $group->id;
			$data->html = $html;

			echo new JsonResponse($data);
		}
		catch (Exception $e)
		{
			echo new JsonResponse($e->getMessage());
		}

		$this->app->close();
	}
}
