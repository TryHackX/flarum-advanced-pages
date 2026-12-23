import app from 'flarum/admin/app';
import FormModal from 'flarum/common/components/FormModal';
import Button from 'flarum/common/components/Button';
import Stream from 'flarum/common/utils/Stream';
import ItemList from 'flarum/common/utils/ItemList';
import Form from 'flarum/common/components/Form';
import Icon from 'flarum/common/components/Icon';
import { marked } from 'marked';
import hljs from '../../common/hljs';

import CodeEditor from './CodeEditor';
import EditorToolbar from './EditorToolbar';
import ConfirmModal from './ConfirmModal';
import sanitizePreview from '../utils/sanitizePreview';

function slugify(text) {
  return text
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '');
}

export default class EditPageModal extends FormModal {
  oninit(vnode) {
    super.oninit(vnode);

    this.page = this.attrs.model || app.store.createRecord('advanced-pages');

    this.pageTitle = Stream(this.page.title() || '');
    this.pageSlug = Stream(this.page.slug() || '');
    this.pageIcon = Stream(this.page.icon() || '');
    this.pageContent = Stream(this.page.content() || '');
    this.pageContentType = Stream(this.page.contentType() || 'html');
    this.pageIsPublished = Stream(this.page.isPublished() !== undefined ? this.page.isPublished() : false);
    this.pageIsHidden = Stream(this.page.isHidden() !== undefined ? this.page.isHidden() : false);
    this.pageIsRestricted = Stream(this.page.isRestricted() !== undefined ? this.page.isRestricted() : false);
    this.pageMetaDescription = Stream(this.page.metaDescription() || '');
    this.pageVisibleGroups = Stream(this.page.visibleGroups() || []);
    this.pageNewlineMode = Stream(this.page.newlineMode() || 'flarum');
    this.pageAllowScripts = Stream(this.page.allowScripts() !== undefined ? this.page.allowScripts() : false);
    this.pageParentId = Stream(this.page.parentId() || null);
    this.pageBreadcrumbsCss = Stream(this.page.breadcrumbsCss() || '');
    this.customBreadcrumbsCss = Stream(!!this.page.breadcrumbsCss());
    this.pageIsPinned = Stream(this.page.isPinned() !== undefined ? this.page.isPinned() : false);
    this.pagePinnedIcon = Stream(this.page.pinnedIcon() || '');
    this.pagePinnedLabel = Stream(this.page.pinnedLabel() || '');
    this.pageRedirectImmediate = Stream(this.page.redirectImmediate() !== undefined ? this.page.redirectImmediate() : true);

    this.showPreview = false;
    this.saved = false;

    this.initialData = this.snapshot();
  }

  snapshot() {
    return JSON.stringify({
      title: this.pageTitle(),
      content: this.pageContent(),
      slug: this.pageSlug(),
      icon: this.pageIcon(),
      contentType: this.pageContentType(),
      isPublished: this.pageIsPublished(),
      isHidden: this.pageIsHidden(),
      isRestricted: this.pageIsRestricted(),
      allowScripts: this.pageAllowScripts(),
      metaDescription: this.pageMetaDescription(),
      newlineMode: this.pageNewlineMode(),
      parentId: this.pageParentId(),
      breadcrumbsCss: this.customBreadcrumbsCss() ? this.pageBreadcrumbsCss() : '',
      isPinned: this.pageIsPinned(),
      pinnedIcon: this.pagePinnedIcon(),
      pinnedLabel: this.pagePinnedLabel(),
      redirectImmediate: this.pageRedirectImmediate(),
    });
  }

  iconName() {
    return this.pageIcon().trim();
  }

  hasUnsavedChanges() {
    return this.snapshot() !== this.initialData;
  }

  hide() {
    if (!this.saved && this.hasUnsavedChanges()) {
      this.showConfirmOverlay(
        app.translator.trans('tryhackx-advanced-pages.admin.edit_page.unsaved_title'),
        app.translator.trans('tryhackx-advanced-pages.admin.edit_page.unsaved_message'),
        app.translator.trans('tryhackx-advanced-pages.admin.edit_page.discard_button'),
        app.translator.trans('tryhackx-advanced-pages.admin.edit_page.keep_editing_button'),
        () => {
          this.saved = true;
          super.hide();
        }
      );
      return;
    }
    super.hide();
  }

