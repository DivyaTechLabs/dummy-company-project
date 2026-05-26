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

/**
 * Address preset controller class.
 *
 * @since   2.4.0
 */
class SellaciousControllerAddresspreset extends SellaciousControllerForm
{
	/**
	 * @var		string	The prefix to use with controller messages.
	 * @since	2.4.0
	 */
	protected $text_prefix = 'COM_SELLACIOUS_ADDRESSPRESET';

	/**
	 * Method to check if you can add a new record.
	 *
	 * Extended classes can override this if necessary.
	 *
	 * @param   array $data An array of input data.
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	protected function allowAdd($data = array())
	{
		return $this->helper->access->check('addresspreset.create');
	}

	/**
	 * Method to check if you can edit an existing record.
	 *
	 * Extended classes can override this if necessary.
	 *
	 * @param   array   $data  An array of input data.
	 * @param   string  $key   The name of the key for the primary key; default is id.
	 *
	 * @return  boolean
	 *
	 * @since   12.2
	 */
	protected function allowEdit($data = array(), $key = 'id')
	{
		$me        = JFactory::getUser();
		$createdBy = isset($data['created_by']) ? $data['created_by'] : 0;

		$allow = $this->helper->access->check('addresspreset.edit') ||
			($this->helper->access->check('addresspreset.edit.own') && $createdBy == $me->id);

		return $allow;
	}
}
