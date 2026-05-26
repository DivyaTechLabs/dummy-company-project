<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

defined('_JEXEC') or die;

use Sellacious\Config\ConfigHelper;
use Sellacious\Media\Image\ImageHelper;
use Sellacious\Media\Image\ImageUrl;
use Sellacious\Media\Image\ResizeImage;
use Sellacious\Product;

class SeoMarkupHelper
{
	/**
	 * Create Google Structured Data for Product
	 *
	 * @param   stdClass  $item  Product details
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   1.6.0
	 */
	public static function getGoogleProductData($item)
	{
		$helper = SellaciousHelper::getInstance();

		$googleProduct = [];

		$config        = ConfigHelper::getInstance('com_sellacious');
		$product       = new Product(isset($item->title) ? $item->id : $item->product_id, $item->variant_id, $item->seller_uid);
		$productImages = $product->getImages();
		$images        = [];

		$productTitle  = $item->title ?? $item->product_title;
		$productDesc   = $item->description ?? $item->product_description;
		$productDesc   = $productDesc ?: ($item->introtext ?? '');
		$productSku    = $item->product_sku ?? $item->local_sku;
		$productRating = $item->rating ?? $item->product_rating;
		$mfrCompany    = '';

		if (isset($item->manufacturer_company))
		{
			$mfrCompany = $item->manufacturer_company;
		}
		elseif (isset($item->manufacturer) && is_string($item->manufacturer))
		{
			$mfrCompany = $item->manufacturer;
		}

		$googleProduct['@context'] = 'http://schema.org/';
		$googleProduct['@type']    = 'Product';
		$googleProduct['name']     = $productTitle;

		// Attach Product images to the markup
		foreach ($productImages as $image)
		{
			if ($helper->core->isValidUrl($image))
			{
				$images[] = $image instanceof ImageUrl ? $image->getUrl() : $image;
			}
			else
			{
				$images[] = JUri::root() . $image;
			}
		}

		if (!empty($images))
		{
			$googleProduct['image'] = $images;
		}

		if ($productDesc)
		{
			$googleProduct['description'] = strip_tags($productDesc);
		}

		$googleProduct['sku'] = $productSku;

		if (isset($item->variant_id) && $item->variant_id > 0)
		{
			$googleProduct['sku'] = $item->variant_sku;
		}

		// Manufacturer Part Number
		$mpn = isset($item->variant_id) && $item->variant_id > 0 ? $item->variant_sku : $item->product_sku;

		if ($mpn)
		{
			$googleProduct['mpn'] = $mpn;
		}

		// Attach Brand/Manufacturer
		$link = JRoute::_('index.php?option=com_sellacious&view=manufacturer&id=' . $item->manufacturer_id, false, JRoute::TLS_IGNORE, true);

		$googleProduct['brand'] = [
			'@type' => 'Brand',
			'name'  => $mfrCompany,
			'url'   => $link
		];

		// GTIN (Barcodes)
		if (isset($item->barcodes))
		{
			$barcodes = (array) $item->barcodes;

			foreach ($barcodes as $barcodeType => $values)
			{
				$barcode = '';

				if (isset($values['seller']) && $values['seller'])
				{
					$barcode = $values['seller'];
				}
				elseif (isset($values['product']) && $values['product'])
				{
					$barcode = $values['product'];
				}

				if (!$barcode)
				{
					continue;
				}

				$gtin = SeoMarkupHelper::getGtinType($barcodeType, $barcode);

				// If already set, then no need
				if (!$gtin || isset($googleProduct[$gtin]))
				{
					continue;
				}

				$googleProduct[$gtin] = $barcode;
			}
		}

		// Attach Rating/Review
		$rating = $productRating;

		if (isset($rating->count) && $rating->count)
		{
			$googleProduct['aggregateRating'] = [
				'@type'       => 'AggregateRating',
				'worstRating' => 0,
				'ratingValue' => $rating->rating,
				'reviewCount' => (int) $rating->count,
			];
		}

		// Attach price/offer details
		$googlePrice                  = [];
		$googlePrice['@type']         = 'Offer';
		$googlePrice['priceCurrency'] = $item->seller_currency ?: $helper->currency->getGlobal('code_3');
		$googlePrice['price']         = isset($item->price) ? $item->price->sales_price : (isset($item->sales_price) ? $item->sales_price : 0);

		if (isset($item->stock_capacity) && $item->stock_capacity > 0)
		{
			$googlePrice['availability']   = 'http://schema.org/InStock';
			$googlePrice['inventoryLevel'] = ['@type' => 'QuantitativeValue', 'value' => (int) $item->stock_capacity];
		}
		else
		{
			$googlePrice['availability'] = 'http://schema.org/OutOfStock';
		}

		// Return Policy (Retrieving from Global configuration for now)
		$purchaseReturn = [
			'table_name' => 'config',
			'context'    => 'purchase_return_icon',
			'record_id'  => 1,
		];
		$return         = $helper->media->getItem($purchaseReturn);
		$returnDays     = (int) $return->doc_reference;

		if ($config->getInt('purchase_return') === 1 && $returnDays > 0)
		{
			$merchantReturnPolicy = [
				'@type'                => 'MerchantReturnPolicy',
				'applicableCountry'    => 'US',
				'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
				'merchantReturnDays'   => $returnDays,
				'returnMethod'         => 'https://schema.org/ReturnByMail',
				'returnFees'           => 'https://schema.org/FreeReturn',
			];

			$googlePrice['hasMerchantReturnPolicy'] = $merchantReturnPolicy;
		}

		$googlePrice['seller']   = ['@type' => 'Organization', 'name' => $item->seller_company ? : $item->seller_name];
		$googlePrice['url']      = JRoute::_('index.php?option=com_sellacious&view=product&p=' . $item->code, false, JRoute::TLS_IGNORE, true);
		$googleProduct['offers'] = $googlePrice;

		$listingType   = $helper->listingtype->getTitleById((int) $item->listing_type);
		$itemCondition = $helper->listingtype->getTitleById((int) $item->item_condition);

		if ($listingType && $item->listing_type !== $item->item_condition)
		{
			$listingType .= ' - ' . $itemCondition;
		}

		$googleProduct['itemCondition'] = $listingType;

		return $googleProduct;
	}

