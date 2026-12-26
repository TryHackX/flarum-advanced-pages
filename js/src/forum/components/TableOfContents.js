import app from 'flarum/forum/app';
import Component from 'flarum/common/Component';
import Icon from 'flarum/common/components/Icon';

export default class TableOfContents extends Component {
  view() {
    const { headings } = this.attrs;

    return (
      <details className="AdvancedPages-toc" open={window.matchMedia('(min-width: 768px)').matches}>
        <summary>
          <Icon name="fas fa-list-ul" /> {app.translator.trans('tryhackx-advanced-pages.forum.page.contents')}
          <span className="AdvancedPages-tocCount">{headings.length}</span>
        </summary>
        <ol>
          {headings.map(({ id, text, depth }) => (
            <li className={'AdvancedPages-tocItem AdvancedPages-tocItem--' + depth}>
              <a href={'#' + id}>{text}</a>
            </li>
          ))}
        </ol>
      </details>
    );
  }

  onbeforeupdate(vnode, old) {
    super.onbeforeupdate(vnode, old);

    return vnode.attrs.headings !== old.attrs.headings;
  }
}