  showConfirmOverlay(title, message, confirmText, cancelText, onconfirm) {
    if (this._confirmEl) return;
    this._confirmEl = document.createElement('div');
    document.body.appendChild(this._confirmEl);

    const close = () => {
      if (this._confirmEl) {
        m.render(this._confirmEl, null);
        this._confirmEl.remove();
        this._confirmEl = null;
      }
    };

    m.render(this._confirmEl, m('.AdvancedPages-confirmOverlay', {
      onclick: (e) => { if (e.target === e.currentTarget) close(); },
    }, [
      m('.AdvancedPages-confirmBox', [
        m('h3', title),
        m('p', message),
        m('.AdvancedPages-confirmActions', [
          m('button.Button', { onclick: close }, cancelText),
          m('button.Button.Button--danger', {
            onclick: () => { close(); onconfirm(); },
          }, confirmText),
        ]),
      ]),
    ]));
  }

  static isDismissibleViaEscKey = false;
  static isDismissibleViaBackdropClick = false;

  oncreate(vnode) {
    super.oncreate(vnode);

    this._escHandler = (e) => {
      if (e.key === 'Escape') {
        e.preventDefault();
        e.stopPropagation();
        if (this._confirmEl) return;
        this.hide();
      }
    };
    document.addEventListener('keydown', this._escHandler);

    this._backdropHandler = (e) => {
      if (this._confirmEl) return;
      const modalContent = document.querySelector('.EditPageModal .Modal-content');
      if (modalContent && !modalContent.contains(e.target)) {
        this.hide();
      }
    };
    setTimeout(() => {
      document.addEventListener('mousedown', this._backdropHandler);
    }, 100);
  }

  onremove(vnode) {
    super.onremove(vnode);
    if (this._escHandler) document.removeEventListener('keydown', this._escHandler);
    if (this._backdropHandler) document.removeEventListener('mousedown', this._backdropHandler);
    if (this._confirmEl) {
      this._confirmEl.remove();
      this._confirmEl = null;
    }
  }

  className() {
    return 'EditPageModal Modal--large';
  }

  title() {
    return this.page.exists
      ? app.translator.trans('tryhackx-advanced-pages.admin.edit_page.edit_title')
      : app.translator.trans('tryhackx-advanced-pages.admin.edit_page.create_title');
  }

  content() {
    return (
      <div className="Modal-body">
        <Form>{this.fields().toArray()}</Form>
      </div>
    );
  }

