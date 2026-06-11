<?php 
defined('BASEPATH') OR exit('No direct script access allowed');

class CoreAutoload
{
    public function register(): void
    {
        spl_autoload_register([$this, 'autoload']);
    }

    public function autoload(string $class): void
    {        
        if (strpos($class, 'App_') === 0 && file_exists(APPPATH . 'core/' . $class . '.php')) {
            @include_once(APPPATH . 'core/' . $class . '.php');
        }
    }
}