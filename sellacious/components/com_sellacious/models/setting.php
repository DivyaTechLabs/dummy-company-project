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

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Config\ConfigHelper;

/**
 * Sellacious model.
 *
 * @since   2.4.0
 */
class SellaciousModelSetting extends SellaciousModelAdmin
{
	/**
	 * Method to save the form data
	 *
	 * @param   array  $data  The form data
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function save($data)
	{
		$dispatcher = $this->helper->core->loadPlugins();
		$subcontext = ArrayHelper::getValue($data, 'subcontext');
		$configForm = ConfigHelper::getConfigForm($subcontext);

		$dispatcher->trigger($this->event_before_save, array($this->option . '.' . $this->name, &$data, false));

		unset($data['subcontext']);

		if (!$configForm->save($data))
		{
			return false;
		}

		$dispatcher->trigger($this->event_after_save, array($this->option . '.' . $this->name, (object) $data, false));

		return true;
	}

	/**
	 * Returns a reference to the a Table object, always creating it.
	 *
	 * @param   string  $type    Table name
	 * @param   string  $prefix  A prefix for the table class name. Optional.
	 * @param   array   $config  Configuration array for table. Optional.
	 *
	 * @return  JTable
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getTable($type = 'Config', $prefix = 'SellaciousTable', $config = array())
	{
		return parent::getTable($type, $prefix, $config);
	}

	/**
	 * Method to return config record.
	 *
	 * @param   int  $pk  (optional) The record id of desired item.
	 *
	 * @return  object|stdClass
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getItem($pk = null)
	{
		$subcontext = $this->state->get('subcontext');
		$configForm = ConfigHelper::getConfigForm($subcontext);

		$data = $configForm->getData()->toObject();

		$data->subcontext = $subcontext;

		return $data;
	}

	/**
	 * Method to autopopulate the model state.
	 *
	 * @note    Calling getState in this method will result in recursion.
	 *
	 * @param   string  $ordering   The ordering to apply
	 * @param   string  $direction  The direction in which ordering will be applied.
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function populateState($ordering = null, $direction = null)
	{
		parent::populateState();

		$subcontext = $this->app->getUserStateFromRequest('com_sellacious.setting.subcontext', 'subcontext', '', 'string');
		$this->state->set('subcontext', $subcontext);
	}

	/**
	 * Override preprocessForm to load the sellacious plugin group instead of content.
	 *
	 * @param   JForm   $form   The form to process
	 * @param   mixed   $data   The loaded form data
	 * @param   string  $group  The group in which this form belongs
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function preprocessForm(JForm $form, $data, $group = 'sellacious')
	{
		$registry   = new Registry($data);
		$subcontext = $registry->get('subcontext', $this->state->get('subcontext'));
		$configForm = ConfigHelper::getConfigForm($subcontext);

		$configForm->processForm($form, $data, $group);

		parent::preprocessForm($form, $data, $group);
	}

	/**
	 * Method to preprocess the data.
	 *
	 * @param   string  $context  The context identifier.
	 * @param   mixed   $data     The data to be processed. It gets altered directly.
	 * @param   string  $group    The name of the plugin group to import (defaults to "content").
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function preprocessData($context, &$data, $group = 'content')
	{
		$data = is_array($data) ? ArrayHelper::toObject($data) : $data;

		parent::preprocessData($context, $data, $group);

		$registry   = new Registry($data);
		$subcontext = $registry->get('subcontext', $this->state->get('subcontext'));
		$configForm = ConfigHelper::getConfigForm($subcontext);

		$configForm->processFormData($data);
	}
}