  fields() {
    const items = new ItemList();
    const contentType = this.pageContentType();

    items.add(
      'title',
      <div className="Form-group">
        <label>{app.translator.trans('tryhackx-advanced-pages.admin.edit_page.title_label')}</label>
        <input
          className="FormControl"
          value={this.pageTitle()}
          oninput={(e) => {
            this.pageTitle(e.target.value);
            if (!this.page.exists) {
              this.pageSlug(this.composeSlug(slugify(e.target.value)));
            }
          }}
        />
      </div>,
      100
    );

    items.add(
      'icon',
      <div className="Form-group">
        <label>{app.translator.trans('tryhackx-advanced-pages.admin.edit_page.icon_label')}</label>
        <div className="AdvancedPages-iconField">
          <span className="AdvancedPages-iconPreview">{this.iconName() && <Icon name={this.iconName()} />}</span>
          <input
            className="FormControl"
            maxlength="100"
            placeholder="fas fa-book"
            value={this.pageIcon()}
            oninput={(e) => this.pageIcon(e.target.value)}
          />
        </div>
        <p className="helpText">{app.translator.trans('tryhackx-advanced-pages.admin.edit_page.icon_help')}</p>
      </div>,
      95
    );

    items.add(
      'slug',
      <div className="Form-group">
        <label>{app.translator.trans('tryhackx-advanced-pages.admin.edit_page.slug_label')}</label>
        <input
          className="FormControl"
          value={this.pageSlug()}
          oninput={(e) => this.pageSlug(e.target.value)}
        />
      </div>,
      90
    );

    items.add(
      'parent',
      <div className="Form-group">
        <label>{app.translator.trans('tryhackx-advanced-pages.admin.edit_page.parent_label')}</label>
        <select
          className="FormControl"
          value={this.pageParentId() || ''}
          onchange={(e) => this.onParentChange(e.target.value)}
        >
          <option value="">{app.translator.trans('tryhackx-advanced-pages.admin.edit_page.parent_none')}</option>
          {this.parentOptions().map((p) => (
            // No key: this <option> list shares a parent with the unkeyed "none"
            // option above, and Mithril forbids mixing keyed and unkeyed siblings.
            <option value={p.id()}>
              {p.title()} (/p/{p.slug()})
            </option>
          ))}
        </select>
        <p className="helpText">{app.translator.trans('tryhackx-advanced-pages.admin.edit_page.parent_help')}</p>
      </div>,
      85
    );

    // Per-tree breadcrumb CSS — only meaningful on a root page (no parent), since
    // it applies to the whole tree below it.
    if (!this.pageParentId()) {
      items.add(
        'breadcrumbsCss',
        <div className="Form-group">
          <label className="checkbox">
            <input
              type="checkbox"
              checked={this.customBreadcrumbsCss()}
              onchange={(e) => this.customBreadcrumbsCss(e.target.checked)}
            />
            {app.translator.trans('tryhackx-advanced-pages.admin.edit_page.custom_breadcrumbs_css_label')}
          </label>
          <p className="helpText">{app.translator.trans('tryhackx-advanced-pages.admin.edit_page.custom_breadcrumbs_css_help')}</p>
          {this.customBreadcrumbsCss() && (
            <textarea
              className="FormControl AdvancedPages-cssEditor"
              rows="6"
              spellcheck="false"
              placeholder={'.AdvancedPages-breadcrumbs {\n  /* your styles, or display: none to hide */\n}'}
              value={this.pageBreadcrumbsCss()}
              oninput={(e) => this.pageBreadcrumbsCss(e.target.value)}
            />
          )}
        </div>,
        84
      );
    }

    items.add(
      'contentType',
      <div className="Form-group">
        <label>{app.translator.trans('tryhackx-advanced-pages.admin.edit_page.content_type_label')}</label>
        <select
          className="FormControl"
          value={contentType}
          onchange={(e) => {
            this.pageContentType(e.target.value);
            this.showPreview = false;
          }}
        >
          <option value="html">HTML</option>
          <option value="bbcode">BBCode</option>
          <option value="markdown">Markdown</option>
          <option value="text">{app.translator.trans('tryhackx-advanced-pages.admin.edit_page.type_text')}</option>
          <option value="php">PHP</option>
          <option value="redirect">{app.translator.trans('tryhackx-advanced-pages.admin.edit_page.type_redirect')}</option>
        </select>
      </div>,
      80
    );

    if (contentType === 'php') {
      items.add(
        'phpWarning',
        <div className="Form-group">
          <div className="Alert Alert--warning">
            {app.translator.trans('tryhackx-advanced-pages.admin.edit_page.php_warning')}
          </div>
        </div>,
        75
      );
    }

    if (contentType === 'html' || contentType === 'php') {
      items.add(
        'allowScripts',
        <div className="Form-group">
          <label className="checkbox">
            <input
              type="checkbox"
              checked={this.pageAllowScripts()}
              onchange={(e) => this.pageAllowScripts(e.target.checked)}
            />
            {app.translator.trans('tryhackx-advanced-pages.admin.edit_page.allow_scripts_label')}
          </label>
          <p className="helpText">{app.translator.trans('tryhackx-advanced-pages.admin.edit_page.allow_scripts_help')}</p>
        </div>,
        74
      );
    }

    if (contentType === 'bbcode') {
      items.add(
        'newlineMode',
        <div className="Form-group">
          <label>{app.translator.trans('tryhackx-advanced-pages.admin.edit_page.newline_mode_label')}</label>
          <select
            className="FormControl"
            value={this.pageNewlineMode()}
            onchange={(e) => this.pageNewlineMode(e.target.value)}
          >
            <option value="flarum">{app.translator.trans('tryhackx-advanced-pages.admin.edit_page.newline_flarum')}</option>
            <option value="preserve">{app.translator.trans('tryhackx-advanced-pages.admin.edit_page.newline_preserve')}</option>
          </select>
        </div>,
        76
      );
    }

    items.add('pageContent', contentType === 'redirect' ? this.buildRedirectField() : this.buildEditorField(contentType), 70);

    items.add(
      'visibility',
      <div className="Form-group">
        <div className="AdvancedPages-visibilityGroup">
          <label className="checkbox">
            <input type="checkbox" checked={this.pageIsPublished()} onchange={(e) => this.pageIsPublished(e.target.checked)} />
            {app.translator.trans('tryhackx-advanced-pages.admin.edit_page.is_published_label')}
          </label>
          <label className="checkbox">
            <input type="checkbox" checked={this.pageIsHidden()} onchange={(e) => this.pageIsHidden(e.target.checked)} />
            {app.translator.trans('tryhackx-advanced-pages.admin.edit_page.is_hidden_label')}
          </label>
          <label className="checkbox">
            <input type="checkbox" checked={this.pageIsRestricted()} onchange={(e) => this.pageIsRestricted(e.target.checked)} />
            {app.translator.trans('tryhackx-advanced-pages.admin.edit_page.is_restricted_label')}
          </label>
        </div>
      </div>,
      60
    );

    items.add(
      'pin',
      <div className="Form-group">
        <label className="checkbox">
          <input type="checkbox" checked={this.pageIsPinned()} onchange={(e) => this.pageIsPinned(e.target.checked)} />
          {app.translator.trans('tryhackx-advanced-pages.admin.edit_page.pin_to_nav_label')}
        </label>
        <p className="helpText">{app.translator.trans('tryhackx-advanced-pages.admin.edit_page.pin_to_nav_help')}</p>
        {this.pageIsPinned() && (
          <div className="AdvancedPages-pinOptions">
            <div className="Form-group">
              <label>{app.translator.trans('tryhackx-advanced-pages.admin.edit_page.pin_icon_label')}</label>
              <input
                className="FormControl"
                placeholder={this.iconName() || 'fas fa-book'}
                value={this.pagePinnedIcon()}
                oninput={(e) => this.pagePinnedIcon(e.target.value)}
              />
              <p className="helpText">{app.translator.trans('tryhackx-advanced-pages.admin.edit_page.pin_icon_help')}</p>
            </div>
            <div className="Form-group">
              <label>{app.translator.trans('tryhackx-advanced-pages.admin.edit_page.pin_short_name_label')}</label>
              <input
                className="FormControl"
                maxlength="100"
                placeholder={this.pageTitle()}
                value={this.pagePinnedLabel()}
                oninput={(e) => this.pagePinnedLabel(e.target.value)}
              />
              <p className="helpText">{app.translator.trans('tryhackx-advanced-pages.admin.edit_page.pin_short_name_help')}</p>
            </div>
          </div>
        )}
      </div>,
      55
    );

    items.add(
      'visibleGroups',
      <div className="Form-group">
        <label>{app.translator.trans('tryhackx-advanced-pages.admin.edit_page.visible_groups_label')}</label>
        <div className="AdvancedPages-groupCheckboxes">
          {app.store
            .all('groups')
            .filter((group) => group.id() !== '1')
            .map((group) => (
              <label className="checkbox" key={group.id()}>
                <input
                  type="checkbox"
                  checked={this.pageVisibleGroups().length === 0 || this.pageVisibleGroups().includes(Number(group.id()))}
                  onchange={(e) => {
                    let groups = [...this.pageVisibleGroups()];
                    const groupId = Number(group.id());

                    if (groups.length === 0) {
                      const allGroupIds = app.store
                        .all('groups')
                        .filter((g) => g.id() !== '1')
                        .map((g) => Number(g.id()));
                      groups = e.target.checked ? allGroupIds : allGroupIds.filter((id) => id !== groupId);
                    } else {
                      if (e.target.checked) {
                        groups.push(groupId);
                      } else {
                        groups = groups.filter((id) => id !== groupId);
                      }
                    }

                    const allNonAdmin = app.store
                      .all('groups')
                      .filter((g) => g.id() !== '1')
                      .map((g) => Number(g.id()));
                    if (allNonAdmin.every((id) => groups.includes(id))) {
                      groups = [];
                    }

                    this.pageVisibleGroups(groups);
                  }}
                />
                {group.nameSingular()}
              </label>
            ))}
        </div>
        <p className="helpText">{app.translator.trans('tryhackx-advanced-pages.admin.edit_page.visible_groups_help')}</p>
      </div>,
      35
    );

    items.add(
      'metaDescription',
      <div className="Form-group">
        <label>{app.translator.trans('tryhackx-advanced-pages.admin.edit_page.meta_description_label')}</label>
        <textarea
          className="FormControl"
          rows="2"
          value={this.pageMetaDescription()}
          oninput={(e) => this.pageMetaDescription(e.target.value)}
        />
      </div>,
      30
    );

    items.add(
      'submit',
      <div className="Form-group Form-controls">
        <Button type="submit" className="Button Button--primary" loading={this.loading}>
          {app.translator.trans('tryhackx-advanced-pages.admin.edit_page.submit_button')}
        </Button>
        {this.page.exists && (
          <button type="button" className="Button Button--danger" onclick={this.deletePage.bind(this)}>
            {app.translator.trans('tryhackx-advanced-pages.admin.edit_page.delete_button')}
          </button>
        )}
      </div>,
      -10
    );

    return items;
  }

