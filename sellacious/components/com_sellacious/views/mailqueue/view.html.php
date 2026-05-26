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
use Joomla\Utilities\ArrayHelper;
use Sellacious\Media\Attachment;
use Sellacious\Toolbar\Button\StandardButton;
use Sellacious\Toolbar\Toolbar;

defined('_JEXEC') or die;

/**
 * View class for a list of Sellacious.
 */
class SellaciousViewMailQueue extends SellaciousViewList
{
	/** @var  string */
	protected $action_prefix = 'mailqueue';

	/** @var  string */
	protected $view_item = 'mailqueue';

	/** @var  string */
	protected $view_list = 'mailqueue';

	/**
	 * Add the page title and toolbar.
	 *
	 * @since  1.6
	 */
	protected function addToolbar()
	{
		$this->setPageTitle();

		$uri     = JUri::getInstance();
		$filters = (array) $uri->getVar('filter');

		$sValue = $this->state->get('filter.context');
		$uValue = ArrayHelper::getValue($filters, 'context');

		if ($sValue == 'product.query' && $uValue == $sValue)
		{
			$this->filterForm->removeField('context', 'filter');
		}

		$toolbar = Toolbar::getInstance();
		$btn     = new StandardButton('mail', 'COM_SELLACIOUS_MAILQUEUE_TOOLBAR_RESEND', $this->view_item . '.resend', true);

		$toolbar->appendButton($btn);
	}

	/**
	 * Grab all unique mime types from a list of attachments
	 *
	 * @param   Attachment[]  $attachments  List of attachments
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function getAttachmentTypes($attachments)
	{
		$mimeTypes = array();

		foreach ($attachments as $attachment)
		{
			$mimeTypes[] = $attachment->getMime();
		}

		return array_filter($mimeTypes);
	}

	/**
	 * Get specific icon for a mime type
	 *
	 * @param   string  $mimeType  Mime Type (associated with a file)
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected function getIconForMime($mimeType)
	{
		switch ($mimeType)
		{
			case 'application/pdf':
				return 'fas fa-file-pdf';
			case 'image/gif':
			case 'image/png':
			case 'image/jpg':
			case 'image/jpeg':
				return 'fas fa-image';
			case 'application/msword':
			case 'application/vnd.ms-excel':
				return 'fas fa-file';
			default:
				return 'fa fa-paperclip';
		}
	}
}
