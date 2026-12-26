import app from 'flarum/common/app';
import Button from 'flarum/common/components/Button';
import Component from 'flarum/common/Component';
import LoadingIndicator from 'flarum/common/components/LoadingIndicator';
import humanTime from 'flarum/common/helpers/humanTime';

const t = (key, params) => app.translator.trans('tryhackx-advanced-pages.admin.edit_page.' + key, params);

export default class RevisionsField extends Component {
  oninit(vnode) {
    super.oninit(vnode);
    this.rows = null;
    this.failed = false;
    this.request().then((response) => (this.rows = response ? response.data : []));
  }

  request(path = '') {
    return app
      .request({ method: 'GET', url: app.forum.attribute('apiUrl') + '/advanced-pages/' + this.attrs.pageId + '/revisions' + path })
      .catch(() => {
        this.failed = true;
      })
      .finally(() => m.redraw());
  }

  view() {
    if (!this.rows) return <LoadingIndicator />;

    return (
      <div className="Form-group AdvancedPages-revisions">
        <p className="helpText">{t('history_help')}</p>
        {this.rows.length ? (
          <ul>
            {this.rows.map((row) => (
              <li key={row.id}>
                <span className="AdvancedPages-revisionTitle">{row.title}</span>
                <span className="helpText">
                  {row.createdAt && humanTime(row.createdAt)} {row.user} · {t('characters', { count: row.size })}
                </span>
                <Button className="Button" loading={this.chosen === row.id} onclick={() => this.choose(row)}>
                  {t('use_version')}
                </Button>
              </li>
            ))}
          </ul>
        ) : (
          <p>{t(this.failed ? 'history_failed' : 'history_empty')}</p>
        )}
      </div>
    );
  }

  choose(row) {
    this.chosen = row.id;
    this.request('/' + row.id).then((version) => {
      this.chosen = null;
      if (version) this.attrs.onchoose(version);
    });
  }
}
