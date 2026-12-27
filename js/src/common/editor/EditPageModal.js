import app from 'flarum/common/app';
import Alert from 'flarum/common/components/Alert';
import Button from 'flarum/common/components/Button';
import FormModal from 'flarum/common/components/FormModal';
import Icon from 'flarum/common/components/Icon';
import IconInput from 'flarum/common/components/IconInput';
import LoadingIndicator from 'flarum/common/components/LoadingIndicator';
import humanTime from 'flarum/common/helpers/humanTime';
import ConfirmModal from './ConfirmModal';
import ContentField from './ContentField';
import EditorTabs from './EditorTabs';
import GroupsField from './GroupsField';
import RevisionsField from './RevisionsField';
import loadPages from './loadPages';
import editorRights from './rights';
import { forgetDraft, keepDraft, readDraft } from './drafts';
import { NAMES, readForm, writeForm } from './pageForm';
import { composeSlug, lastSegment, slugify } from '../slug';

const DRAFT_EVERY = 3000;
const TYPE_NAMES = { html: 'HTML', bbcode: 'BBCode', markdown: 'Markdown', php: 'PHP' };

const TABS = {
  content: ['fas fa-pen', ['title', 'icon', 'contentType', 'content', 'newlineMode', 'allowScripts', 'redirectImmediate']],
  place: ['fas fa-sitemap', ['slug', 'parentId', 'oldSlugs', 'showNavigation', 'isPinned', 'pinnedIcon', 'pinnedLabel']],
  who: ['fas fa-users', ['isPublished', 'isHidden', 'isRestricted', 'visibleGroups']],
  share: ['fas fa-share-alt', ['metaDescription', 'ogImage', 'noIndex', 'breadcrumbsCss']],
  history: ['fas fa-history', []],
};

const t = (key, params, plain) => app.translator.trans('tryhackx-advanced-pages.admin.edit_page.' + key, params, plain);
const api = (path) => app.forum.attribute('apiUrl') + '/advanced-pages' + path;

export default class EditPageModal extends FormModal {
  static isDismissibleViaEscKey = false;
  static isDismissibleViaBackdropClick = false;

  oninit(vnode) {
    super.oninit(vnode);

    this.rights = editorRights();
    this.pageId = this.attrs.pageId || null;
    this.pages = [];
    this.tab = 'content';
    this.full = false;
    this.form = null;
    this.savedNow = false;

    if (this.pageId) this.load();
    else this.start(null);

    loadPages('title,slug,parentId').then((pages) => {
      this.pages = pages.sort((a, b) => a.slug.localeCompare(b.slug));
      m.redraw();
    });
  }

  onready() {
    const title = !this.pageId && this.element.querySelector('[name="title"]');

    if (title) title.focus();
  }

  oncreate(vnode) {
    super.oncreate(vnode);

    const listen = (target, type, handler) => {
      target.addEventListener(type, handler);
      this.cleanups.push(() => target.removeEventListener(type, handler));
    };
    const onTop = () => this.attrs.state.modalList.length > 1;

    this.cleanups = [];

    listen(document, 'keydown', (e) => {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's' && !onTop()) {
        e.preventDefault();
        this.save(true);
      }
      if (e.key !== 'Escape' || e.defaultPrevented || onTop() || this.element.querySelector('.Dropdown.open, .IconPicker')) return;

      e.preventDefault();
      document.addEventListener('keyup', () => (this.full ? this.setFull(false) : this.hide()), { once: true });
    });
    listen(document, 'mousedown', (e) => {
      if (!onTop() && e.target.closest('.ModalManager-invisibleBackdrop')) this.hide();
    });
    listen(window, 'beforeunload', (e) => {
      if (!this.changed()) return;

      e.preventDefault();
      e.returnValue = '';
    });

