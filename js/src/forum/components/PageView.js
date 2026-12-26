import app from 'flarum/forum/app';
import Button from 'flarum/common/components/Button';
import Icon from 'flarum/common/components/Icon';
import Link from 'flarum/common/components/Link';
import LoadingIndicator from 'flarum/common/components/LoadingIndicator';
import Page from 'flarum/common/components/Page';
import PageBar, { barKind } from './PageBar';
import PageNavigation from './PageNavigation';
import TableOfContents from './TableOfContents';
import addCodeToolbar from '../addCodeToolbar';
import copyText from '../copyText';
import highlightCode from '../highlightCode';
import openEditor from '../../common/editor/openEditor';
import pageUrl from '../pageUrl';
import runScripts from '../runScripts';
import withHeadings from '../headings';

const HEADINGS_FOR_CONTENTS = 3;
const COPIED = 1500;
const t = (key, params, plain) => app.translator.trans('tryhackx-advanced-pages.forum.page.' + key, params, plain);

export default class PageView extends Page {
  oninit(vnode) {
    super.oninit(vnode);

    this.bodyClass = 'App--advancedPage';
    this.page = null;
    this.failure = null;
    this.removed = false;

    const preloaded = app.preloadedApiDocument();

    if (preloaded) this.show(preloaded);
    else this.load();
  }

  oncreate(vnode) {
    super.oncreate(vnode);
    this.finish();
  }

  onupdate(vnode) {
    super.onupdate(vnode);
    this.finish();
  }

  onremove(vnode) {
    super.onremove(vnode);
    this.removed = true;
    clearInterval(this.countdown);
  }

  load(slug = m.route.param('slug')) {
    this.failure = null;

    app
      .request({
        method: 'GET',
        url: app.forum.attribute('apiUrl') + '/advanced-pages-by-slug/' + encodeURI(slug) + window.location.search,
        errorHandler: () => {},
      })
      .then((payload) => this.removed || this.show(app.store.pushPayload(payload)))
      .catch((error) => {
        if (this.removed) return;

        this.page = null;
        this.failure = error.status === 404 ? 'not_found' : 'error';
        app.setTitle(t(this.failure + '_title', {}, true));
      })
      .finally(() => m.redraw());
  }

  show(page) {
    if (page.contentType() === 'redirect' && page.redirectImmediate() && page.redirectUrl()) {
      window.location.replace(page.redirectUrl());

      return;
    }

    const address = pageUrl(page.slug());

    if (window.location.pathname !== address) {
      window.history.replaceState(window.history.state, '', address + window.location.search + window.location.hash);
    }

    const outline = app.forum.attribute('advancedPagesToc') && ['bbcode', 'markdown'].includes(page.contentType());
    const { html, headings } = outline ? withHeadings(page.contentHtml()) : { html: page.contentHtml(), headings: [] };

    this.html = '<!---->' + html;
    this.headings = headings;
    this.page = page;
    this.unfinished = true;

    app.setTitle(page.title());

    const description = page.metaDescription() && document.querySelector('meta[name="description"]');
    if (description) description.setAttribute('content', page.metaDescription());
  }

  finish() {
    const content = this.unfinished && this.element.querySelector('.AdvancedPages-content');

    if (!content) return;

    this.unfinished = false;
    highlightCode(content);
    addCodeToolbar(content);
    if (this.page.allowScripts()) runScripts(content, () => this.removed);
    this.startCountdown(content);
    this.goToHeading();
  }

  startCountdown(content) {
    clearInterval(this.countdown);

    const target = this.page.contentType() === 'redirect' && this.page.redirectUrl();
    const shown = content.querySelector('.AdvancedPages-redirectSeconds');

    if (!target || !shown) return;

    let seconds = Number(shown.textContent);

    this.countdown = setInterval(() => {
      shown.textContent = String(--seconds);
      if (seconds > 0) return;

      clearInterval(this.countdown);
      window.location.replace(target);
    }, 1000);
  }

  goToHeading() {
    const target = document.getElementById(new URLSearchParams([['id', window.location.hash.slice(1)]]).get('id'));

    if (target && this.element.contains(target)) requestAnimationFrame(() => target.scrollIntoView());
  }

  copyHeading(e) {
    const link = e.target.closest('.AdvancedPages-anchor');

    if (!link) {
      e.redraw = false;

      return;
    }

    copyText(link.href).then(
      () => {
        link.classList.add('is-copied');
        link.firstChild.className = 'fas fa-check';
        setTimeout(() => {
          link.classList.remove('is-copied');
          link.firstChild.className = 'fas fa-link';
        }, COPIED);
      },
      () => {}
    );
  }

  edit() {
    openEditor(Number(this.page.id()), (data) => {
      if (data) this.load(data.attributes.slug);
      else m.route.set(app.route('index'));
    });
  }

  view() {
    return (
      <div className="Page AdvancedPages-page">
        {this.hero()}
        <div className="Page-main">
          <div className="container">{this.failure ? this.failed() : this.page ? this.content() : <LoadingIndicator />}</div>
        </div>
      </div>
    );
  }

  hero() {
    const icon = this.page && this.page.icon();

    return (
      <header className="Hero AdvancedPages-hero">
        <div className="container">
          <div className="containerNarrow">
            <h1 className="Hero-title">
              {icon && [<Icon name={icon} />, ' ']}
              {this.page ? this.page.title() : t(this.failure ? this.failure + '_title' : 'loading')}
            </h1>
          </div>
          {barKind() === 'button' && this.bar()}
        </div>
      </header>
    );
  }

  bar() {
    return this.page && this.page.canEdit() && <PageBar page={this.page} onedit={() => this.edit()} />;
  }

  failed() {
    return (
      <div className="AdvancedPages-notFound">
        <p>{t(this.failure + '_message')}</p>
        {this.failure === 'error' && (
          <Button className="Button Button--primary" icon="fas fa-redo" onclick={() => this.load()}>
            {t('retry')}
          </Button>
        )}
      </div>
    );
  }

  content() {
    const { page } = this;
    const css = page.treeBreadcrumbsCss();
    const links = page.navigation();

    return [
      barKind() === 'bar' && this.bar(),
      css && <style className="AdvancedPages-treeStyle">{css}</style>,
      this.breadcrumbs(),
      this.headings.length >= HEADINGS_FOR_CONTENTS && <TableOfContents headings={this.headings} />,
      <div className="AdvancedPages-content" onclick={this.headings.length ? this.copyHeading : null}>
        {m.trust(this.html)}
      </div>,
      links && <PageNavigation links={links} />,
    ];
  }

  breadcrumbs() {
    const ancestors = this.page.ancestors();

    if (!ancestors.length) return null;

    const separator = (
      <span className="AdvancedPages-breadcrumbSep" aria-hidden="true">
        /
      </span>
    );

    return (
      <nav className="AdvancedPages-breadcrumbs" aria-label={t('breadcrumbs')}>
        {ancestors.map(({ slug, title }) => [
          <Link className="AdvancedPages-breadcrumbLink" href={pageUrl(slug)}>
            {title}
          </Link>,
          separator,
        ])}
        <span className="AdvancedPages-breadcrumbCurrent" aria-current="page">
          {this.page.title()}
        </span>
      </nav>
    );
  }
}
