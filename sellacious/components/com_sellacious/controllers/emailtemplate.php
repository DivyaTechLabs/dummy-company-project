<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
use Sellacious\Access\AccessHelper;

defined('_JEXEC') or die;

/**
 * Email templates controller class.
 */
class SellaciousControllerEmailTemplate extends SellaciousControllerForm
{
	/**
	 * @var		string	The name of the list view related to this
	 *
	 * @since	1.6
	 */
	protected $view_list = 'emailtemplates';

	/**
	 * @var		string	The prefix to use with controller messages
	 *
	 * @since	1.6
	 */
	protected $text_prefix = 'COM_SELLACIOUS_EMAILTEMPLATE';

	/**
	 * Constructor.
	 *
	 * @param   array  $config  An optional associative array of configuration settings.
	 *
	 * @see     JControllerForm
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct($config = array())
	{
		parent::__construct($config);

		$this->registerTask('applyEmailOptions', 'saveEmailOptions');
	}

	/**
	 * Method to check if you can add a new record.
	 *
	 * Extended classes can override this if necessary.
	 *
	 * @param   array $data An array of input data.
	 *
	 * @return  boolean
	 *
	 * @since   12.2
	 */
	protected function allowAdd($data = array())
	{
		return AccessHelper::allow('emailtemplate.edit', 'com_sellacious');
	}

	/**
	 * Method to check if you can edit an existing record.
	 *
	 * Extended classes can override this if necessary.
	 *
	 * @param   array  $data An array of input data.
	 * @param   string $key  The name of the key for the primary key; default is id.
	 *
	 * @return  boolean
	 *
	 * @since   12.2
	 */
	protected function allowEdit($data = array(), $key = 'id')
	{
		return AccessHelper::allow('emailtemplate.edit', 'com_sellacious');
	}

	/**
	 * Save Email options
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function saveEmailOptions()
	{
		$app = $this->app;

		// Check for request forgeries.
		$this->checkToken();

		/** @var SellaciousModelEmailTemplate $model */
		$context = "$this->option.edit.emailoption";
		$model   = $this->getModel();
		$data    = $this->input->post->get('jform', array(), 'array');
		$task    = $this->getTask();

		// Access check.
		if (!AccessHelper::allow('emailtemplate.edit.options', 'com_sellacious'))
		{
			$this->setError(\JText::_('JLIB_APPLICATION_ERROR_SAVE_NOT_PERMITTED'));
			$this->setMessage($this->getError(), 'error');

			$this->setRedirect(
				\JRoute::_('index.php?option=' . $this->option . '&view=emailtemplate&layout=emailoption', false)
			);

			return false;
		}

		$form = $model->getEmailOptionForm();

		// Test whether the data is valid.
		$validData = $model->validate($form, $data);

		// Check for validation errors.
		if ($validData === false)
		{
			// Get the validation messages.
			$errors = $model->getErrors();

			// Push up to three validation messages out to the user.
			for ($i = 0, $n = count($errors); $i < $n && $i < 3; $i++)
			{
				if ($errors[$i] instanceof \Exception)
				{
					$app->enqueueMessage($errors[$i]->getMessage(), 'warning');
				}
				else
				{
					$app->enqueueMessage($errors[$i], 'warning');
				}
			}
			// Save the data in the session.
			$app->setUserState($context . '.data', $data);

			// Redirect back to the edit screen.
			$this->setRedirect(
				\JRoute::_('index.php?option=' . $this->option . '&view=emailtemplate&layout=emailoption', false)
			);

			return false;
		}

		// Attempt to save the data.
		if (!$model->saveEmailOptions($validData))
		{
			// Save the data in the session.
			$app->setUserState($context . '.data', $validData);

			// Redirect back to the edit screen.
			$this->setError(\JText::sprintf('JLIB_APPLICATION_ERROR_SAVE_FAILED', $model->getError()));
			$this->setMessage($this->getError(), 'error');

			$this->setRedirect(
				\JRoute::_('index.php?option=' . $this->option . '&view=emailtemplate&layout=emailoption', false)
			);

			return false;
		}

		switch ($task)
		{
			case 'applyEmailOptions':
				$app->setUserState($context . '.data', null);

				$this->setMessage(JText::_('COM_SELLACIOUS_EMAILTEMPLATE_EMAILOPTIONS_SAVE_SUCCESS'));
				$this->setRedirect(
					\JRoute::_('index.php?option=' . $this->option . '&view=emailtemplate&layout=emailoption', false)
				);
				break;
			default:
				$app->setUserState($context . '.data', null);

				$this->setMessage(JText::_('COM_SELLACIOUS_EMAILTEMPLATE_EMAILOPTIONS_SAVE_N_CLOSE_SUCCESS'));
				$this->setRedirect(
					\JRoute::_('index.php?option=' . $this->option . '&view=emailtemplate&layout=emailoption&close=1', false)
				);
				break;
		}

		return true;
	}
}
