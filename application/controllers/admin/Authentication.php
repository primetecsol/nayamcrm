<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Authentication extends App_Controller
{
    public function __construct()
    {
        parent::__construct();
    }

    public function index()
    {
        redirect(admin_url('login'));
    }

    public function login()
    {
        return $this->view('admin/authentication/index');
    }
}