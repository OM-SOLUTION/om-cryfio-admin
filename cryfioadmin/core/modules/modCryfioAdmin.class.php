<?php

include_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';

class modCryfioAdmin extends DolibarrModules
{
	public function __construct($db)
	{
		$this->db = $db;

		$this->numero = 500100;
		$this->rights_class = 'cryfioadmin';
		$this->family = 'interface';
		$this->module_position = '90';

		$this->name = preg_replace('/^mod/i', '', get_class($this));
		$this->description = 'OM-Cryfio administration';
		$this->descriptionlong = 'Administration area of the OM-Cryfio secure file-storage platform.';
		$this->editor_name = 'OM-Cryfio';
		$this->editor_url = 'https://github.com/OM-SOLUTION/om-cryfio-admin';
		$this->version = '0.1.0';
		$this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);
		$this->picto = 'generic';

		$this->module_parts = array();
		$this->dirs = array();
		$this->config_page_url = array();
		$this->depends = array();
		$this->requiredby = array();
		$this->conflictwith = array();
		$this->langfiles = array('cryfioadmin@cryfioadmin');
		$this->phpmin = array(8, 2);
		$this->need_dolibarr_version = array(24, 0);
		$this->const = array();
		$this->boxes = array();
		$this->cronjobs = array();

		$this->rights = array();
		$this->rights[0][0] = $this->numero.'01';
		$this->rights[0][1] = 'Open the OM-Cryfio administration area';
		$this->rights[0][4] = 'read';

		$this->menu = array();
		$this->menu[0] = array(
			'fk_menu' => '',
			'type' => 'top',
			'titre' => 'CryfioAdminTitle',
			'prefix' => img_picto('', $this->picto, 'class="pictofixedwidth valignmiddle"'),
			'mainmenu' => 'cryfioadmin',
			'leftmenu' => '',
			'url' => '/cryfioadmin/index.php',
			'langs' => 'cryfioadmin@cryfioadmin',
			'position' => 1000,
			'enabled' => "isModEnabled('cryfioadmin')",
			'perms' => '$user->hasRight("cryfioadmin", "read")',
			'target' => '',
			'user' => 0,
		);
	}
}
