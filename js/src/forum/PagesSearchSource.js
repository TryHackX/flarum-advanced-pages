import app from 'flarum/forum/app';
import Icon from 'flarum/common/components/Icon';
import Link from 'flarum/common/components/Link';
import highlight from 'flarum/common/helpers/highlight';
import pageUrl from './pageUrl';

const key = (query) => query.toLowerCase();

export default class PagesSearchSource {
  resource = 'advanced-pages';
  results = new Map();

  title() {
    return app.translator.trans('tryhackx-advanced-pages.forum.search.title', {}, true);
  }

  isCached(query) {
    return this.results.has(key(query));
  }

  async search(query, limit) {
    this.results.set(key(query), []);

    const { data } = await app.request({ method: 'GET', url: app.forum.attribute('apiUrl') + '/advanced-pages-search', params: { q: query, limit } });

    this.results.set(key(query), data);
    m.redraw();
  }

  view(query) {
    return (this.results.get(key(query)) || []).map((page) => (
      <li className="AdvancedPages-searchResult" data-index={this.resource + page.slug} data-id={page.slug}>
        <Link href={pageUrl(page.slug)}>
          <Icon name={page.icon || 'far fa-file-alt'} />
          <span>
            <strong>{highlight(page.title, query)}</strong>
            {page.excerpt && <span className="AdvancedPages-searchExcerpt">{highlight(page.excerpt, query)}</span>}
          </span>
        </Link>
      </li>
    ));
  }

  customGrouping() {
    return false;
  }

  fullPage() {
    return null;
  }

  gotoItem(slug) {
    return pageUrl(slug);
  }
}