	/**
	 * Method to get GTIN type from Barcode type
	 *
	 * @param   string  $barcodeType  Type of barcode
	 * @param   string  $barcode
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected static function getGtinType($barcodeType, $barcode = '')
	{
		switch ($barcodeType)
		{
			case 'ean13':
			case 'jan13':
			case 'isbn':
				$gtin = 'gtin13';
				break;
			case 'ean8':
			case 'issn':
				$gtin = 'gtin8';
				break;
			case 'upca':
			case 'upce':
				$gtin = 'gtin12';
				break;
			case 'itf14':
				$gtin = 'gtin14';
				break;
			default:
				$gtin = '';
				break;
		}

		// If gtin type not found, then try to find from barcode
		if (!$gtin && $barcode)
		{
			$length = strlen($barcode);

			// These are allowed gtin types
			$types = [8, 12, 13, 14];

			if (in_array($length, $types))
			{
				$gtin = 'gtin' . $length;
			}
		}

		return $gtin;
	}

	/**
	 * Method to get store configuration parameter
	 *
	 * @param   int     $sellerUid  User id of the store
	 * @param   string  $param      Parameter to get
	 * @param   mixed   $default    Default value
	 *
	 * @return  mixed
	 *
	 * @since   2.4.0
	 */
	public static function getStoreSetting($sellerUid, $param, $default = null)
	{
		$helper = SellaciousHelper::getInstance();

		$seoConfig     = ConfigHelper::getInstance('com_distyman_seo');
		$generalConfig = $seoConfig->get($param, false);
		$sellerConfig  = $helper->seller->getParam($sellerUid, $param);
		$generalConfig = $sellerConfig == -1 ? $generalConfig : $sellerConfig;

		return $generalConfig == null ? $default : $generalConfig;
	}

