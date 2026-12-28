import app from 'flarum/common/app';
import Component from 'flarum/common/Component';
import LoadingIndicator from 'flarum/common/components/LoadingIndicator';
import editorRights from './rights';

const DELAY = 700;
const t = (key) => app.translator.trans('tryhackx-advanced-pages.admin.edit_page.' + key);

export default class PreviewFrame extends Component {
  oninit(vnode) {
    super.oninit(vnode);
    this.html = null;
    this.failed = false;
    this.wanted = null;
    this.refresh();
  }

  onbeforeupdate(vnode) {
    super.onbeforeupdate(vnode);
    if (this.wanted !== this.fingerprint()) this.refresh(DELAY);
  }

  onremove(vnode) {
    super.onremove(vnode);
    clearTimeout(this.timer);
    this.wanted = null;
  }

  fingerprint() {
    const { content, contentType, newlineMode } = this.attrs.form;

    return JSON.stringify([contentType, newlineMode, content]);
  }

  refresh(delay = 0) {
    const { content, contentType, newlineMode } = this.attrs.form;
    const wanted = (this.wanted = this.fingerprint());

    clearTimeout(this.timer);

    if (contentType === 'html') {
      this.html = '<div class="AdvancedPages-htmlContent">' + content + '</div>';

      return;
    }

    this.timer = setTimeout(() => {
      app
        .request({
          method: 'POST',
          url: app.forum.attribute('apiUrl') + '/advanced-pages-preview',
          body: { content, contentType, newlineMode },
          errorHandler: () => {},
        })
        .then(({ html }) => [html, false])
        .catch(() => [this.html, true])
        .then(([html, failed]) => {
          if (wanted !== this.wanted) return;

          this.html = html;
          this.failed = failed;
          m.redraw();
        });
    }, delay);
  }

  document() {
    const root = document.documentElement;
    const css = editorRights().forumCss || [...document.styleSheets].map((sheet) => sheet.href).find((href) => /\/forum.*\.css/.test(href || ''));
    const sheets = [css && new URL(css, location.href), document.querySelector('link[as="style"][rel="stylesheet"]')?.href].filter(Boolean);
    const attributes = ['data-theme', 'dir', 'lang'].map((name) => (root.hasAttribute(name) ? ` ${name}="${root.getAttribute(name)}"` : '')).join('');

    return (
      `<!doctype html><html${attributes}><head><meta charset="utf-8"><base target="_blank">` +
      sheets.map((sheet) => `<link rel="stylesheet" href="${sheet}">`).join('') +
      '<style>body{margin:0;padding:15px;background:var(--body-bg);min-height:0}</style></head>' +
      `<body><div class="AdvancedPages-content">${this.html}</div></body></html>`
    );
  }

  view() {
    return (
      <div className="AdvancedPages-preview">
        {this.html === null && !this.failed ? <LoadingIndicator /> : <iframe sandbox="allow-same-origin" srcdoc={this.document()} title={t('preview')} />}
        {this.failed && <p className="AdvancedPages-previewNote">{t('preview_failed')}</p>}
        {this.attrs.form.contentType === 'html' && <p className="AdvancedPages-previewNote helpText">{t('preview_inert')}</p>}
      </div>
    );
  }
}