  // Candidate parents: every page except this one and its own descendants
  // (which would create a cycle), sorted by slug so the list reads as a tree.
  parentOptions() {
    const pages = this.attrs.pages || [];
    const selfId = this.page.exists ? Number(this.page.id()) : null;

    return pages
      .filter((p) => {
        if (selfId === null) return true;
        if (Number(p.id()) === selfId) return false;
        return !this.isDescendantOf(p, selfId);
      })
      .sort((a, b) => (a.slug() || '').localeCompare(b.slug() || ''));
  }

  isDescendantOf(page, ancestorId) {
    const pages = this.attrs.pages || [];
    let parentId = page.parentId();
    const seen = {};

    while (parentId) {
      if (Number(parentId) === Number(ancestorId)) return true;
      if (seen[parentId]) break;
      seen[parentId] = true;
      const parent = pages.find((p) => Number(p.id()) === Number(parentId));
      if (!parent) break;
      parentId = parent.parentId();
    }

    return false;
  }

  onParentChange(value) {
    this.pageParentId(value ? Number(value) : null);

    // Convenience: for a new page, re-derive the slug under the chosen parent.
    if (!this.page.exists) {
      const base = this.lastSegment(this.pageSlug()) || slugify(this.pageTitle());
      this.pageSlug(this.composeSlug(base));
    }
  }

