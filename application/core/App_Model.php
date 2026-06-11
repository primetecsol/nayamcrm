<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * App_Model
 *
 * Base model class that all other models will extend.
 * This allows us to centralize common functionality for all models.
 * 
 * @property-read CI_DB_mysql_driver $db
 */
class App_Model extends CI_Model {
    
    public function __construct() {
        
        parent::__construct();

        $this->db->reconnect();

        hooks()->do_action('model_initialized', $this);
    }

}
