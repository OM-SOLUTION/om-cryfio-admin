<?php

include_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';

/**
 * Module descriptor, like __manifest__.py in Odoo: what the module is and what it
 * adds to Dolibarr. Disable and enable the module after changing it.
 */
class modOmCryfioAdmin extends DolibarrModules
{
	public function __construct($db)
	{
		// Identity
		$this->db = $db;
		// Unique among Dolibarr modules; the permission ids start with it.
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
		// "login" covers the sign-in hook, "main" the hook run on every page.
		$this->module_parts = array('hooks' => array('login', 'main'));
		$this->dirs = array();
		$this->config_page_url = array();
		$this->const = array();
		$this->boxes = array();
		$this->cronjobs = array();

		// "Two-factor" tab on a user's page, for that user, Owners and administrators.
		$this->tabs = array(
			array('data' => 'user:+omcryfio2fa:OmCryfio2faTab:omcryfioadmin@omcryfioadmin:$user->admin || $user->hasRight("omcryfioadmin", "owner") || $user->id == $object->id:/omcryfioadmin/twofactor/manage.php?id=__ID__'),
		);

		// Rights: the two roles of the backend's admin API. An Owner can do everything an Admin can.
		$this->rights = array();

		$this->rights[0][0] = $this->numero.'01';
		$this->rights[0][1] = 'Admin: view, suspend and reactivate accounts';
		$this->rights[0][4] = 'admin';

		$this->rights[1][0] = $this->numero.'02';
		$this->rights[1][1] = 'Owner: also statistics, audit log and platform settings';
		$this->rights[1][4] = 'owner';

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
			'enabled' => '$user->hasRight("omcryfioadmin", "admin") || $user->hasRight("omcryfioadmin", "owner")',
			'perms' => '$user->hasRight("omcryfioadmin", "admin") || $user->hasRight("omcryfioadmin", "owner")',
			'target' => '',
			'user' => 0,
		);

		$this->menu[1] = array(
			'fk_menu' => 'fk_mainmenu=omcryfioadmin',
			'type' => 'left',
			'mainmenu' => 'omcryfioadmin',
			'leftmenu' => 'omcryfioadmin_accounts',
			'titre' => 'OmCryfioAccounts',
			'prefix' => img_picto('', 'user', 'class="pictofixedwidth valignmiddle paddingright"'),
			'url' => '/omcryfioadmin/accounts/list.php',
			'langs' => 'omcryfioadmin@omcryfioadmin',
			'position' => 1001,
			'enabled' => '$user->hasRight("omcryfioadmin", "admin") || $user->hasRight("omcryfioadmin", "owner")',
			'perms' => '$user->hasRight("omcryfioadmin", "admin") || $user->hasRight("omcryfioadmin", "owner")',
			'target' => '',
			'user' => 0,
		);

		$this->menu[2] = array(
			'fk_menu' => 'fk_mainmenu=omcryfioadmin',
			'type' => 'left',
			'mainmenu' => 'omcryfioadmin',
			'leftmenu' => 'omcryfioadmin_platform',
			'titre' => 'OmCryfioPlatformSettings',
			'prefix' => img_picto('', 'setup', 'class="pictofixedwidth valignmiddle paddingright"'),
			'url' => '/omcryfioadmin/platform.php',
			'langs' => 'omcryfioadmin@omcryfioadmin',
			'position' => 1002,
			'enabled' => '$user->hasRight("omcryfioadmin", "owner")',
			'perms' => '$user->hasRight("omcryfioadmin", "owner")',
			'target' => '',
			'user' => 0,
		);
	}

	/**
	 * Runs when the module is enabled: creates the tables, then registers
	 * the hooks, permissions and menu.
	 *
	 * @param string $options Options passed by Dolibarr
	 * @return int 1 if enabled, 0 on failure
	 */
	public function init($options = ''): int
	{
		if ($this->_load_tables('/omcryfioadmin/sql/') <= 0) {
			return 0;
		}

		return $this->_init(array(), $options);
	}
}
