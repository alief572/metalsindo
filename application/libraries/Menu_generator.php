<?php defined('BASEPATH') || exit('No direct script access allowed');

class Menu_generator
{
	protected $ci;
	protected $x; //Db Prefix
	protected $uri; //Current uri string
	protected $user_id;
	protected $is_admin;

	public function __construct()
	{
		$this->ci = &get_instance();

		$this->x = $this->ci->db->dbprefix;
		$this->uri = '/' . $this->ci->uri->uri_string() . '/';

		$this->ci->load->helper('app');
		//$this->ci->load->model('menus/users_model');
		$this->ci->load->library('users/auth');
		$this->user_id 	= $this->ci->auth->user_id();
		$this->is_admin = $this->ci->auth->is_admin();
	}

	public function build_menus($type = 1)
	{
		$auth = $this->get_auth_permission($this->user_id);
		if (!$auth) {
			$auth = array(NULL);
		}

		if ($type == 1) {
			$menu = $this->ci->db->select("t1.*")
				->from("{$this->x}menus as t1")
				->join("{$this->x}menus as t2", "t1.id = t2.parent_id", "left")
				//->join("{$this->x}menus as t3","t2.id = t3.parent_id","left")
				->where("t1.parent_id", 0)
				->where("t1.group_menu", $type)
				->where("t1.status", 1)
				->group_by("t1.id")
				->order_by("t1.order", "ASC")
				->get()
				->result();

			// Submenu Dashboard (ditulis di kode karena menu Dashboard bukan baris di tabel menus)
			$dash_home_act = check_class('dashboard', TRUE);
			$dash_items = array();
			if ($this->ci->auth->has_permission('Request_Payment.View')) {
				$dash_items[] = array('request_payment/dashboard', 'fa fa-table', 'Dashboard Request Payment', '/request_payment/dashboard/');
			}
			if ($this->ci->auth->has_permission('Kartu_Hutang.View')) {
				$dash_items[] = array('kartu_hutang', 'fa fa-table', 'Dashboard Hutang', '/kartu_hutang');
			}
			if ($this->ci->auth->has_permission('Accounting.View')) {
				$dash_items[] = array('accounting', 'fa fa-line-chart', 'Dashboard Accounting', '/accounting');
			}
			if ($dash_items) {
				$dash_sub_html = '';
				$dash_any_act = '';
				foreach ($dash_items as $di) {
					$act = (strpos($this->uri, $di[3]) !== FALSE) ? 'active' : '';
					if ($act) {
						$dash_any_act = 'active';
					}
					$dash_sub_html .= "<li class='" . $act . "'><a href='" . site_url($di[0]) . "'><i class='" . $di[1] . "'></i> " . $di[2] . "</a></li>";
				}
				$html = "<ul class='sidebar-menu'>
							<li class='header'></li>
							<li class='treeview " . ($dash_home_act ?: $dash_any_act) . "'>
								<a href='#'>
									<i class='fa fa-dashboard'></i>
									<span>Dashboard</span>
									<span class='pull-right-container'><i class='fa fa-angle-left pull-right'></i></span>
								</a>
								<ul class='treeview-menu'>
									<li class='" . $dash_home_act . "'><a href='" . site_url() . "'><i class='fa fa-home'></i> Beranda</a></li>
									" . $dash_sub_html . "
								</ul>
							</li>";
			} else {
				$html = "<ul class='sidebar-menu'>
							<li class='header'></li>
	                        <li class='" . check_class('dashboard', TRUE) . "'>
								<i class='fa fa-dashboard'></i>
	                            <a href='" . site_url() . "'>
	                                <i class='fa fa-dashboard'></i> 
									<span>Dashboard</span>
	                            </a>
	                        </li>";
			}

			if (is_array($menu) && count($menu)) {
				foreach ($menu as $rw) {
					$id 		= $rw->id;
					$title 		= $rw->title;
					$titleID 	= strtolower(str_replace(' ', '', $rw->title)) . $id;
					$link 		= $rw->link;
					$icon 		= $rw->icon;
					$target 	= $rw->target;
					$submenu = $this->ci->db->select("t1.*")
						->from("{$this->x}menus as t1")
						->where("t1.parent_id", $id)
						->where("t1.group_menu", $type)
						->where("t1.status", 1);
					if (!$this->is_admin) {
						$submenu = $submenu->where_in("t1.permission_id", $auth);
					}
					$submenu = $submenu->group_by("t1.id")
						->group_by("t1.id")
						->order_by("t1.order", "ASC")
						->get()
						->result();
					//Jump to end_for point
					if (count($submenu) == 0) {
						if ($link != "#") {
							if (!in_array($rw->permission_id, $auth) && $this->is_admin == FALSE) {
								goto end_for;
							}
							$active = "";
							if (strpos($this->uri, '/' . $link . '/') !== FALSE) {
								$active = "active";
							}
							$html .= "<li class='{$active}'><a href='" . ($link == '#' ? '#' : site_url($link)) . "' " . ($target == '_blank' ? "target='_blank'" : "") . "><i class='{$icon}'></i> <span>" . ucwords($title) . "</span></a></li>";
						}
						goto end_for;
					}

					$active = "";
					foreach ($submenu as $sub) {
						if (strpos($this->uri, '/' . $sub->link . '/') !== FALSE) {
							$active = "active";
							break;
						}
					}
					$html .= "
            			  <li class='treeview " . $titleID . "head {$active}'>
                      <a href='#'>
                        <i class='" . $icon . "'></i>
                        <span>" . ucwords($title) . "</span>
                        <span class='pull-right-container'>
						            	<i class='fa fa-angle-left pull-right'></i>
						          	</span>
                      </a>
                      <ul class='treeview-menu'>";

					//Make Sub Menu
					foreach ($submenu as $sub) {
						$subid 		= $sub->id;
						$subtitle 	= $sub->title;
						$sublink 	= $sub->link;
						$subicon 	= $sub->icon;
						$subtarget 	= $sub->target;
						$subtarget = "";
						if ($subtarget == '_blank') {
							$subtarget = "target='_blank'";
						}

						$submenusub = $this->ci->db->select("t1.*")
							->from("{$this->x}menus as t1")
							->where("t1.parent_id", $subid)
							->where("t1.group_menu", $type)
							->where("t1.status", 1);
						if (!$this->is_admin) {
							$submenusub = $submenusub->where_in("t1.permission_id", $auth);
						}
						$submenusub = $submenusub->group_by("t1.id")
							->group_by("t1.id")
							->order_by("t1.order", "ASC")
							->get()
							->result();
						//Jump to end_for point
						if (count($submenusub) == 0) {
							if ($sublink != "#") {
								if (!in_array($rw->permission_id, $auth) && $this->is_admin == FALSE) {
									goto end_for_sub;
								}
								$active = "";
								if (strpos($this->uri, '/' . $sublink . '/') !== FALSE) {
									$active = "active";
								}
								$html .= "
								<li class='" . $titleID . " " . $active . "'>
									<a href='" . ($sublink == '#' ? '#' : site_url($sublink)) . "'" . " " . $subtarget . ">
										<i class='" . $subicon . "'></i>" . ucwords($subtitle) . "
									</a>
								</li>";
							}
							goto end_for_sub;
						}
						$active = "";
						foreach ($submenusub as $subsub) {
							if (strpos($this->uri, '/' . $subsub->link . '/') !== FALSE) {
								$active = "active";
								break;
							}
						}
						$html .= "
	            			  <li class='treeview " . $titleID . " {$active}'>
	                      <a href='#'>
	                        <i class='" . $subicon . "'></i>" . ucwords($subtitle) . "
	                        <span class='pull-right-container'>
							            	<i class='fa fa-angle-left pull-right'></i>
							          	</span>
	                      </a>
	                      <ul class='treeview-menu'>";
						//Make Sub Menu
						foreach ($submenusub as $subsub) {
							$subidsub 		= $subsub->id;
							$subtitlesub 	= $subsub->title;
							$sublinksub 	= $subsub->link;
							$subiconsub 	= $subsub->icon;
							$subtargetsub 	= $subsub->target;
							$subtargetsub = "";
							if ($subtargetsub == '_blank') {
								$subtargetsub = "target='_blank'";
							}
							//Check current link
							if (strpos($this->uri, '/' . $sublinksub . '/') !== FALSE) {
								$active = "active";
							} else {
								$active = "";
							}
							$html .= "
							<li class='" . $titleID . " " . $active . "'>
								<a href='" . ($sublinksub == '#' ? '#' : site_url($sublinksub)) . "'" . " " . $subtargetsub . ">
									<i class='" . $subiconsub . "'></i>" . ucwords($subtitlesub) . "
								</a>
							</li>";
						}

						$html .= "
							</ul>
						</li>";
						end_for_sub:
					}
					$html .= "
						</ul>
					</li>";

					//Jump Point
					end_for:
					//END FOREACH MENU
				}
				$html .= "
					</ul>";
			}
		} else {
			//other menu
		}

		return $html;
	}

