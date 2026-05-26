<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

defined('_JEXEC') or die;

use Sellacious\Security\Captcha\Turnstile;

JLoader::import('sellacious.loader');

/**
 * Turnstile Captcha Plugin
 * Since, this plugin is part of Sellacious core, Captcha rendering is handled by a Sellacious library class
 * and this plugin uses it directly.
 *
 * @since  2.6.1
 */
class PlgCaptchaTurnstile extends SellaciousPlugin
{
	/**
	 * Load the language file on instantiation.
	 *
	 * @var    boolean
	 * @since  2.6.1
	 */
	protected $autoloadLanguage = true;

	/**
	 * @var  boolean
	 *
	 * @since   2.6.1
	 */
	protected bool $isValid = true;

	/**
	 * Constructor
	 *
	 * @param   object  $subject   The object to observe
	 * @param   array   $config    An optional associative array of configuration settings.
	 *                             Recognized key values include 'name', 'group', 'params', 'language'
	 *                             (this list is not meant to be comprehensive).
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.1
	 */
	public function __construct(&$subject, $config = array())
	{
		parent::__construct($subject, $config);

		if (!class_exists(Turnstile::class))
		{
			$this->isValid = false;
		}
	}

	/**
	 * Initialise the captcha
	 *
	 * @param   string  $id  The id of the field.
	 *
	 * @return  boolean    True on success, false otherwise
	 *
	 * @throws  RuntimeException
	 *
	 * @since   2.6.1
	 */
	public function onInit(string $id): bool
	{
		if (!$this->isValid)
		{
			return true;
		}

		$captcha = new Turnstile($id);
		$captcha->init();

		return true;
	}

	/**
	 * Gets the challenge HTML
	 *
	 * @param   string  $name   The name of the field. Not Used.
	 * @param   string  $id     The id of the field.
	 * @param   string  $class  The class of the field.
	 *
	 * @return  string  The HTML to be embedded in the form.
	 *
	 * @throws  DOMException
	 *
	 * @since  2.6.1
	 */
	public function onDisplay(string $name, string $id, string $class = ''): string
	{
		if (!$this->isValid)
		{
			return '';
		}

		$captcha = new Turnstile($id);

		$captcha->setInputClass($class);

		return $captcha->render();
	}

	/**
	 * Calls an HTTP POST function to verify if the user's guess was correct
	 *
	 * @param   string|null  $code  Answer provided by user. Not needed for Turnstile captcha.
	 *
	 * @return  boolean  If the answer is correct, false otherwise
	 *
	 * @throws  RuntimeException|Exception
	 *
	 * @since   2.6.1
	 */
	public function onCheckAnswer(string $code = null): bool
	{
		if (!$this->isValid)
		{
			return true;
		}

		$captcha = new Turnstile;

		return $captcha->checkAnswer();
	}
}
