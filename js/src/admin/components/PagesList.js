import app from 'flarum/admin/app';
import Button from 'flarum/common/components/Button';
import Component from 'flarum/common/Component';
import Icon from 'flarum/common/components/Icon';
import LoadingIndicator from 'flarum/common/components/LoadingIndicator';
import Select from 'flarum/common/components/Select';
import classList from 'flarum/common/utils/classList';
import loadPages from '../../common/editor/loadPages';
import openEditor from '../../common/editor/openEditor';

const FIELDS = 'title,slug,icon,contentType,isPublished,isHidden,isRestricted,visibleGroups,parentId,position,viewCount,recentViews';
const PER_PAGE = 'advancedPages.perPage';
const SIZES = [10, 20, 30, 50, 100];
const EDGE = 0.3;
const SHOWN_AS_MOVED = 700;

const TYPES = {
  html: ['fas fa-code', 'HTML'],
  bbcode: ['fas fa-font', 'BBCode'],
  markdown: ['fab fa-markdown', 'Markdown'],
  php: ['fab fa-php', 'PHP'],
  text: ['fas fa-align-left'],
  redirect: ['fas fa-external-link-alt'],
};

const trans = (key, params, plain) => app.translator.trans('tryhackx-advanced-pages.admin.' + key, params, plain);
const t = (key, params, plain) => trans('pages.' + key, params, plain);

export default class PagesList extends Component {
  oninit(vnode) {
    super.oninit(vnode);

    this.pages = null;
    this.failed = false;
    this.filter = '';
    this.place = 1;
    this.perPage = Number(localStorage.getItem(PER_PAGE)) || 30;
    this.dragged = null;
    this.target = null;
    this.moved = null;
    this.load();
  }

  load() {
    return loadPages(FIELDS)
      .then((pages) => {
        this.pages = pages;
        this.failed = false;
      })
      .catch(() => (this.failed = true))
      .finally(() => m.redraw());
  }

  edit(id = null) {
    openEditor(id, () => this.load());
  }

  level(parentId) {
    return this.pages.filter((page) => page.parentId === parentId).sort((a, b) => a.position - b.position || a.title.localeCompare(b.title));
  }

  rows() {
    const known = new Set(this.pages.map((page) => page.id));
    const rows = [];
    const add = (pages, depth) =>
      pages.forEach((page) => {
        rows.push([page, depth]);
        add(this.level(page.id), depth + 1);
      });

    add(this.level(null), 0);
    add(
      this.pages.filter((page) => page.parentId !== null && !known.has(page.parentId)),
      0
    );

    return rows;
  }

  found() {
    const words = this.filter.trim().toLowerCase();

    return words ? this.rows().filter(([page]) => `${page.title} /p/${page.slug}`.toLowerCase().includes(words)) : this.rows();
  }

  view() {
    if (this.failed) {
      return (
        <div className="AdvancedPages-list">
          <p>{t('failed')}</p>
          <Button className="Button" icon="fas fa-redo" onclick={() => this.load()}>
            {t('retry')}
          </Button>
        </div>
      );
    }

    if (!this.pages) return <LoadingIndicator />;

    const rows = this.found();
    const places = Math.max(1, Math.ceil(rows.length / this.perPage));

    this.place = Math.min(this.place, places);

    return (
      <div className="AdvancedPages-list">
        <div className="AdvancedPages-listTop">
          <Button className="Button Button--primary" icon="fas fa-plus" onclick={() => this.edit()}>
            {t('create_button')}
          </Button>
          <input
            className="FormControl"
            type="search"
            placeholder={t('filter', {}, true)}
            aria-label={t('filter', {}, true)}
            value={this.filter}
            oninput={(e) => {
              this.filter = e.target.value;
              this.place = 1;
            }}
          />
        </div>

        {rows.length ? (
          this.table(rows.slice((this.place - 1) * this.perPage, this.place * this.perPage))
        ) : (
          <p className="AdvancedPages-empty">{t(this.pages.length ? 'nothing_found' : 'empty')}</p>
        )}
        {rows.length > SIZES[0] && this.pagination(rows.length, places)}
      </div>
    );
  }

  table(rows) {
    return (
      <table className="AdvancedPages-table">
        <thead>
          <tr>
            {['title', 'type', 'visibility', 'views', 'actions'].map((column) => (
              <th>{t(column + '_column')}</th>
            ))}
          </tr>
        </thead>
        <tbody>{rows.map(([page, depth]) => this.row(page, depth))}</tbody>
      </table>
    );
  }

  row(page, depth) {
    const { target } = this;
    const [icon, type] = TYPES[page.contentType] || [];

    return (
      <tr
        key={page.id}
        className={classList('AdvancedPages-row', target && target.id === page.id && 'drop-' + target.zone, {
          'is-dragging': this.dragged === page,
          'just-moved': this.moved === page.id,
        })}
        ondragover={(e) => this.dragOver(e, page)}
        ondragleave={(e) => this.dragLeave(e, page)}
        ondrop={(e) => this.drop(e, page)}
      >
        <td className="AdvancedPages-title" style={{ '--depth': this.filter ? 0 : depth }}>
          <Button className="Button Button--text" onclick={() => this.edit(page.id)}>
            {page.icon && <Icon name={page.icon} />}
            <span>{page.title}</span>
          </Button>
          <a href={app.forum.attribute('baseUrl') + '/p/' + page.slug} target="_blank">
            /p/{page.slug}
          </a>
        </td>
        <td className="AdvancedPages-type">
          <Icon name={icon} /> {type || trans('edit_page.type_' + page.contentType)}
        </td>
        <td className="AdvancedPages-visibility">
          {this.visibility(page).map(([state, icon, text]) => (
            <span className={'AdvancedPages-chip AdvancedPages-chip--' + state}>
              <Icon name={icon} /> {text}
            </span>
          ))}
        </td>
        <td className="AdvancedPages-views">
          <strong>{t('views_recent', { count: page.recentViews || 0 })}</strong>
          <small>{t('views_all', { count: page.viewCount || 0 })}</small>
        </td>
        <td className="AdvancedPages-actions">{this.actions(page)}</td>
      </tr>
    );
  }