    const timer = setInterval(() => this.changed() && keepDraft(this.pageId, this.form, this.base), DRAFT_EVERY);
    this.cleanups.push(() => clearInterval(timer));
  }

  onremove(vnode) {
    super.onremove(vnode);
    this.cleanups.forEach((clean) => clean());
  }

  load() {
    const fields = [...NAMES, 'updatedAt', 'oldSlugs'].join(',');

    this.form = null;

    return app.request({ method: 'GET', url: api('/' + this.pageId), params: { 'fields[advanced-pages]': fields } }).then(({ data }) => {
      this.start(data.attributes);
      m.redraw();
    });
  }

  start(attributes, form = null) {
    this.form = form || readForm(attributes, this.rights.types[0]);
    this.base = attributes ? attributes.updatedAt : null;
    this.oldSlugs = (attributes && attributes.oldSlugs) || [];
    this.applyBelow = false;
    this.slugTouched = !!attributes;
    this.visibility = this.visibilityOf(this.form);
    this.initial = this.snapshot();

    const draft = readDraft(this.pageId);
    this.draft = draft && JSON.stringify(writeForm({ ...this.form, ...draft.form })) !== JSON.stringify(writeForm(this.form)) ? draft : null;
  }

  snapshot() {
    return JSON.stringify([
      writeForm(this.form, this.rights.manages),
      this.oldSlugs,
      this.applyBelow,
      this.form.visibleGroups && !this.form.visibleGroups.length,
    ]);
  }

  changed() {
    return !!this.form && this.snapshot() !== this.initial;
  }

  visibilityOf({ isPublished, isHidden, isRestricted, visibleGroups }) {
    return JSON.stringify([isPublished, isHidden, isRestricted, visibleGroups]);
  }

  below(id = this.pageId) {
    const children = id ? this.pages.filter((page) => page.parentId === Number(id)) : [];

    return children.flatMap((page) => [page, ...this.below(page.id)]);
  }

  hide() {
    if (!this.changed()) return super.hide();

    app.modal.show(
      ConfirmModal,
      {
        title: t('unsaved_title'),
        message: t('unsaved_message'),
        choices: [
          [t('keep_editing_button'), () => app.modal.close(), 'Button--primary'],
          [
            t('discard_button'),
            () => {
              forgetDraft(this.pageId);
              this.closeAll();
            },
            'Button--danger',
          ],
        ],
      },
      true
    );
  }

  closeAll() {
    this.initial = this.snapshot();
    app.modal.close();
    app.modal.close();
  }

  className() {
    return 'EditPageModal Modal--large';
  }

  title() {
    return t(this.pageId ? 'edit_title' : 'create_title');
  }

  content() {
    if (!this.form) {
      return (
        <div className="Modal-body">
          <LoadingIndicator />
        </div>
      );
    }

    const tabs = Object.keys(TABS)
      .filter((id) => id !== 'history' || this.pageId)
      .map((id) => [id, TABS[id][0], t('tab_' + id)]);

    return [
      <div className="Modal-body">
        {this.draft && this.draftNotice()}
        <EditorTabs tabs={tabs} active={this.tab} onchange={(tab) => (this.tab = tab)}>
          <div className="Form AdvancedPages-tab" hidden={this.tab !== 'content'}>
            {this.contentTab()}
          </div>
          {this.tab !== 'content' && <div className="Form AdvancedPages-tab">{this[this.tab + 'Tab']()}</div>}
        </EditorTabs>
      </div>,
      <div className="AdvancedPages-editorActions">
        <Button type="submit" className="Button Button--primary" loading={this.loading}>
          {t('submit_button')}
        </Button>
        <Button className="Button" disabled={this.loading} onclick={() => this.save(true)} title="Ctrl+S">
          {t('save_stay_button')}
        </Button>
        <span className="AdvancedPages-saved" role="status">
          {this.savedNow && [<Icon name="fas fa-check" />, ' ', t('saved')]}
        </span>
        {this.pageId && this.rights.manages && (
          <Button className="Button Button--danger" icon="far fa-trash-alt" onclick={() => this.askDelete()}>
            {t('delete_button')}
          </Button>
        )}
      </div>,
    ];
  }

  draftNotice() {
    const close = () => (this.draft = null);

    return (
      <Alert
        type="warning"
        dismissible={false}
        className="AdvancedPages-draft"
        controls={[
          <Button
            className="Button Button--link"
            onclick={() => {
              Object.assign(this.form, this.draft.form);
              this.base = this.draft.baseUpdatedAt || this.base;
              close();
            }}
          >
            {t('draft_restore')}
          </Button>,
          <Button
            className="Button Button--link"
            onclick={() => {
              forgetDraft(this.pageId);
              close();
            }}
          >
            {t('discard_button')}
          </Button>,
        ]}
      >
        {t('draft_found', { time: humanTime(new Date(this.draft.at)) })}
      </Alert>
    );
  }

  field(name, input, { label = name, help = null } = {}) {
    const id = 'advancedPages-' + name;

    return (
      <div className="Form-group">
        <label for={id}>{t(label + '_label')}</label>
        {input({ id, name, value: this.form[name] ?? '', oninput: (e) => (this.form[name] = e.target.value) })}
        {help && <p className="helpText">{help === true ? t(label + '_help') : help}</p>}
      </div>
    );
  }

  check(name, { label = name, help = null } = {}) {
    return (
      <div className="Form-group">
        <label className="checkbox">
          <input type="checkbox" name={name} checked={!!this.form[name]} onchange={(e) => (this.form[name] = e.target.checked)} />{' '}
          {t(label + '_label')}
        </label>
        {help && <p className="helpText">{help === true ? t(label + '_help') : help}</p>}
      </div>
    );
  }

  iconField(name, label) {
    return this.field(name, (attrs) => <IconInput {...attrs} maxlength="100" />, { label, help: true });
  }

  contentTab() {
    const { form, rights } = this;
    const closed = rights.phpPages !== 'on';
    const locked = form.contentType === 'php' && closed;
    const redirect = form.contentType === 'redirect';
    const types = rights.types.includes(form.contentType) ? rights.types : [form.contentType, ...rights.types];

    return [
      <div className="AdvancedPages-beside">
        {this.field('title', (attrs) => (
          <input className="FormControl" maxlength="200" {...attrs} oninput={(e) => this.setTitle(e.target.value)} />
        ))}
        {this.field(
          'contentType',
          (attrs) => (
            <select className="FormControl" {...attrs} onchange={(e) => (form.contentType = e.target.value)}>
              {types.map((type) => (
                <option value={type} disabled={type === 'php' && closed && form.contentType !== 'php'}>
                  {type === 'php' && closed ? t('type_php_closed') : TYPE_NAMES[type] || t('type_' + type)}
                </option>
              ))}
            </select>
          ),
          { label: 'content_type' }
        )}
      </div>,
      form.contentType === 'php' && (
        <Alert type="warning" dismissible={false}>
          {t(locked ? 'php_locked' : 'php_warning')}
        </Alert>
      ),
      redirect ? this.redirectFields() : <ContentField form={form} full={this.full} locked={locked} ontogglefull={() => this.setFull(!this.full)} />,
      form.contentType === 'bbcode' &&
        this.field(
          'newlineMode',
          (attrs) => (
            <select className="FormControl" {...attrs} onchange={(e) => (form.newlineMode = e.target.value)}>
              <option value="flarum">{t('newline_flarum')}</option>
              <option value="preserve">{t('newline_preserve')}</option>
            </select>
          ),
          { label: 'newline_mode' }
        ),
      ['html', 'php'].includes(form.contentType) && this.check('allowScripts', { label: 'allow_scripts', help: true }),
      this.iconField('icon', 'icon'),
    ];
  }

  redirectFields() {
    return [
      this.field('content', (attrs) => <input className="FormControl" placeholder="https://example.com/  ·  /tags" {...attrs} />, {
        label: 'redirect_url',
        help: true,
      }),
      this.check('redirectImmediate', { label: 'redirect_immediate', help: t('redirect_immediate_help', { seconds: this.rights.redirectSeconds }) }),
    ];
  }

  placeTab() {
    const { form } = this;
    const forbidden = new Set([Number(this.pageId), ...this.below().map((page) => page.id)]);

    return [
      this.field(
        'parentId',
        (attrs) => (
          <select className="FormControl" {...attrs} onchange={(e) => this.setParent(Number(e.target.value) || null)}>
            <option value="">{t('parent_none')}</option>
            {this.pages
              .filter((page) => !forbidden.has(page.id))
              .map((page) => (
                <option value={page.id}>
                  {page.title} (/p/{page.slug})
                </option>
              ))}
          </select>
        ),
        { label: 'parent', help: true }
      ),
      this.field(
        'slug',
        (attrs) => (
          <input
            className="FormControl"
            maxlength="200"
            spellcheck="false"
            {...attrs}
            oninput={(e) => {
              form.slug = e.target.value;
              this.slugTouched = true;
            }}
          />
        ),
        { help: t(this.pageId ? 'slug_change_help' : 'slug_help') }
      ),
      this.oldSlugs.length > 0 && (
        <div className="Form-group">
          <label>{t('old_slugs_label')}</label>
          <ul className="AdvancedPages-oldSlugs">
            {this.oldSlugs.map((slug) => (
              <li key={slug}>
                <code>/p/{slug}</code>
                <Button
                  className="Button Button--icon Button--link"
                  icon="fas fa-times"
                  aria-label={t('old_slug_remove', { slug }, true)}
                  onclick={() => (this.oldSlugs = this.oldSlugs.filter((other) => other !== slug))}
                />
              </li>
            ))}
          </ul>
        </div>
      ),
      this.check('showNavigation', { label: 'show_navigation', help: true }),
      this.rights.manages && this.check('isPinned', { label: 'pin_to_nav', help: true }),
      this.rights.manages && form.isPinned && this.iconField('pinnedIcon', 'pin_icon'),
      this.rights.manages &&
        form.isPinned &&
        this.field('pinnedLabel', (attrs) => <input className="FormControl" maxlength="100" placeholder={form.title} {...attrs} />, {
          label: 'pin_short_name',
          help: true,
        }),
    ];
  }

  whoTab() {
    const below = this.below().length;
    const moved = this.visibilityOf(this.form) !== this.visibility;

    return [
      this.rights.needsApproval ? <Alert dismissible={false}>{t('needs_approval')}</Alert> : this.check('isPublished', { label: 'is_published' }),
      this.check('isHidden', { label: 'is_hidden' }),
      this.check('isRestricted', { label: 'is_restricted' }),
      <GroupsField form={this.form} />,
      below > 0 && <p className="helpText">{t('visibility_help')}</p>,
      below > 0 && moved && this.rights.manages && (
        <label className="checkbox">
          <input type="checkbox" checked={this.applyBelow} onchange={(e) => (this.applyBelow = e.target.checked)} />{' '}
          {t('apply_below', { count: below })}
        </label>
      ),
    ];
  }

  shareTab() {
    return [
      this.field('metaDescription', (attrs) => <textarea className="FormControl" rows="2" maxlength="500" {...attrs} />, {
        label: 'meta_description',
        help: true,
      }),
      this.field('ogImage', (attrs) => <input className="FormControl" maxlength="500" placeholder="https://example.com/image.jpg" {...attrs} />, {
        label: 'og_image',
        help: true,
      }),
      this.check('noIndex', { label: 'no_index' }),
      this.rights.manages &&
        !this.form.parentId &&
        this.field(
          'breadcrumbsCss',
          (attrs) => (
            <textarea
              className="FormControl AdvancedPages-cssEditor"
              rows="5"
              spellcheck="false"
              placeholder=".AdvancedPages-breadcrumbs { }"
              {...attrs}
            />
          ),
          { label: 'custom_breadcrumbs_css', help: true }
        ),
    ];
  }

  historyTab() {
    return (
      <RevisionsField
        pageId={this.pageId}
        onchoose={(version) => {
          Object.assign(this.form, version);
          this.tab = 'content';
        }}
      />
    );
  }

  setFull(full) {
    this.full = full;
    this.element.classList.toggle('EditPageModal--full', full);
    m.redraw();
  }

  parentSlug() {
    const parent = this.pages.find((page) => page.id === this.form.parentId);

    return parent ? parent.slug : '';
  }

  setTitle(title) {
    this.form.title = title;
    if (!this.slugTouched) this.form.slug = composeSlug(this.parentSlug(), slugify(title));
  }

  setParent(id) {
    const base = this.slugTouched ? lastSegment(this.form.slug) : slugify(this.form.title);

    this.form.parentId = id;
    if (!this.pageId) this.form.slug = composeSlug(this.parentSlug(), base);
  }

  onsubmit(e) {
    e.preventDefault();
    this.save(false);
  }

  save(stay, overwrite = false) {
    if (this.loading || !this.form) return;

    if (this.form.visibleGroups && !this.form.visibleGroups.length) {
      this.tab = 'who';

      return this.setFull(false);
    }

    const attributes = writeForm(this.form, this.rights.manages);

    if (this.pageId)
      Object.assign(attributes, { oldSlugs: this.oldSlugs, applyToDescendants: this.applyBelow, baseUpdatedAt: overwrite ? null : this.base });

    this.loading = true;
    this.alertAttrs = null;

    app
      .request({
        method: this.pageId ? 'PATCH' : 'POST',
        url: api(this.pageId ? '/' + this.pageId : ''),
        body: { data: { type: 'advanced-pages', ...(this.pageId ? { id: String(this.pageId) } : {}), attributes } },
        errorHandler: (error) => this.onfailure(error, stay),
      })
      .then(({ data }) => {
        forgetDraft(this.pageId);
        this.pageId = Number(data.id);
        this.form.contentType = data.attributes.contentType;
        this.start({ ...data.attributes, oldSlugs: data.attributes.oldSlugs || this.oldSlugs }, this.form);

        if (this.attrs.onchange) this.attrs.onchange(data, stay);
        if (!stay) return super.hide();

        this.savedNow = true;
        setTimeout(() => {
          this.savedNow = false;
          m.redraw();
        }, 2500);
      })
      .catch(() => {})
      .finally(() => {
        this.loading = false;
        m.redraw();
      });
  }

  onfailure(error, stay) {
    if (error.status === 409) return this.askConflict(stay);
    if (error.status !== 422) return app.requestErrorDefaultHandler(error);

    const [first] = (error.response && error.response.errors) || [];
    const wrong = ((first && first.source && first.source.pointer) || '').split('/').pop();
    const tab = Object.keys(TABS).find((name) => TABS[name][1].includes(wrong));

    if (tab) this.tab = tab;
    if (wrong !== 'content') this.setFull(false);
    this.onerror(error);
  }

  askConflict(stay) {
    app.modal.show(
      ConfirmModal,
      {
        title: t('conflict_title'),
        message: t('conflict_message'),
        choices: [
          [t('keep_editing_button'), () => app.modal.close(), 'Button--primary'],
          [
            t('conflict_load'),
            () => {
              keepDraft(this.pageId, this.form, this.base);
              app.modal.close();
              this.load();
            },
          ],
          [
            t('conflict_overwrite'),
            () => {
              app.modal.close();
              this.save(stay, true);
            },
            'Button--danger',
          ],
        ],
      },
      true
    );
  }

  askDelete() {
    const below = this.below().length;

    app.modal.show(
      ConfirmModal,
      {
        title: t('delete_title'),
        message: [t('delete_confirmation'), below ? t('delete_children', { count: below }) : null],
        choices: [
          [t('cancel_button'), () => app.modal.close()],
          [
            t('delete_button'),
            () =>
              app
                .request({ method: 'DELETE', url: api('/' + this.pageId) })
                .then(() => {
                  forgetDraft(this.pageId);
                  this.closeAll();
                  if (this.attrs.onchange) this.attrs.onchange(null, false);
                })
                .catch(() => {}),
            'Button--danger',
          ],
        ],
      },
      true
    );
  }
}
