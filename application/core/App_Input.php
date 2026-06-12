<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * App_Input
 *
 * Extends CI_Input to add support for Sucuri Web Firewall
 * which sends the real visitor IP via HTTP_X_SUCURI_CLIENTIP header.
 *
 * @see     https://docs.sucuri.net/website-firewall/troubleshooting/same-ip-for-all-users/#codeigniter
 */
class App_Input extends CI_Input
{
    /**
     * Fetch the IP Address
     *
     * Checks for the Sucuri Firewall header first, then falls back
     * to the parent method for standard IP detection.
     *
     * @return string
     */
    public function ip_address()
    {
        // Sucuri Web Firewall sends the real visitor IP via this header
        if (isset($_SERVER['HTTP_X_SUCURI_CLIENTIP']))
        {
            $sucuri_ip = $_SERVER['HTTP_X_SUCURI_CLIENTIP'];

            if ($this->valid_ip($sucuri_ip))
            {
                $_SERVER['REMOTE_ADDR'] = $sucuri_ip;
            }
        }

        return parent::ip_address();
    }
}