  visibility(page) {
    const groups = (page.visibleGroups || []).map((id) => app.store.getById('groups', String(id))).filter(Boolean);
    const limits = [
      !page.isPublished && ['draft', 'fas fa-pencil-ruler', t('draft')],
      page.isHidden && ['hidden', 'fas fa-eye-slash', t('hidden')],
      page.isRestricted && ['restricted', 'fas fa-lock', t('restricted')],
      ...groups.map((group) => ['group', group.icon() || 'fas fa-users', group.namePlural()]),
    ].filter(Boolean);

    return limits.length ? limits : [['everyone', 'fas fa-globe', t('everyone')]];
  }

  actions(page) {
    const level = this.level(page.parentId);
    const at = level.indexOf(page);
    const button = (icon, name, action, disabled = false) => (
      <Button
        className="Button Button--icon"
        icon={icon}
        title={t(name, {}, true)}
        aria-label={t(name + '_label', { title: page.title }, true)}
        disabled={disabled}
        onclick={action}
      />
    );

    return [
      button('fas fa-pencil-alt', 'edit_button', () => this.edit(page.id)),
      !this.filter && button('fas fa-arrow-up', 'move_up', () => this.put(page, page.parentId, at - 1), at < 1),
      !this.filter && button('fas fa-arrow-down', 'move_down', () => this.put(page, page.parentId, at + 1), at === level.length - 1),
      !this.filter && (
        <span
          className="AdvancedPages-dragHandle"
          title={t('drag_hint', {}, true)}
          draggable="true"
          ondragstart={(e) => {
            this.dragged = page;
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', page.slug);
            e.dataTransfer.setDragImage(e.target.closest('tr'), 16, 16);
          }}
          ondragend={() => (this.dragged = this.target = null)}
        >
          <Icon name="fas fa-grip-vertical" />
        </span>
      ),
    ];
  }

  pagination(count, places) {
    const step = (icon, name, by) => (
      <Button
        className="Button Button--icon"
        icon={icon}
        aria-label={t(name, {}, true)}
        disabled={this.place + by < 1 || this.place + by > places}
        onclick={() => (this.place += by)}
      />
    );

    return (
      <div className="AdvancedPages-pagination">
        {step('fas fa-chevron-left', 'previous', -1)}
        <span>{t('place', { place: this.place, places, count })}</span>
        {step('fas fa-chevron-right', 'next', 1)}
        <Select
          aria-label={t('per_page', {}, true)}
          value={String(this.perPage)}
          options={Object.fromEntries(SIZES.map((size) => [size, String(size)]))}
          onchange={(size) => {
            this.perPage = Number(size);
            localStorage.setItem(PER_PAGE, size);
          }}
        />
      </div>
    );
  }

  within(page, other) {
    for (let place = page, steps = 0; place && steps <= this.pages.length; steps++) {
      if (place === other) return true;

      const { parentId } = place;
      place = this.pages.find(({ id }) => id === parentId);
    }

    return false;
  }

  dragOver(e, page) {
    if (!this.dragged) return;

    e.preventDefault();

    const { top, height } = e.currentTarget.getBoundingClientRect();
    const at = (e.clientY - top) / height;
    const zone = at < EDGE ? 'before' : at > 1 - EDGE ? 'after' : 'into';
    const target = this.within(page, this.dragged) ? null : { id: page.id, zone };

    if (JSON.stringify(target) === JSON.stringify(this.target)) e.redraw = false;
    else this.target = target;
  }

  dragLeave(e, page) {
    if (this.target && this.target.id === page.id && !e.currentTarget.contains(e.relatedTarget)) this.target = null;
    else e.redraw = false;
  }

  drop(e, page) {
    const { dragged, target } = this;

    e.preventDefault();
    this.dragged = this.target = null;

    if (!dragged || !target) return;
    if (target.zone === 'into') return this.put(dragged, page.id, Infinity);

    const level = this.level(page.parentId).filter((other) => other !== dragged);

    this.put(dragged, page.parentId, level.indexOf(page) + (target.zone === 'after' ? 1 : 0));
  }

  put(page, parentId, index) {
    const level = this.level(parentId).filter((other) => other !== page);

    level.splice(index, 0, page);

    const changed = level.filter((other, position) => {
      const same = other.position === position && other.parentId === parentId;

      Object.assign(other, { position, parentId });

      return !same;
    });

    if (!changed.length) return;

    this.moved = page.id;
    setTimeout(() => {
      this.moved = null;
      m.redraw();
    }, SHOWN_AS_MOVED);

    app
      .request({
        method: 'POST',
        url: app.forum.attribute('apiUrl') + '/advanced-pages-order',
        body: { items: changed.map(({ id, parentId, position }) => ({ id, parentId, position })) },
      })
      .catch(() => this.load());
  }
}
