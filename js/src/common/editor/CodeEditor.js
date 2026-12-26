import Component from 'flarum/common/Component';
import { basicSetup } from 'codemirror';
import { indentWithTab } from '@codemirror/commands';
import { html } from '@codemirror/lang-html';
import { php } from '@codemirror/lang-php';
import { Compartment, EditorState } from '@codemirror/state';
import { EditorView, keymap } from '@codemirror/view';
import { oneDark } from '@codemirror/theme-one-dark';

export default class CodeEditor extends Component {
  view() {
    return <div className="AdvancedPages-codeEditor" />;
  }

  oncreate(vnode) {
    super.oncreate(vnode);

    this.changing = new Compartment();
    this.editor = new EditorView({
      parent: vnode.dom,
      state: EditorState.create({
        doc: this.attrs.value,
        extensions: [
          basicSetup,
          keymap.of([indentWithTab]),
          this.changing.of(this.current()),
          oneDark,
          EditorView.lineWrapping,
          EditorView.contentAttributes.of({ 'aria-label': this.attrs.label || '' }),
          EditorView.updateListener.of((update) => update.docChanged && !this.quiet && this.attrs.oninput(update.state.doc.toString())),
        ],
      }),
    });
  }

  onupdate(vnode) {
    super.onupdate(vnode);

    if (this.shown !== this.fingerprint()) this.editor.dispatch({ effects: this.changing.reconfigure(this.current()) });

    const text = this.editor.state.doc.toString();

    if (text !== this.attrs.value) {
      this.quiet = true;
      this.editor.dispatch({ changes: { from: 0, to: text.length, insert: this.attrs.value } });
      this.quiet = false;
    }
  }

  onremove(vnode) {
    super.onremove(vnode);
    this.editor.destroy();
  }

  fingerprint() {
    return this.attrs.language + !!this.attrs.readonly;
  }

  current() {
    this.shown = this.fingerprint();

    return [this.attrs.language === 'php' ? php() : html(), EditorState.readOnly.of(!!this.attrs.readonly)];
  }
}
