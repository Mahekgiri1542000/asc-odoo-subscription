<?php
require_once('ripcord/ripcord.php');
require_once('helpers.php');

class Odoo{
    public $odoo_url;
    public $odoo_db;
    public $odoo_username;
    public $odoo_password;
    public $uid;
    public $models;

    public function __construct($odoo_url, $odoo_db, $odoo_username, $odoo_password){
        $common = ripcord::client("$odoo_url/xmlrpc/2/common");

        $this->odoo_url = $odoo_url;
        $this->odoo_db = $odoo_db;
        $this->odoo_username = $odoo_username;
        $this->odoo_password = $odoo_password;
        $this->uid = $common->authenticate($odoo_db, $odoo_username, $odoo_password, array());
        $this->models = ripcord::client("$odoo_url/xmlrpc/2/object");

        debug($this->uid);

        // if (!is_int($this->uid)) {
        //     error_log("Odoo Authentication Failed: " . print_r($this->uid, true));
        //     throw new Exception("Failed to authenticate with Odoo. Response: " . print_r($this->uid, true));
        // }
    }

    function getProducts(){
        $fields = [
            'id',
            'name',
            'description',
            'list_price'
        ];

        $projects = $this->models->execute_kw($this->odoo_db, $this->uid, $this->odoo_password, 'product.product', 'search_read', array(), array('fields'=>$fields));
        return $projects;
    }

    public function getProductDetails($productId)
    {
        $fields = [
            'id',
            'name',
            'list_price',
            'default_code',
            'description_sale',
            'description',
            'type',
            'uom_id',
            'categ_id',
            'barcode',
            'qty_available',
            'virtual_available',
            'weight'
        ];

        $project = $this->models->execute_kw($this->odoo_db, $this->uid, $this->odoo_password, 'product.product', 'read', array($productId), array('fields'=>$fields));

        return $project;
    }
}