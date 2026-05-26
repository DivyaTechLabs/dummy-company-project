<?php
/**
 * @version     __DEPLOY_VERSION__
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Toolbar\Button;

defined('_JEXEC') or die;

use JHtml;
use Joomla\CMS\Layout\FileLayout;
use Joomla\Registry\Registry;
use JText;
use Sellacious\Toolbar\ToolbarButton;

/**
 * Renders a button which operates dynamically (for e.g. using AJAX)
 *
 * @since  __DEPLOY_VERSION__
 */
class AjaxButton extends ToolbarButton
{
	/**
	 * Button type
	 *
	 * @var   string
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	protected $name = 'Dynamic';

	/**
	 * Constructor
	 *
	 * @param   string  $name    The name of the button icon class.
	 * @param   string  $text    Button text.
	 * @param   string  $option  The component name
	 * @param   string  $task    Task associated with the button.
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function __construct(string $name = '', string $text = '', string $option = '', string $task = '')
	{
		$this->params = new Registry(get_defined_vars());

		parent::__construct();
	}

	/**
	 * Get the button action
	 *
	 * @return  string
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function getButton(): string
	{
		JHtml::_('jquery.framework');
		JHtml::_('script', 'com_sellacious/toolbar.ajax_button.js', ['version' => S_VERSION_CORE, 'relative' => true]);

		$name    = $this->params->get('name');
		$option  = $this->params->get('option');
		$task    = $this->params->get('task');
		$tText   = JText::_($this->params->get('text'));
		$options = [
			'text'     => $tText,
			'option'   => $option,
			'task'     => $task,
			'class'    => $this->getIconClass($name),
			'btnClass' => 'button-' . $name,
		];

		if ($name === 'apply' || $name === 'new')
		{
			$options['btnClass'] .= ' btn-success';
			$options['class']    .= ' icon-white';
		}

		$layout = new FileLayout('sellacious.toolbar.ajax_button');

		return $layout->render($options);
	}

	/**
	 * Get the button html id attribute
	 *
	 * @return  string
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	protected function getId(): string
	{
		return $this->toolbar->getName() . $this->params->get('name');
	}
}