  // Prefix a slug segment with the selected parent's full slug, e.g. base
  // "buying" under parent "docs/getting-started" -> "docs/getting-started/buying".
  composeSlug(base) {
    const parentId = this.pageParentId();
    if (!parentId) return base;

    const parent = (this.attrs.pages || []).find((p) => Number(p.id()) === Number(parentId));
    return parent && parent.slug() ? parent.slug() + '/' + base : base;
  }

  lastSegment(slug) {
    const parts = (slug || '').split('/').filter(Boolean);
    return parts[parts.length - 1] || '';
  }

  // A redirect page stores its destination URL in `content`. Type is "text" (not
  // "url") on purpose: we also accept root-relative paths like "/tags", which a
  // native url input would reject. The value is validated server-side on save.
  buildRedirectField() {
    return (
      <div className="Form-group">
        <label>{app.translator.trans('tryhackx-advanced-pages.admin.edit_page.redirect_url_label')}</label>
        <input
          className="FormControl"
          placeholder="https://example.com/  ·  /tags"
          value={this.pageContent()}
          oninput={(e) => this.pageContent(e.target.value)}
        />
        <p className="helpText">{app.translator.trans('tryhackx-advanced-pages.admin.edit_page.redirect_url_help')}</p>

        <label className="checkbox AdvancedPages-redirectImmediate">
          <input
            type="checkbox"
            checked={this.pageRedirectImmediate()}
            onchange={(e) => this.pageRedirectImmediate(e.target.checked)}
          />
          {app.translator.trans('tryhackx-advanced-pages.admin.edit_page.redirect_immediate_label')}
        </label>
        <p className="helpText">{app.translator.trans('tryhackx-advanced-pages.admin.edit_page.redirect_immediate_help')}</p>
      </div>
    );
  }

