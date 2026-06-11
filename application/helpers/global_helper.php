<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * admin_url()
 * 
 * Helper function to generate admin URLs. It prepends 'admin/' to the given URI.
 * @param string $uri The URI segment to append to the admin base URL.
 * @return string The full admin URL.
 */
function admin_url($uri = '') {
    return site_url('admin/' . $uri);
}