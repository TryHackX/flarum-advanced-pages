import app from 'flarum/forum/app';
import Component from 'flarum/common/Component';
import Icon from 'flarum/common/components/Icon';
import Link from 'flarum/common/components/Link';
import pageUrl from '../pageUrl';

const t = (key) => app.translator.trans('tryhackx-advanced-pages.forum.page.' + key);

export default class PageNavigation extends Component {
  view() {
    const { children, previous, next } = this.attrs.links;

    if (!children.length && !previous && !next) return null;

    return (
      <nav className="AdvancedPages-navigation" aria-label={t('navigation')}>
        {children.length > 0 && (
          <div className="AdvancedPages-subpages">
            <h2>{t('subpages')}</h2>
            <ul>
              {children.map(({ slug, icon, title }) => (
                <li>
                  <Link href={pageUrl(slug)}>
                    <Icon name={icon || 'far fa-file-alt'} />
                    <span>{title}</span>
                  </Link>
                </li>
              ))}
            </ul>
          </div>
        )}
        {(previous || next) && (
          <div className="AdvancedPages-siblings">
            {this.sibling(previous, 'previous', 'fas fa-arrow-left')}
            {this.sibling(next, 'next', 'fas fa-arrow-right')}
          </div>
        )}
      </nav>
    );
  }

  sibling(page, side, icon) {
    if (!page) return null;

    return (
      <Link className={'AdvancedPages-sibling AdvancedPages-sibling--' + side} href={pageUrl(page.slug)} rel={side === 'next' ? 'next' : 'prev'}>
        <Icon name={icon} />
        <span>
          <small>{t(side)}</small>
          {page.title}
        </span>
      </Link>
    );
  }
}