  buildEditorField(contentType) {
    const useCodeEditor = contentType === 'html' || contentType === 'php';
    const useToolbar = contentType === 'bbcode' || contentType === 'markdown';
    const canPreview = contentType !== 'php';

    return (
      <div className="Form-group">
        <label>{app.translator.trans('tryhackx-advanced-pages.admin.edit_page.content_label')}</label>

        {/* BBCode/Markdown: toolbar with formatting buttons + preview toggle */}
        {useToolbar && (
          <EditorToolbar
            contentType={contentType}
            textareaRef={this.contentTextarea}
            showPreview={this.showPreview}
            onTogglePreview={(show) => { this.showPreview = show; }}
          />
        )}

        {/* HTML/Text: simple preview toggle bar — no formatting buttons, just Raw/Preview */}
        {!useToolbar && canPreview && (
          <div className="AdvancedPages-editorToolbar">
            <div className="AdvancedPages-previewToggle">
              <Button
                className={'Button Button--sm' + (this.showPreview ? '' : ' active')}
                onclick={() => { this.showPreview = false; }}
              >
                {app.translator.trans('tryhackx-advanced-pages.admin.edit_page.raw')}
              </Button>
              <Button
                className={'Button Button--sm' + (this.showPreview ? ' active' : '')}
                onclick={() => { this.showPreview = true; }}
              >
                {app.translator.trans('tryhackx-advanced-pages.admin.edit_page.preview')}
              </Button>
            </div>
          </div>
        )}

        {/* Editor area */}
        {!this.showPreview ? (
          useCodeEditor ? (
            <CodeEditor
              language={contentType}
              value={this.pageContent()}
              onchange={(value) => this.pageContent(value)}
            />
          ) : (
            <textarea
              className="FormControl AdvancedPages-contentEditor"
              rows="15"
              value={this.pageContent()}
              oninput={(e) => this.pageContent(e.target.value)}
              oncreate={(vnode) => { this.contentTextarea = vnode.dom; }}
              onupdate={(vnode) => { this.contentTextarea = vnode.dom; }}
            />
          )
        ) : (
          <div className="AdvancedPages-markdownPreview"
            oncreate={(vnode) => this.highlightPreview(vnode.dom)}
            onupdate={(vnode) => this.highlightPreview(vnode.dom)}
          >
            {m.trust(this.renderPreview(contentType))}
          </div>
        )}
      </div>
    );
  }

  highlightPreview(dom) {
    dom.querySelectorAll('pre code').forEach((block) => {
      block.removeAttribute('data-highlighted');
      hljs.highlightElement(block);
    });
  }

  renderPreview(contentType) {
    const content = this.pageContent() || '';

    switch (contentType) {
      // HTML pages are executable by design (their creation permission is
      // console-only) and run the same way on the forum — preview as-is.
      case 'html':
        return content;
      // BBCode / Markdown / text are rendered safely by Flarum's formatter on the
      // forum; their preview must not be more dangerous than the real page.
      case 'markdown':
        try {
          return sanitizePreview(marked(content, { breaks: true }));
        } catch (e) {
          return '<p>' + content.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</p>';
        }
      case 'bbcode':
        return sanitizePreview(this.renderBbcode(content));
      case 'text':
        return '<div style="white-space:pre-wrap">' + content.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</div>';
      default:
        return sanitizePreview(content);
    }
  }

