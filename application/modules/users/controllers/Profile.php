<?php if (!defined('BASEPATH')) exit('No direct script access allowed');

/*
 * Controller untuk user mengubah password sendiri.
 * Tidak memerlukan password lama.
 */

class Profile extends Admin_Controller
{
    // Halaman ini harus tetap bisa dibuka saat password kedaluwarsa.
    protected $skip_password_check = TRUE;

    public function __construct()
    {
        parent::__construct();
        $this->lang->load('users');
        $this->load->model('users/users_model');
        $this->template->page_icon('fa fa-key');
    }

    public function index()
    {
        redirect('users/profile/password');
    }

    public function password()
    {
        $notice = $this->session->flashdata('password_notice');
        if ($notice) {
            $this->template->set_message($notice, 'warning');
        }

        if (isset($_POST['save'])) {
            if ($this->save_password()) {
                $this->template->set_message(lang('users_password_change_success'), 'success');
                redirect('/');
            }
        }

        $this->template->set('expired', $this->auth->is_password_expired($this->user_data->password_changed_on));
        $this->template->set('changed_on', $this->user_data->password_changed_on);
        $this->template->title(lang('users_change_password_title'));
        $this->template->render('change_password');
    }

    protected function save_password()
    {
        $this->form_validation->set_rules('password', 'lang:users_password_new', 'required');
        $this->form_validation->set_rules('re-password', 'lang:users_repassword', 'required|matches[password]');

        if ($this->form_validation->run($this) === FALSE) {
            $this->template->set_message(validation_errors(), 'error');
            return FALSE;
        }

        $password = $this->input->post('password');

        $error = $this->auth->password_policy_error($password);
        if ($error) {
            $this->template->set_message($error, 'error');
            return FALSE;
        }

        $id_user = $this->auth->user_id();

        // Password baru tidak boleh sama dengan password yang sedang dipakai.
        $current = $this->users_model->select('password')->find($id_user);
        if ($current && password_verify($password, $current->password)) {
            $this->template->set_message(lang('users_password_same_as_old'), 'error');
            return FALSE;
        }

        $result = $this->users_model->update($id_user, array(
            'password'            => $this->auth->hash_password($password),
            'password_changed_on' => date('Y-m-d H:i:s'),
        ));

        if (!$result) {
            $this->template->set_message(lang('users_edit_fail'), 'error');
            return FALSE;
        }

        return TRUE;
    }
}
