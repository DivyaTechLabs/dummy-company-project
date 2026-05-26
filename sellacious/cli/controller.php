<?php
/**
 * @version     2.6.2
 * @package     Sellacious.Cli
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

abstract class BaseCliController
{
	/**
	 * The cli application instance
	 *
	 * @var  string
	 *
	 * @since  2.4.0
	 */
	protected $app;

	/**
	 * The controller name
	 *
	 * @var  string
	 *
	 * @since  2.4.0
	 */
	protected $name;

	/**
	 * The current task name
	 *
	 * @var  string
	 *
	 * @since  2.4.0
	 */
	protected $task;

	/**
	 * The registered tasks and respective method name
	 *
	 * @var  string
	 *
	 * @since  2.4.0
	 */
	protected $taskMap = [];

	/**
	 * Constructor
	 *
	 * @param   JApplicationCli  $app
	 *
	 * @since   2.4.0
	 */
	public function __construct(JApplicationCli $app)
	{
		$this->app = $app;
	}

	/**
	 * Get a controller instance
	 *
	 * @param   string           $prefix
	 * @param   JApplicationCli  $app
	 *
	 * @return  static
	 *
	 * @since   2.4.0
	 */
	public static function getInstance($prefix, JApplicationCli $app)
	{
		$task = $app->input->getCmd('task');

		if (strpos($task, '.') !== false)
		{
			list($name, $task) = explode('.', $task);

			$app->input->set('task', $task);
		}
		else
		{
			$name = '';
		}

		$class = ucfirst($prefix) . 'Controller' . ucfirst($name);

		if (!class_exists($class))
		{
			throw new InvalidArgumentException(sprintf('The controller class was not found: %s', $class));
		}

		/** @var  static $controller */
		$controller = new $class($app);

		return $controller;
	}

	/**
	 * Execute the controller task
	 *
	 * @param   string  $task
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function execute($task)
	{
		if ($task)
		{
			$this->task = $task;
		}

		$task = strtolower($this->task);

		if (!isset($this->taskMap[$task]))
		{
			throw new InvalidArgumentException(sprintf('The given task "%s" is not registered in %s', $this->task, get_called_class()));
		}

		$method = $this->taskMap[$task];

		return $this->$method();
	}

	/**
	 * Get the current task name
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getTask()
	{
		return $this->task;
	}

	/**
	 * Register a task with the controller's method name
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function registerTask($task, $method)
	{
		if (method_exists($this, $method))
		{
			$task = strtolower($task);

			$this->taskMap[$task] = $method;
		}
	}

	/**
	 * Unregister a registered task
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function unregisterTask($task)
	{
		$task = strtolower($task);

		unset($this->taskMap[$task]);
	}

	/**
	 * Get the controller name
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getName()
	{
		if (empty($this->name))
		{
			$r = null;

			if (preg_match('/Controller(.*)/i', get_class($this), $r))
			{
				$this->name = strtolower($r[1]);
			}
			else
			{
				$this->name = null;
			}
		}

		return $this->name;
	}
}
