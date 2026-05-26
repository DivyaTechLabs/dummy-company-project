<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
defined('_JEXEC') or die('Restricted access');

use Joomla\Registry\Registry;
use Sellacious\Cart;
use Sellacious\Event\EventHelper;
use Sellacious\Template\AbstractTemplate;

jimport('sellacious.loader');

/**
 * Sellacious events forward plugin
 *
 * @since  2.4.0
 */
class PlgSystemSellaciousEvents extends JPlugin
{
	/**
	 * Load the language file on instantiation
	 *
	 * @var    bool
	 *
	 * @since  2.4.0
	 */
	protected $autoloadLanguage = true;

	/**
	 * Forward onAfterInitialise events
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function onAfterInitialise()
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			EventHelper::trigger('onAfterInitialise', array());
		}
	}

	/**
	 * Forward onBeforeExecute events
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	public function onBeforeExecute()
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			EventHelper::trigger('onBeforeExecute', array());
		}
	}

	/**
	 * Forward onAfterRoute events
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function onAfterRoute()
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			EventHelper::trigger('onAfterRoute', array());
		}
	}

	/**
	 * Load all google markup schemas in header
	 *
	 * @return  void
	 *
	 * @since   2.5.4
	 */
	public function onBeforeCompileHead()
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			EventHelper::trigger('onBeforeCompileHead', array());
		}
	}

	/**
	 * Forwards onBeforeRender events
	 *
	 * @since  2.4.2
	 */
	public function onBeforeRender()
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			EventHelper::trigger('onBeforeRender', array());
		}
	}

	/**
	 * Forward prepareForm events
	 *
	 * @param   JForm  $form  The form to be altered
	 * @param   array  $data  The associated data for the form
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function onContentPrepareForm($form, $data)
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			EventHelper::trigger('onPrepareForm', array('form' => &$form, 'data' => &$data));
		}
	}

	/**
	 * Forwards prepareFormData events
	 *
	 * @param   string  $context  The context for the data
	 * @param   mixed   $data     An object containing the data for the form.
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function onContentPrepareData($context, $data)
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			$event = EventHelper::trigger('onPrepareFormData', array('context' => $context, 'data' => &$data));
			$data  = $event->getArgument('data');
		}
	}

	/**
	 * Method is called right before an item is saved
	 *
	 * @param   string  $context  The calling context
	 * @param   JTable  $table    A JTable object
	 * @param   bool    $isNew    If the content is just about to be created
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function onContentBeforeSave($context, $table, $isNew)
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			$event = EventHelper::trigger('onContentBeforeSave', array('context' => $context, 'table' => &$table, 'isNew' => $isNew));
			$table = $event->getArgument('table');
		}
	}

	/**
	 * Forwards contentAfterSave events
	 *
	 * @param   string  $context  The calling context
	 * @param   object  $table    A JTable object
	 * @param   bool    $isNew    If the content is just about to be created
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function onContentAfterSave($context, $table, $isNew)
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			EventHelper::trigger('onContentAfterSave', array('context' => $context, 'table' => &$table, 'isNew' => $isNew));
		}
	}

	/**
	 * Forwards onContentAfterDelete events
	 *
	 * @param   string  $context  The calling context
	 * @param   object  $table    A JTable object
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function onContentAfterDelete($context, $table)
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			EventHelper::trigger('onContentAfterDelete', array('context' => $context, 'table' => &$table, 'isNew' => $isNew));
		}
	}

	/**
	 * Forwards onContentChangeState events
	 *
	 * @param   string  $context  The calling context
	 * @param   array   $pks      The array of primary keys
	 * @param   object  $value    The value of the state
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function onContentChangeState($context, $pks, $value)
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			EventHelper::trigger('onContentChangeState', array('context' => $context, 'pks' => $pks, 'value' => $value));
		}
	}

	/**
	 * Fetch the available context of email template
	 *
	 * @param   string    $context   The calling context
	 * @param   string[]  $contexts  The list of email context the should be populated
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function onFetchEmailContext($context, array &$contexts = array())
	{
		if (class_exists('Sellacious\Event\EventHelper') && $context === 'com_sellacious.emailtemplate')
		{
			$event = EventHelper::trigger('onFetchNotificationContext', array('context' => 'com_sellacious.notification', 'contexts' => $contexts));

			$contexts = $event->getArgument('contexts');
		}
	}

	/**
	 * Forwards onLoadProductFilters events
	 *
	 * @param   string  $context  The calling context
	 * @param   array   $filters  List of filters
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function onLoadProductFilters($context, &$filters)
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			$event   = EventHelper::trigger('onLoadProductFilters', array('context' => $context, 'filters' => &$filters));
			$filters = $event->getArgument('filters');
		}
	}

	/**
	 * Forwards onProcessListQuery events
	 *
	 * @param   string          $context  The calling context
	 * @param   JDatabaseQuery  $query    The database query to process
	 * @param   JObject         $state    The model state object
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function onProcessListQuery($context, $query, $state)
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			EventHelper::trigger('onProcessListQuery', array('context' => $context, 'query' => $query, 'state' => $state));
		}
	}

	/**
	 * Forwards onLoadTemplateVariables events
	 *
	 * @param  AbstractTemplate  $template
	 * @param  string            $context
	 *
	 * @since  2.4.0
	 */
	public function onLoadTemplateVariables($template, $context)
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			$event = EventHelper::trigger('onLoadTemplateVariables', array('template' => $template, 'context' => $context));

			$template = $event->getArgument('template');
		}
	}

	/**
	 * Forwards onLoadTemplateValues events
	 *
	 * @param  AbstractTemplate  $template  Template object
	 * @param  string            $context   Calling context
	 * @param  stdClass          $data      Data which can be used to fill values
	 * @param  array             $values    Values to be filled for shortcodes
	 *
	 * @since  2.4.0
	 */
	public function onLoadTemplateValues($template, $context, $data, &$values)
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			$event = EventHelper::trigger('onLoadTemplateValues', array('template' => $template, 'context' => $context, 'data' => $data, 'values' => $values));

			$values = $event->getArgument('values');
		}
	}

	/**
	 * Method to add more options to sortoptions field
	 *
	 * @param   string                          $context     Calling context
	 * @param   stdClass[]                      $options     Options to load
	 * @param   string                          $columnName  Name of column
	 * @param   SellaciousFormFieldSortOptions  $field       The field
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	public function onLoadFieldOptions($context, &$options, $columnName, $field)
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			$args    = array('context' => $context, 'options' => $options, 'columnName' => $columnName, 'field' => $field);
			$event   = EventHelper::trigger('onLoadFieldOptions', $args);
			$options = $event->getArgument('options');
		}
	}

	/**
	 * Forwards onParseTemplate event
	 *
	 * @param   string    $context      The context for the data
	 * @param   Registry  $data         The data object
	 * @param   array     $replacements Array of replacements by code
	 *
	 * @since   2.4.0
	 */
	public function onParseTemplate($context, $data, &$replacements)
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			$event = EventHelper::trigger('onParseTemplate', array('context' => $context, 'data' => $data, 'replacements' => &$replacements));

			$replacements = $event->getArgument('replacements');
		}
	}

	/**
	 * Forwards onRenderFormValues event
	 *
	 * @param  string    $context  The calling context
	 * @param  Registry  $data     The data object
	 * @param  array     $values   Array of Form values
	 *
	 * @since  2.4.0
	 */
	public function onRenderFormValues($context, $data, &$values)
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			$event = EventHelper::trigger('onRenderFormValues', array('context' => $context, 'data' => $data, 'values' => &$values));

			$values = $event->getArgument('values');
		}
	}

	/**
	 * Forwards onProcessProduct event
	 *
	 * @param   string     $context  The calling context
	 * @param   \stdClass  $item     The product object in question
	 *
	 * @since   2.4.0
	 */
	public function onProcessProduct($context, $item)
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			$event = EventHelper::trigger('onProcessProduct', array('context' => $context, 'item' => $item));

			$item = $event->getArgument('item');
		}
	}

	/**
	 * Forwards OnParseViewTemplate event
	 *
	 * @param   $context  string     The calling context
	 * @param   $data    \JRegistry  The data object
	 * @param   $html     string     The html layout
	 * @param   $options  array      Extra Options
	 *
	 * @since   2.4.0
	 */
	public function onParseViewTemplate($context, $data, &$html, $options = array())
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			$event = EventHelper::trigger('onParseViewTemplate', array('context' => $context, 'data' => $data, 'html' => &$html, 'options' => $options));

			$html = $event->getArgument('html');
		}
	}

	/**
	 * Forwards onTemplatePreview event
	 *
	 * @param  string  $context          The calling context
	 * @param  string  $templateContext  The template context
	 * @param  string  $body             The html string which needs to be replaced
	 *
	 * @throws  \Exception
	 *
	 * @since   2.4.0
	 */
	public function onTemplatePreview($context, $templateContext, &$body)
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			$event = EventHelper::trigger('onTemplatePreview', array('context' => $context, 'templateContext' => $templateContext, 'body' => &$body));

			$body = $event->getArgument('body');
		}
	}

	/**
	 * Forwards onParseProductRow event
	 *
	 * @param   string     $context       The calling context
	 * @param   \stdClass  $product       The product object
	 * @param   array      $replacements  Array of short code replacements
	 *
	 * @since   2.4.0
	 */
	public function onParseProductRow($context, $product, &$replacements)
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			$event = EventHelper::trigger('onParseProductRow', array('context' => $context, 'product' => $product, 'replacements' => &$replacements));

			$replacements = $event->getArgument('replacements');
		}
	}

	/**
	 * This method executes right before the module is about to be rendered
	 *
	 * @param   stdClass  $module   The module object
	 * @param   array     $attribs  Module parameters
	 *
	 * @return  void
	 *
	 * @since   2.4.2
	 */
	public function onRenderModule(&$module, &$attribs)
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			$event   = EventHelper::trigger('onRenderModule', array('module' => $module, 'attribs' => $attribs));
			$module  = $event->getArgument('module');
			$attribs = $event->getArgument('attribs');
		}
	}

	/**
	 * Forwards onBeforeDisplayView events
	 *
	 * @param  string          $context
	 * @param  SellaciousView  $view
	 *
	 * @since  2.4.0
	 */
	public function onBeforeDisplayView($context, $view)
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			$event = EventHelper::trigger('onBeforeDisplayView', array('context' => $context, 'view' => $view));
			$view  = $event->getArgument('view');
		}
	}

	/**
	 * This method is called before an order is placed.
	 *
	 * @param   string  $context
	 * @param   object  $order
	 * @param   array   $products
	 * @param   Cart    $cart
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function onBeforePlaceOrder($context, &$order, &$products, $cart)
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			$event    = EventHelper::trigger('onBeforePlaceOrder', array('context' => $context, 'order' => $order, 'products' => $products, 'cart' => $cart));
			$order    = $event->getArgument('order');
			$products = $event->getArgument('products');
		}
	}

	/**
	 * This method is called after an order is placed.
	 *
	 * @param   string  $context
	 * @param   object  $order
	 * @param   array   $products
	 * @param   Cart    $cart
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function onAfterPlaceOrder($context, $order, $products, $cart)
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			EventHelper::trigger('onAfterPlaceOrder', array('context' => $context, 'order' => $order, 'products' => $products, 'cart' => $cart));
		}
	}

	/**
	 * This method is called on completing payment.
	 *
	 * @param   string  $context  The calling context
	 * @param   object  $payment  Holds the payment object from the payments table for the target order
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function onAfterOrderPayment($context, $payment)
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			EventHelper::trigger('onAfterOrderPayment', array('context' => $context, 'payment' => $payment));
		}
	}

	/**
	 * This method is called after order status is changed.
	 *
	 * @param   string  $context   The calling context
	 * @param   int     $order_id  The concerned order id
	 * @param   string  $item_uid  The concerned order item code
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function onAfterOrderChange($context, $order_id, $item_uid = null)
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			EventHelper::trigger('onAfterOrderChange', array('context' => $context, 'order_id' => $order_id));
		}
	}

	/**
	 * Method called when validating cart
	 *
	 * @param   string  $context
	 * @param   Cart    $cart
	 * @param   array   $cartErrors
	 * @param   array   $itemErrors
	 *
	 * @since   2.4.0
	 */
	public function onValidateCart($context, $cart, &$cartErrors, &$itemErrors)
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			$event      = EventHelper::trigger('onValidateCart', array('context' => $context, 'cart' => $cart, 'cartErrors' => $cartErrors, 'itemErrors' => $itemErrors));
			$cart       = $event->getArgument('cart');
			$cartErrors = $event->getArgument('cartErrors');
			$itemErrors = $event->getArgument('itemErrors');
		}
	}

	/**
	 * Trigger called before adding the cart item
	 *
	 * @param   Sellacious\Cart\Item   $item  The product item.
	 * @param   Sellacious\Cart        $cart  The cart.
	 *
	 * @since   2.4.0
	 */
	public function onBeforeAddCartItem($context, &$item, $cart)
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			$event = EventHelper::trigger('onBeforeAddCartItem', array('context' => $context, 'item' => $item, 'cart' => $cart));
			$item  = $event->getArgument('item');
		}
	}

	/**
	 * Trigger called after processing cart item
	 *
	 * @param   Sellacious\Cart\Item   $item  The product item.
	 *
	 * @since   2.4.0
	 */
	public function onAfterProcessCartItem($context, $item)
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			$event = EventHelper::trigger('onAfterProcessCartItem', array('context' => $context, 'item' => $item));
			$item  = $event->getArgument('item');
		}
	}

	/**
	 * Trigger called when loading handlers
	 *
	 * @param   string   $context  The calling context.
	 *
	 * @since   2.4.0
	 */
	public function onLoadHandlers($context)
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			EventHelper::trigger('onLoadHandlers', array('context' => $context));
		}
	}

	/**
	 * Trigger called after saving user through joomla register.
	 *
	 * @param   array    $user     Holds the new user data.
	 * @param   boolean  $isnew    True if a new user is stored.
	 * @param   boolean  $success  True if user was successfully stored in the database.
	 * @param   string   $msg      Message.
	 *
	 * @return  void
	 *
	 * @since   2.5.1
	 */
	public function onUserAfterSave($user, $isnew, $success, $msg)
	{
		if (class_exists('Sellacious\Event\EventHelper'))
		{
			EventHelper::trigger('onUserAfterSave', array('user' => $user,'isnew' => $isnew, 'success' => $success, 'msg' => $msg));
		}
	}
}
