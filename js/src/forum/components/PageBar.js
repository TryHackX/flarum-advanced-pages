import app from 'flarum/forum/app';
import Button from 'flarum/common/components/Button';
import Component from 'flarum/common/Component';
import Icon from 'flarum/common/components/Icon';
import classList from 'flarum/common/utils/classList';

const t = (key, params) => app.translator.trans('tryhackx-advanced-pages.forum.bar.' + key, params);

export default class PageBar extends Component {
  view() {
    const { page, onedit } = this.attrs;
    const limits = this.limits(page);

    return (
      <div className={classList('AdvancedPages-bar', { 'AdvancedPages-bar--limited': limits.length })}>
        <ul>
          {(limits.length ? limits : [['fas fa-globe', t('everyone')]]).map(([icon, text]) => (
            <li>
              <Icon name={icon} /> {text}
            </li>
          ))}
        </ul>
        <Button className="Button" icon="fas fa-pen" onclick={onedit}>
          {t('edit')}
        </Button>
      </div>
    );
  }

  limits(page) {
    const groups = (page.visibleGroups() || []).map((id) => app.store.getById('groups', String(id))).filter(Boolean);

    return [
      !page.isPublished() && ['fas fa-pencil-ruler', t('draft')],
      page.isHidden() && ['fas fa-eye-slash', t('hidden')],
      page.isRestricted() && ['fas fa-lock', t('restricted')],
      groups.length > 0 && ['fas fa-users', t('groups', { groups: groups.map((group) => group.namePlural()).join(', ') })],
    ].filter(Boolean);
  }
}
