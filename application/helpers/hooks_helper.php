<?php

defined('BASEPATH') OR exit('No direct script access allowed');

use Primetecsol\PhpHookSystem\Hooks;

/**
 * Hooks helper
 * 
 * @since  Version 1.0
 * @author  NayamCRM
 * @link    https://nayamcrm.primetecsol.com
 * 
 * @return Hooks
 */
function hooks(): object
{
    static $instance = null;

    if ($instance === null) {
        $instance = new Hooks();
    }

    return $instance;
}