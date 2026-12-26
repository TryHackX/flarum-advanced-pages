import app from 'flarum/common/app';
import Button from 'flarum/common/components/Button';
import Component from 'flarum/common/Component';
import EditorToolbar from './EditorToolbar';
import PreviewFrame from './PreviewFrame';

const t = (key, params, plain) => app.translator.trans('tryhackx-advanced-pages.admin.edit_page.' + key, params, plain);
const roomForTwo = window.matchMedia('(min-width: 1100px)');

export default class ContentField extends Component {
  oninit(vnode) {
    super.oninit(vnode);
    this.preview = false;
    this.CodeEditor = null;
  }

  view() {
    const { form, full, locked } = this.attrs;
    const code = ['html', 'php'].includes(form.contentType);
    const canPreview = form.contentType !== 'php';
    const beside = full && canPreview && roomForTwo.matches;
    const showPreview = beside || (canPreview && this.preview);
    const showText = beside || !showPreview;

    return (
      <div className="Form-group AdvancedPages-contentField">
        <div className="AdvancedPages-editorToolbar">
          <label for="advancedPages-content">{t('content_label')}</label>
          {!code && showText && <EditorToolbar type={form.contentType} getTextarea={() => document.getElementById('advancedPages-content')} />}
          <div className="AdvancedPages-editorSwitches">
            {canPreview && !beside && (
              <Button className="Button" icon={this.preview ? 'fas fa-pen' : 'fas fa-eye'} onclick={() => (this.preview = !this.preview)}>
                {t(this.preview ? 'raw' : 'preview')}
              </Button>
            )}
            <Button
              className="Button Button--icon"
              icon={full ? 'fas fa-compress' : 'fas fa-expand'}
              aria-label={t(full ? 'small' : 'full', {}, true)}
              onclick={this.attrs.ontogglefull}
            />
          </div>
        </div>
        <div className={'AdvancedPages-panes' + (beside ? ' AdvancedPages-panes--beside' : '')}>
          {showText && (code ? this.codeEditor(locked) : this.textarea())}
          {showPreview && <PreviewFrame form={form} />}
        </div>
      </div>
    );
  }

  textarea(readonly = false) {
    const { form } = this.attrs;

    return (
      <textarea
        id="advancedPages-content"
        name="content"
        className="FormControl AdvancedPages-contentEditor"
        rows="16"
        readonly={readonly}
        value={form.content}
        oninput={(e) => (form.content = e.target.value)}
      />
    );
  }

  codeEditor(locked) {
    const { form } = this.attrs;

    if (!this.CodeEditor) {
      this.wanted ??= import('./CodeEditor')
        .then((module) => {
          this.CodeEditor = module.default;
          m.redraw();
        })
        .catch(() => {});

      return this.textarea(locked);
    }

    const CodeEditor = this.CodeEditor;

    return (
      <CodeEditor
        language={form.contentType}
        value={form.content}
        readonly={locked}
        label={t('content_label', {}, true)}
        oninput={(value) => {
          form.content = value;
          m.redraw();
        }}
      />
    );
  }
}
