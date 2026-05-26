<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

// No direct access
defined('_JEXEC') or die;

/**
 * Account Request controller class for AJAX requests.
 *
 * @since   2.4.4
 */
class SellaciousControllerAccountRequest extends SellaciousControllerForm
{
	/**
	 * AJAX Method to show form modal
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	public function showModalAjax()
	{
		try
		{
			$animate = $this->input->post->getString('animate');

			/** @var SellaciousModelAccountRequest $model */
			$model = SellaciousModel::getInstance('AccountRequest', 'SellaciousModel');
			$form  = $model->getForm();

			$data = ['form' => $form];
			$html = JLayoutHelper::render('com_sellacious.accountrequest.modal', $data);
			$opts = ['size' => 'large', 'header' => false, 'v-centered' => true];

			if ($animate)
			{
				$opts['animate'] = $animate;
			}

			$modal = JHtml::_('ctechBootstrap.modal', 'modal-fbp-accountrequest', '', $html, '', $opts);

			echo new JResponseJson($modal);
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}

		$this->app->close();
	}

	/**
	 * AJAX Method to save FBP form
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	public function saveFormAjax()
	{
		try
		{
			/** @var SellaciousModelAccountRequest $model */
			$model = SellaciousModel::getInstance('AccountRequest', 'SellaciousModel');
			$form  = $model->getForm();
			$data  = $this->input->post->get('jform', array(), 'array');

			if (!$form)
			{
				throw new Exception($model->getError(), 'error');
			}

			// Test whether the data is valid.
			$validData = $model->validate($form, $data);

			// Check for validation errors.
			if ($validData === false)
			{
				// Get the validation messages.
				$errors = $model->getErrors();

				// Throw the first error found.
				for ($i = 0, $n = count($errors); $i < $n && $i < 3; $i++)
				{
					if ($errors[$i] instanceof Exception)
					{
						throw new Exception($errors[$i]->getMessage());
					}
					else
					{
						throw new Exception($errors[$i]);
					}
				}
			}

			$validData['submission_date'] = JFactory::getDate()->toSql();

			// Attempt to save the data.
			if (!$model->save($validData))
			{
				throw new Exception(JText::sprintf('JLIB_APPLICATION_ERROR_SAVE_FAILED', $model->getError()));
			}

			unset($validData['quote_items']);
			unset($validData['agree_tnc']);

			// Clear session data saved in the usual form context
			$this->app->setUserState('com_sellacious.edit.accountrequest.data', null);

			// Show Thank you message
			$html = JLayoutHelper::render('com_sellacious.accountrequest.completed');

			echo new JResponseJson($html);
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}

		$this->app->close();
	}
}