	public function build_menus_OLD($type = 1)
	{
		$auth = $this->get_auth_permission($this->user_id);
		if (!$auth) {
			$auth = array(NULL);
		}

		if ($type == 1) {
			$menu = $this->ci->db->select("t1.*")
				->from("{$this->x}menus as t1")
				->join("{$this->x}menus as t2", "t1.id = t2.parent_id", "left")
				//->join("{$this->x}menus as t3","t2.id = t3.parent_id","left")
				->where("t1.parent_id", 0)
				->where("t1.group_menu", $type)
				->where("t1.status", 1)
				->group_by("t1.id")
				->order_by("t1.order", "ASC")
				->get()
				->result();

			$html = "<ul class='sidebar-menu'>
							<li class='header'></li>
	                        <li class='" . check_class('dashboard', TRUE) . "'>
	                            <a href='" . site_url() . "'>
	                                <i class='fa fa-dashboard'></i> <span>Dashboard</span>
	                            </a>
	                        </li>";

			if (is_array($menu) && count($menu)) {
				foreach ($menu as $rw) {
					$id 		= $rw->id;
					$title 		= $rw->title;
					$link 		= $rw->link;
					$icon 		= $rw->icon;
					$target 	= $rw->target;
					$submenu = $this->ci->db->select("t1.*")
						->from("{$this->x}menus as t1")
						->where("t1.parent_id", $id)
						->where("t1.group_menu", $type)
						->where("t1.status", 1);
					if (!$this->is_admin) {
						$submenu = $submenu->where_in("t1.permission_id", $auth);
					}
					$submenu = $submenu->group_by("t1.id")
						->group_by("t1.id")
						->order_by("t1.order", "ASC")
						->get()
						->result();
					//Jump to end_for point
					if (count($submenu) == 0) {
						if ($link != "#") {
							if (!in_array($rw->permission_id, $auth) && $this->is_admin == FALSE) {
								goto end_for;
							}
							$active = "";
							if (strpos($this->uri, '/' . $link . '/') !== FALSE) {
								$active = "active";
							}
							$html .= "<li class='{$active}'><a href='" . ($link == '#' ? '#' : site_url($link)) . "' " . ($target == '_blank' ? "target='_blank'" : "") . "><i class='{$icon}'></i> <span>" . ucwords($title) . "</span></a></li>";
						}
						goto end_for;
					}
					$active = "";
					foreach ($submenu as $sub) {
						if (strpos($this->uri, '/' . $sub->link . '/') !== FALSE) {
							$active = "active";
							break;
						}
					}
					$html .= "
            			  <li class='treeview {$active}'>
                      <a href='#'>
                        <i class='" . $icon . "'></i>
                        <span>" . ucwords($title) . "</span>
                        <span class='pull-right-container'>
						            	<i class='fa fa-angle-left pull-right'></i>
						          	</span>
                      </a>
                      <ul class='treeview-menu'>";

					//Make Sub Menu
					foreach ($submenu as $sub) {
						$subid 		= $sub->id;
						$subtitle 	= $sub->title;
						$sublink 	= $sub->link;
						$subicon 	= $sub->icon;
						$subtarget 	= $sub->target;
						$subtarget = "";
						if ($subtarget == '_blank') {
							$subtarget = "target='_blank'";
						}


						//Check current link
						if (strpos($this->uri, '/' . $sublink . '/') !== FALSE) {
							$active = "active";
						} else {
							$active = "";
						}
						$html .= "
						<li class='" . $active . "'>
							<a href='" . ($sublink == '#' ? '#' : site_url($sublink)) . "'" . " " . $subtarget . ">
								<i class='" . $subicon . "'></i>" . ucwords($subtitle) . "
							</a>
						</li>";
					}
					$html .= "
						</ul>
					</li>";

					//Jump Point
					end_for:
					//END FOREACH MENU
				}
				$html .= "
					</ul>";
				/*=================================================================================================================
===================================================================================================================
===================================================================================================================
*/
			}
		} else {
			//other menu
		}

		return $html;
	}

	protected function get_auth_permission($user_id = 0)
	{
		$role_permissions = $this->ci->users_model->select("permissions.id_permission")
			->join("user_groups", "users.id_user = user_groups.id_user")
			->join("group_permissions", "user_groups.id_group = group_permissions.id_group")
			->join("permissions", "group_permissions.id_permission = permissions.id_permission")
			->where("users.id_user", $user_id)
			->find_all();

		$user_permissions = $this->ci->users_model->select("permissions.id_permission")
			->join("user_permissions", "users.id_user = user_permissions.id_user")
			->join("permissions", "user_permissions.id_permission = permissions.id_permission")
			->where("users.id_user", $user_id)
			->find_all();

		$merge = array();
		if ($role_permissions) {
			foreach ($role_permissions as $key => $rp) {
				if (!in_array($rp->id_permission, $merge)) {
					$merge[] = $rp->id_permission;
				}
			}
		}

		if ($user_permissions) {
			foreach ($user_permissions as $key => $up) {
				if (!in_array($up->id_permission, $merge)) {
					$merge[] = $up->id_permission;
				}
			}
		}

		return $merge;
	}
}
