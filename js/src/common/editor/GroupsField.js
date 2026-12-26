import app from 'flarum/common/app';
import Component from 'flarum/common/Component';
import classList from 'flarum/common/utils/classList';

const t = (key) => app.translator.trans('tryhackx-advanced-pages.admin.edit_page.' + key);

export default class GroupsField extends Component {
  view() {
    const { form } = this.attrs;
    const chosen = form.visibleGroups;
    const groups = app.store.all('groups').filter((group) => group.id() !== '1');

    return (
      <fieldset className="Form-group AdvancedPages-groupsField">
        <legend>{t('visible_groups_label')}</legend>
        {[
          ['visible_all', chosen === null, () => (form.visibleGroups = null)],
          ['visible_selected', chosen !== null, () => (form.visibleGroups = chosen || [])],
        ].map(([key, checked, pick]) => (
          <label className="checkbox">
            <input type="radio" name="visibleGroups" checked={checked} onchange={pick} /> {t(key)}
          </label>
        ))}
        {chosen !== null && (
          <div className="AdvancedPages-groupPills">
            {groups.map((group) => {
              const id = Number(group.id());
              const picked = chosen.includes(id);

              return (
                <button
                  type="button"
                  className={classList('AdvancedPages-pill', { 'is-picked': picked })}
                  aria-pressed={picked ? 'true' : 'false'}
                  onclick={() => (form.visibleGroups = picked ? chosen.filter((other) => other !== id) : [...chosen, id])}
                >
                  {group.icon() && <i className={group.icon()} aria-hidden="true" />} {group.namePlural()}
                </button>
              );
            })}
          </div>
        )}
        <p className="helpText">
          {chosen !== null && !chosen.length ? <strong role="alert">{t('visible_selected_empty')}</strong> : t('visible_groups_help')}
        </p>
      </fieldset>
    );
  }
}
