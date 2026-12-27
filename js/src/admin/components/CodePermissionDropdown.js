import app from 'flarum/admin/app';
import PermissionDropdown from 'flarum/admin/components/PermissionDropdown';
import Group from 'flarum/common/models/Group';

const t = (key) => app.translator.trans('tryhackx-advanced-pages.admin.permissions.' + key);

export default class CodePermissionDropdown extends PermissionDropdown {
  groups() {
    return app.data.permissions[this.attrs.permission] || [];
  }

  toggle(id) {
    const groups = this.groups();

    this.save(groups.includes(id) ? groups.filter((group) => group !== id) : [...groups.filter((group) => group !== Group.MEMBER_ID), id]);
  }

  async save(groups) {
    const before = this.groups();
    const wider = groups.some((id) => !before.includes(id));

    if (wider && !(await app.confirm({ message: t('confirm_' + this.attrs.type), confirmText: t('confirm_button'), danger: true }))) {
      return;
    }

    super.save(groups);
    m.redraw();
  }
}
