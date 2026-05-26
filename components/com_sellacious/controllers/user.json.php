<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/**
 * User controller class.
 *
 * @since  2.4.0
 */
class SellaciousControllerUser extends SellaciousControllerBase
{
	/**
	 * Method to get address form according to preset for country
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function getAddressFormAjax()
	{
		try
		{
			if (!JSession::checkToken())
			{
				throw new Exception(JText::_('JINVALID_TOKEN'));
			}

			$country_id = $this->app->input->getInt('country_id', 0);
			$form       = JForm::getInstance('address', 'profile/address', array('control' => 'jform', 'load_data' => 'false'), false);

			$data             = new stdClass();
			$address          = new stdClass();
			$address->country = $country_id;
			$data->address    = $address;

			$form->bind($data);

			$fields = $this->helper->user->sortFields($form, 'register', 'address', 'address', $country_id);
			$html   = JLayoutHelper::render('com_sellacious.form.fieldset', $fields, '', array('debug' => 0));

			$response = new JResponseJson(array('html' => preg_replace('/\s+/', ' ', $html)));
		}
		catch (Exception $e)
		{
			$response = new JResponseJson($e);
		}

		echo $response;

		jexit();
	}
}
