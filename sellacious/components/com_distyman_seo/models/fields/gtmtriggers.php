<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

use Sellacious\SEO\Google\TagManager\TriggersCollection;

JFormHelper::loadFieldClass('List');

/**
 * Field to include gtm trigger and tags table
 *
 * @since   2.5.3
 */
class JFormFieldGtmTriggers extends JFormFieldList
{
	/**
	 * The form field type
	 *
	 * @var    string
	 *
	 * @since  2.5.3
	 */
	public $type = 'GtmTriggers';

	/**
	 * The form field type
	 *
	 * @var    string
	 *
	 * @since  2.5.3
	 */
	public $layout = 'com_distyman_seo.formfield.gtmtriggers';

	/**
	 * Method to get the field input markup.
	 *
	 * @return  string  The field input markup.
	 *
	 * @throws  Exception
	 *
	 * @since    2.5.3
	 */
	protected function getInput()
	{
		JHtml::_('jquery.framework');
		JHtml::_('script', 'system/html5fallback.js', array('version' => 'auto', 'relative' => true, 'conditional' => 'lt IE 9'));
		JHtml::_('stylesheet', 'com_sellacious/field.switch.css', array('relative' => true, 'version' => S_VERSION_CORE));
		JHtml::_('script', 'com_distyman_seo/field.gtmtriggers.js', array('relative' => true, 'version' => S_VERSION_CORE));
		JHtml::_('stylesheet', 'com_distyman_seo/field.gtmtriggers.css', array('version' => S_VERSION_CORE, 'relative' => true));

		$renderer = $this->getRenderer($this->layout);
		$renderer->addIncludePaths(JPATH_SITE . '/components/com_distyman_seo/layouts');

		return $renderer->render($this->getLayoutData());
	}

	/**
	 * Method to get the data to be passed to the layout for rendering
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.3
	 */
	protected function getLayoutData()
	{
		$data = parent::getLayoutData();

		$data['triggers']   = TriggersCollection::getInstance()->getGTMConfiguredTriggers();
		$data['tagOptions'] = $this->getOptions();

		return $data;
	}
}
