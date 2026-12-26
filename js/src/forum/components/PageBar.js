import app from 'flarum/forum/app';
import Button from 'flarum/common/components/Button';
import Component from 'flarum/common/Component';
import Icon from 'flarum/common/components/Icon';
import Tooltip from 'flarum/common/components/Tooltip';
import classList from 'flarum/common/utils/classList';

const t = (key, params) => app.translator.trans('tryhackx-advanced-pages.forum.bar.' + key, params);

export const barKind = () => app.forum.attribute('advancedPagesEditBar');

export default class PageBar extends Component {
  view() {
    const limits = this.limits(this.attrs.page);

    return barKind() === 'bar' ? this.wide(limits) : this.small(limits);
  }

  wide(limits) {
    return (
      <div className={classList('AdvancedPages-bar', { 'AdvancedPages-bar--limited': limits.length })}>
        <ul>
          {(limits.length ? limits : [['fas fa-globe', t('everyone')]]).map(([icon, text]) => (
            <li>
              <Icon name={icon} /> {text}
            </li>
          ))}
        </ul>
        <Button className="Button" icon="fas fa-pen" onclick={this.attrs.onedit}>
          {t('edit')}
        </Button>
      </div>
    );
  }

  small(limits) {
    return (
      <div className="AdvancedPages-corner">
        {limits.map(([icon, text]) => (
          <Tooltip text={text} position="bottom">
            <span className="AdvancedPages-corner-limit" tabindex="0">
              <Icon name={icon} />
            </span>
          </Tooltip>
        ))}
        <Tooltip text={t('edit')} position="bottom">
          <Button className="Button Button--icon Button--link" icon="fas fa-pen" aria-label={t('edit')} onclick={this.attrs.onedit} />
        </Tooltip>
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
