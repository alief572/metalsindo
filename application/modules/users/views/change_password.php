<div class="box box-primary">
    <?= form_open($this->uri->uri_string(), array('id' => 'frm_password', 'name' => 'frm_password', 'role' => 'form', 'class' => 'form-horizontal', 'autocomplete' => 'off')) ?>
    <div class="box-body">
        <div class="form-group">
            <div class="col-md-offset-2 col-md-6">
                <div class="alert alert-warning" style="margin-bottom:10px;">
                    <i class="fa fa-warning"></i> <strong>Peringatan:</strong> <?= lang('users_password_rotation_info') ?>
                </div>
                <p class="text-muted">
                    <?= lang('users_password_policy') ?>
                    <?php if (!empty($changed_on)) : ?>
                        <br><?= lang('users_password_last_changed') ?>: <?= date('d-m-Y H:i', strtotime($changed_on)) ?>
                    <?php endif; ?>
                </p>
            </div>
        </div>
        <div class="form-group <?= form_error('password') ? ' has-error' : ''; ?>">
            <label for="password" class="col-md-2 control-label"><?= lang('users_password_new') ?></label>
            <div class="col-md-3">
                <input type="password" class="form-control" id="password" name="password" minlength="8" maxlength="100" autocomplete="new-password" autofocus />
            </div>
        </div>
        <div class="form-group <?= form_error('re-password') ? ' has-error' : ''; ?>">
            <label for="re-password" class="col-md-2 control-label"><?= lang('users_repassword') ?></label>
            <div class="col-md-3">
                <input type="password" class="form-control" id="re-password" name="re-password" maxlength="100" autocomplete="new-password" />
            </div>
        </div>
    </div>
    <div class="box-footer">
        <div class="form-group">
            <div class="col-sm-offset-2 col-sm-10">
                <button type="submit" name="save" class="btn btn-primary"><?= lang('users_btn_save') ?></button>
                <?php if (empty($expired)) {
                    echo anchor('/', lang('users_btn_cancel'), array('class' => 'btn btn-danger'));
                } else {
                    echo anchor('logout', 'Logout', array('class' => 'btn btn-danger'));
                } ?>
            </div>
        </div>
    </div>
    <?= form_close() ?>
</div>