	/**
	 * Create Google Structured Data for Store
	 *
	 * @param   int  $sellerUid  User id of the store
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function getGoogleStoreData($sellerUid)
	{
		$helper = SellaciousHelper::getInstance();
		$markup = [];

		$store   = JFactory::getUser($sellerUid);
		$seller  = $helper->seller->getItem(['user_id' => $sellerUid]);
		$profile = $helper->profile->getItem(['user_id' => $sellerUid]);

		$storeName = $seller->store_name ?: $store->name;
		$storeUrl  = JUri::current();

		$markup['@context'] = 'http://schema.org/';
		$markup['@type']    = SeoMarkupHelper::getStoreSetting($sellerUid, 'markup_store_type', 'LocalBusiness');

		// Store image
		$logo = ImageHelper::getImages('sellers', $seller->id, 'logo');
		$logo = ImageHelper::getResized($logo, 250, 250, false, 100, ResizeImage::RESIZE_EXACT_WIDTH);
		$logo = ImageHelper::getUrls($logo, true);

		if ($logo)
		{
			$markup['image'] = $logo;
		}

		$markup['@id']  = $storeUrl;
		$markup['name'] = $storeName;

		// Address
		if ($seller->loc_country)
		{
			$address = [
				'@type'          => 'PostalAddress',
				'addressCountry' => $seller->loc_country,
			];

			if ($seller->store_address)
			{
				$address['streetAddress'] = $seller->store_address;
			}

			if ($seller->loc_locality)
			{
				$address['addressLocality'] = $seller->loc_locality;
			}

			if ($seller->loc_state)
			{
				$address['addressRegion'] = $seller->loc_state;
			}

			if ($seller->loc_zip)
			{
				$address['postalCode'] = $seller->loc_zip;
			}

			$markup['address'] = $address;
		}

		// Geolocation
		if ($seller->store_location)
		{
			$geo = explode(',', $seller->store_location);

			$markup['geo'] = [
				'@type'     => 'GeoCoordinates',
				'latitude'  => $geo[0],
				'longitude' => $geo[1],
			];
		}

		$markup['url'] = $storeUrl;

		if ($profile->mobile)
		{
			$markup['telephone'] = $profile->mobile;
		}

		// Opening Hours
		$timings = $helper->seller->getTimings($sellerUid, 'timings', 1);

		if ($timings)
		{
			$hours = [];

			foreach ($timings as $timing)
			{
				$hours[] = [
					'@type'     => 'OpeningHoursSpecification',
					'dayOfWeek' => SellaciousHelperSeller::DAYS_LONG[$timing['week_day']],
					'opens'     => JFactory::getDate($timing['from_time'])->format('H:i'),
					'closes'    => JFactory::getDate($timing['to_time'])->format('H:i'),
				];
			}

			$markup['openingHoursSpecification'] = $hours;
		}

		// Rating/Reviews
		$ratings = $helper->seller->getSellerReviews($sellerUid);

		if ($ratings)
		{
			$reviews = [];

			foreach ($ratings as $rating)
			{
				$review = [
					'@type'         => 'Review',
					'author'        => $rating->author_name,
					'datePublished' => JFactory::getDate($rating->created)->format('Y-m-d'),
					'reviewRating'  => [
						'@type'       => 'Rating',
						'bestRating'  => '5',
						'worstRating' => '1',
						'ratingValue' => $rating->rating,
					]
				];

				if ($rating->title)
				{
					$review['name'] = $rating->title;
				}

				if ($rating->comment)
				{
					$review['description'] = $rating->comment;
				}

				$reviews[] = $review;
			}

			$markup['review'] = $reviews;
		}

		return $markup;
	}

	/**
	 * Get website markup schemas to include for seo in header
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.2
	 */
	public static function getWebsiteSchema()
	{
		$seoConfig = ConfigHelper::getInstance('com_distyman_seo');

		if (!$seoConfig->getBool('google_markup.website', true))
		{
			return [];
		}

		$config   = ConfigHelper::getInstance('com_sellacious');
		$url      = JRoute::_('index.php', true, JROUTE::TLS_IGNORE, true);
		$shopName = $config->get('shop_name');

		return [
			'@context'        => 'https://schema.org',
			'@type'           => 'WebSite',
			'@id'             => $url . '#website',
			'name'            => $shopName,
			'url'             => $url,
			'potentialAction' => [
				'@type'  => 'SearchAction',
				'target' => [
					'@type'       => 'EntryPoint',
					'urlTemplate' => JRoute::_('index.php?option=com_sellacious&view=products&layout=search&q={search_term_string}', true, JROUTE::TLS_IGNORE, true),
				],
				'query-input' => 'required name=search_term_string'
			]
		];
	}