  renderBbcode(text) {
    let html = text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

    const codeBlocks = [];
    html = html.replace(/\[code\]([\s\S]*?)\[\/code\]/gi, (_, code) => {
      code = code.replace(/^\n/, '').replace(/\n$/, '');
      codeBlocks.push(code);
      return '\x00CODE' + (codeBlocks.length - 1) + '\x00';
    });

    const replacements = [
      [/\[b\]([\s\S]*?)\[\/b\]/gi, '<strong>$1</strong>'],
      [/\[i\]([\s\S]*?)\[\/i\]/gi, '<em>$1</em>'],
      [/\[u\]([\s\S]*?)\[\/u\]/gi, '<u>$1</u>'],
      [/\[s\]([\s\S]*?)\[\/s\]/gi, '<del>$1</del>'],
      [/\[del\]([\s\S]*?)\[\/del\]/gi, '<del>$1</del>'],
      [/\[center\]([\s\S]*?)\[\/center\]/gi, '<div style="text-align:center">$1</div>'],
      [/\[url=(.*?)\]([\s\S]*?)\[\/url\]/gi, '<a href="$1">$2</a>'],
      [/\[url\]([\s\S]*?)\[\/url\]/gi, '<a href="$1">$1</a>'],
      [/\[email\]([\s\S]*?)\[\/email\]/gi, '<a href="mailto:$1">$1</a>'],
      [/\[img\]([\s\S]*?)\[\/img\]/gi, '<img src="$1" style="max-width:100%">'],
      [/\[magnet\]([\s\S]*?)\[\/magnet\]/gi, '<a href="$1">🧲 Magnet Link</a>'],
      [/\[color=(.*?)\]([\s\S]*?)\[\/color\]/gi, '<span style="color:$1">$2</span>'],
      [/\[size=(\d+)\]([\s\S]*?)\[\/size\]/gi, '<span style="font-size:$1px">$2</span>'],
      [/\[quote\]([\s\S]*?)\[\/quote\]/gi, '<blockquote>$1</blockquote>'],
      [/\[quote=(.*?)\]([\s\S]*?)\[\/quote\]/gi, '<blockquote><strong>$1:</strong><br>$2</blockquote>'],
      [/\[spoiler=(.*?)\]([\s\S]*?)\[\/spoiler\]/gi, '<details class="AdvancedPages-spoiler"><summary><span class="AdvancedPages-spoilerIcon"><i class="fas fa-eye"></i></span> <span class="AdvancedPages-spoilerTitle">Spoiler: $1</span></summary><div class="AdvancedPages-spoilerContent">$2</div></details>'],
      [/\[spoiler\]([\s\S]*?)\[\/spoiler\]/gi, '<details class="AdvancedPages-spoiler"><summary><span class="AdvancedPages-spoilerIcon"><i class="fas fa-eye"></i></span> <span class="AdvancedPages-spoilerTitle">Spoiler</span></summary><div class="AdvancedPages-spoilerContent">$1</div></details>'],
      [/\[list=1\]([\s\S]*?)\[\/list\]/gi, (_, items) => '<ol>' + items.replace(/\[\*\]\s*(.*?)(?=\[\*\]|$)/gs, '<li>$1</li>') + '</ol>'],
      [/\[list\]([\s\S]*?)\[\/list\]/gi, (_, items) => '<ul>' + items.replace(/\[\*\]\s*(.*?)(?=\[\*\]|$)/gs, '<li>$1</li>') + '</ul>'],
      [/\[table\]([\s\S]*?)\[\/table\]/gi, '<table style="border-collapse:collapse;width:100%">$1</table>'],
      [/\[tr\]([\s\S]*?)\[\/tr\]/gi, '<tr>$1</tr>'],
      [/\[th\]([\s\S]*?)\[\/th\]/gi, '<th style="border:1px solid var(--control-bg);padding:8px;font-weight:600;background:var(--control-bg)">$1</th>'],
      [/\[td\]([\s\S]*?)\[\/td\]/gi, '<td style="border:1px solid var(--control-bg);padding:8px">$1</td>'],
    ];
    replacements.forEach(([regex, replacement]) => { html = html.replace(regex, replacement); });

    html = html.replace(/<table[^>]*>[\s\S]*?<\/table>/gi, (match) => match.replace(/\n/g, ''));
    html = html.replace(/<[uo]l>[\s\S]*?<\/[uo]l>/gi, (match) => match.replace(/\n/g, ''));
    html = html.replace(/(<(?:blockquote|details|summary|div[^>]*)>)\n/gi, '$1');
    html = html.replace(/\n(<\/(?:blockquote|details|summary|div)>)/gi, '$1');

    const newlineMode = this.pageNewlineMode ? this.pageNewlineMode() : 'flarum';
    if (newlineMode === 'preserve') {
      html = html.replace(/\n/g, '<br>');
    } else {
      html = html.replace(/\n{2,}/g, '<br>');
      html = html.replace(/\n/g, ' ');
    }

    codeBlocks.forEach((code, i) => {
      html = html.replace('\x00CODE' + i + '\x00', '<pre><code>' + code + '</code></pre>');
    });

    html = html.replace(/(<\/(?:pre|blockquote|details|ul|ol|table|div)>)<br>/gi, '$1');

    return html;
  }

