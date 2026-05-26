<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

// No direct access
defined('_JEXEC') or die;

use Sellacious\Document\UserAgreement;
use Sellacious\Document\LegalDocument;

/**
 * View for user agreement
 *
 * @since   2.6.2
 */
class SellaciousViewUserAgreement extends SellaciousView
{
	/**
	 * Display the view
	 *
	 * @param   string  $tpl  The name of the template file to parse; automatically searches through the template paths.
	 *
	 * @return  mixed
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.2
	 */
	public function display($tpl = null)
	{
		$this->prepareDisplay();

		// TnC agreement page is only for sellers
		if (!$this->helper->seller->is())
		{
			$this->app->enqueueMessage(JText::_('COM_SELLACIOUS_USERAGREEMENT_ERROR_NO_ACCESS'), 'warning');
			$this->app->redirect(JRoute::_('index.php?option=com_sellacious', false));
		}

		$doc = $this->getTermsDocument();

		if (!$doc->getId())
		{
			$this->app->enqueueMessage(JText::_('COM_SELLACIOUS_USERAGREEMENT_ERROR_NO_TERMS_FOUND'), 'warning');
			$this->app->redirect(JRoute::_('index.php?option=com_sellacious', false));
		}

		return parent::display($tpl);
	}

	/**
	 * Get Terms object
	 *
	 * @return  LegalDocument|null
	 *
	 * @since   2.6.2
	 */
	public function getTermsDocument(): ?LegalDocument
	{
		static $doc;

		if (!$doc)
		{
			$userId     = JFactory::getUser()->id;
			$categoryId = $this->helper->seller->getCategory($userId);
			$doc        = new LegalDocument('terms', $categoryId);
		}

		return $doc;
	}

	/**
	 * Get TnC
	 *
	 * @return  string
	 *
	 * @since   2.6.2
	 */
	public function getTerms(): string
	{
		static $content;

		if (!$content)
		{
			$terms   = $this->getTermsDocument();
			$content = $terms->getContent();
		}

		return $content;
	}

	/**
	 * Get User agreement
	 *
	 * @return  UserAgreement
	 *
	 * @since  2.6.2
	 */
	public function getAgreement(): UserAgreement
	{
		static $agreement = null;

		if (!$agreement)
		{
			$agreement = new UserAgreement(JFactory::getUser()->id);
		}

		return $agreement;
	}

	/**
	 * Check if user has agreed to the latest version of terms n conditions
	 *
	 * @return  bool
	 *
	 * @since   2.6.2
	 */
	public function hasAgreed(): bool
	{
		return $this->getAgreement()->hasAgreed();
	}

	/**
	 * Method to prepare data/view before rendering the display.
	 * Child classes can override this to alter view object before actual display is called.
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.2
	 */
	protected function prepareDisplay()
	{
		$this->addToolbar();
	}

	/**
	 * Add the page title and toolbar.
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.2
	 */
	protected function addToolbar()
	{
		$this->setPageTitle();
	}

	/**
	 * To set the document page title based on appropriate logic.
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.2
	 */
	protected function setPageTitle()
	{
		JToolBarHelper::title(JText::_(strtoupper($this->getOption() . '_TITLE_' . $this->getName())), 'file');
	}
}