	/**
	 * Get organization markup schemas to include for seo in header
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.2
	 */
	public static function getOrganizationSchema()
	{
		$helper    = SellaciousHelper::getInstance();
		$seoConfig = ConfigHelper::getInstance('com_distyman_seo');

		if (!$seoConfig->getBool('google_markup.organization', true))
		{
			return [];
		}

		$config        = ConfigHelper::getInstance('com_sellacious');
		$url           = JRoute::_('index.php', true, JROUTE::TLS_IGNORE, true);
		$country       = $helper->location->loadObject(['id' => $config->get('shop_country')]);
		$contactPoints = [];

		if ($config->get('shop_phone1', '') != '')
		{
			$contactPoints[] = [
				'@type'             => 'ContactPoint',
				'telephone'         => $config->get('shop_phone1', ''),
				'email'             => $config->get('shop_email', ''),
				'contactType'       => 'Sales',
				'contactOption'     => 'http://schema.org/TollFree',
				'areaServed'        => $country ? $country->iso_code : '',
				'availableLanguage' => JFactory::getLanguage()->getName(),
			];
		}

		if ($config->get('shop_phone2', '') != '')
		{
			$contactPoints[] = [
				'@type'             => 'ContactPoint',
				'telephone'         => $config->get('shop_phone2', ''),
				'email'             => $config->get('shop_email', ''),
				'contactType'       => 'Sales',
				'contactOption'     => 'http://schema.org/TollFree',
				'areaServed'        => $country ? $country->iso_code : '',
				'availableLanguage' => JFactory::getLanguage()->getName(),
			];
		}

		$schema = [
			'@context'     => 'https://schema.org',
			'@type'        => 'Organization',
			'@id'          => $url . '#organization',
			'name'         => $config->get('shop_name', ''),
			'description'  => $config->get('shop_description', ''),
			'url'          => $url,
			'contactPoint' => $contactPoints,
			'address' => [
				'@type'               => 'PostalAddress',
				'postOfficeBoxNumber' => $config->get('shop_office_box_number', ''),
				'addressLocality'     => $config->get('shop_locality', ''),
				'addressRegion'       => $config->get('shop_region', ''),
				'postalCode'          => $config->get('shop_zip', ''),
				'streetAddress'       => $config->get('shop_address', ''),
				'addressCountry'      => [
					'@type' => 'Country',
					'name'  => $country ? $country->title : ''
				],
			],
		];

		$logo = ImageHelper::getImage('config', 1, 'shop_logo');

		if ($logo)
		{
			$schema['logo'] = $logo->getUrl(true);
		}

		$schema = static::removeEmpty($schema);

		$app = JFactory::getApplication();

		// As currently we have dependency for social links on helix template
		if (class_exists('HelixUltimate\Framework\Platform\Helper') && $app->getTemplate() === 'shaper_helixultimate')
		{
			$helix       = HelixUltimate\Framework\Platform\Helper::loadTemplateData()->params;
			$socialLinks = static::removeEmpty([
				$helix->get('facebook', ''),
				$helix->get('twitter', ''),
				$helix->get('pinterest', ''),
				$helix->get('youtube', ''),
				$helix->get('linkedin', ''),
				$helix->get('dribbble', ''),
				$helix->get('instagram', ''),
				$helix->get('behance', ''),
				$helix->get('skype', ''),
				$helix->get('whatsapp', ''),
				$helix->get('flickr', ''),
				$helix->get('vk', ''),
				$helix->get('custom', ''),
			]);

			$schema['sameAs'] = array_values($socialLinks);
		}

		return $schema;
	}

	/**
	 * Remove all empty values from given array
	 *
	 * @param   array  $values  The list of nested values from which to remove empty values
	 *
	 * @return  array
	 *
	 * @since   2.4.2
	 */
	private static function removeEmpty($values)
	{
		if (!is_array($values))
		{
			return !is_null($values) && $values !== '' && $values !== '#' ? $values : [];
		}

		$res = [];

		foreach ($values as $key => $value)
		{
			$filtered = static::removeEmpty($value);

			if ((is_array($filtered) && count($filtered)) || !is_array($filtered))
			{
				$res[$key] = $filtered;
			}
		}

		return $res;
	}
}
