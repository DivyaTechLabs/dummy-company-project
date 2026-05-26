<?php

namespace PhpUnitConversion;

class Exception extends \Exception
{
	/**
	 * @var  string
	 *
	 * @since   1.0.0
	 */
    protected $error;

    /**
     * @param   array  $variables
     *
     * @since   1.0.0
     */
    public function __construct(array $variables = [])
    {
        parent::__construct(strtr($this->error, $variables));
    }
}