  submitData() {
    return {
      title: this.pageTitle(),
      slug: this.pageSlug(),
      icon: this.iconName() || null,
      content: this.pageContent(),
      contentType: this.pageContentType(),
      isPublished: this.pageIsPublished(),
      isHidden: this.pageIsHidden(),
      isRestricted: this.pageIsRestricted(),
      allowScripts: this.pageAllowScripts(),
      metaDescription: this.pageMetaDescription(),
      visibleGroups: this.pageVisibleGroups().length > 0 ? this.pageVisibleGroups() : null,
      newlineMode: this.pageNewlineMode(),
      parentId: this.pageParentId() || null,
      breadcrumbsCss:
        !this.pageParentId() && this.customBreadcrumbsCss() && this.pageBreadcrumbsCss().trim()
          ? this.pageBreadcrumbsCss()
          : null,
      isPinned: this.pageIsPinned(),
      // Only persist icon/label when actually pinned; store null (not "") when blank.
      pinnedIcon: this.pageIsPinned() && this.pagePinnedIcon().trim() ? this.pagePinnedIcon().trim() : null,
      pinnedLabel: this.pageIsPinned() && this.pagePinnedLabel().trim() ? this.pagePinnedLabel().trim() : null,
      redirectImmediate: this.pageRedirectImmediate(),
    };
  }

  onsubmit(e) {
    e.preventDefault();
    this.loading = true;

    this.page.save(this.submitData()).then(
      () => {
        this.saved = true;
        this.hide();
        if (this.attrs.oncreate) this.attrs.oncreate();
        if (this.attrs.onhide) this.attrs.onhide();
        m.redraw();
      },
      (response) => {
        this.loading = false;
        this.handleErrors(response);
        m.redraw();
      }
    );
  }

  deletePage() {
    app.modal.show(ConfirmModal, {
      title: app.translator.trans('tryhackx-advanced-pages.admin.edit_page.delete_title'),
      message: app.translator.trans('tryhackx-advanced-pages.admin.edit_page.delete_confirmation'),
      confirmText: app.translator.trans('tryhackx-advanced-pages.admin.edit_page.delete_button'),
      cancelText: app.translator.trans('tryhackx-advanced-pages.admin.edit_page.cancel_button'),
      onconfirm: () => {
        this.page.delete().then(() => {
          if (this.attrs.oncreate) this.attrs.oncreate();
          if (this.attrs.onhide) this.attrs.onhide();
          m.redraw();
        });
      },
    });
  }

  handleErrors(response) {
    this.alertAttrs = response.alert;
  }
}
