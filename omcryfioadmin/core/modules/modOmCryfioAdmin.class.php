<?php

include_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';

class modOmCryfioAdmin extends DolibarrModules
{
	public function __construct($db)
	{
		// Identity
		$this->db = $db;
		$this->numero = 500100;
		$this->name = preg_replace('/^mod/i', '', get_class($this));
		$this->rights_class = 'omcryfioadmin';
		$this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);

		// Presentation
		$this->description = 'OM-Cryfio administration';
		$this->descriptionlong = 'Administration area of the OM-Cryfio secure file-storage platform.';
		$this->version = '0.1.0';
		$this->editor_name = 'OM-Cryfio';
		$this->editor_url = 'https://github.com/OM-SOLUTION/om-cryfio-admin';
		$this->family = 'interface';
		$this->module_position = '90';
		$this->picto = 'generic';
		$this->langfiles = array('omcryfioadmin@omcryfioadmin');

		// Requirements
		$this->phpmin = array(8, 2);
		$this->need_dolibarr_version = array(24, 0);
		$this->depends = array();
		$this->requiredby = array();
		$this->conflictwith = array();

		// Extras
		$this->module_parts = array();
		$this->dirs = array();
		$this->config_page_url = array();
		$this->const = array();
		$this->boxes = array();
		$this->cronjobs = array();

		// Rights
		$this->rights = array();

		$this->rights[0][0] = $this->numero.'01';
		$this->rights[0][1] = 'Open the OM-Cryfio administration area';
		$this->rights[0][4] = 'read';

		$this->rights[1][0] = $this->numero.'02';
		$this->rights[1][1] = 'Manage OM-Cryfio accounts';
		$this->rights[1][4] = 'write';

		// Menu
		$this->menu = array();

		$this->menu[0] = array(
			'fk_menu' => '',
			'type' => 'top',
			'mainmenu' => 'omcryfioadmin',
			'leftmenu' => '',
			'titre' => 'OmCryfioAdminTitle',
			'prefix' => img_picto('', $this->picto, 'class="pictofixedwidth valignmiddle"'),
			'url' => '/omcryfioadmin/index.php',
			'langs' => 'omcryfioadmin@omcryfioadmin',
			'position' => 1000,
			'enabled' => 'isModEnabled("omcryfioadmin") && $user->hasRight("omcryfioadmin", "read")',
			'perms' => '$user->hasRight("omcryfioadmin", "read")',
			'target' => '',
			'user' => 0,
		);
	}
}
