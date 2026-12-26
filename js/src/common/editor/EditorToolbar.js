import app from 'flarum/common/app';
import Button from 'flarum/common/components/Button';
import Component from 'flarum/common/Component';
import Dropdown from 'flarum/common/components/Dropdown';
import editorRights from './rights';

const EMOJI =
  '😀 😃 😄 😁 😂 🤣 😊 😇 🙂 😉 😍 🥰 😘 😜 🤪 😎 🤓 🧐 🤔 🤨 😐 😑 😶 🙄 😏 😣 😥 😢 😭 😤 😡 😱 😰 😓 🤗 👍 👎 👏 🙏 🤝 💪 ✌️ 🤞 👌 👋 ✋ ❤️ 🧡 💛 💚 💙 💜 🖤 💔 💯 ⭐ 🌟 ✨ 🔥 💡 🎉 🎊 🏆 🥇 🎯 🚀 💎 ⚡ ☀️ 🌈 🌍 🎵 🎶 📌 📎 🔗 🔒 🔑 🛠️ ✅ ❌ ⚠️ ❓ ❗ 💬 👀 🔔 📢 🏷️ 📝 📋'.split(
    ' '
  );

const t = (key) => app.translator.trans('tryhackx-advanced-pages.admin.toolbar.' + key, {}, true);

const BUTTONS = {
  bbcode: [
    [
      ['fas fa-heading', 'heading', '[size=20]', '[/size]', 'bbcode'],
      ['fas fa-bold', 'bold', '[b]', '[/b]', 'bbcode'],
      ['fas fa-italic', 'italic', '[i]', '[/i]', 'bbcode'],
      ['fas fa-underline', 'underline', '[u]', '[/u]', 'bbcode'],
      ['fas fa-strikethrough', 'strike', '[s]', '[/s]', 'bbcode'],
    ],
    [
      ['fas fa-quote-left', 'quote', '[quote]', '[/quote]', 'bbcode'],
      ['fas fa-exclamation-triangle', 'spoiler', '[spoiler]', '[/spoiler]', 'spoiler'],
      ['fas fa-code', 'code', '[code]', '[/code]', 'bbcode'],
      ['fas fa-palette', 'color', '[color=#e74c3c]', '[/color]', 'bbcode'],
      ['fas fa-align-center', 'center', '[center]', '[/center]', 'center'],
    ],
    [
      ['fas fa-link', 'link', '[url=https://]', '[/url]', 'bbcode'],
      ['fas fa-image', 'image', '[img]', '[/img]', 'bbcode'],
      ['fas fa-envelope', 'email', '[email]', '[/email]', 'bbcode'],
      ['fas fa-magnet', 'magnet', '[magnet]', '[/magnet]', 'magnet'],
    ],
    [
      ['fas fa-list-ul', 'list', '[list]\n[*] ', '\n[/list]', 'bbcode'],
      ['fas fa-list-ol', 'numbers', '[list=1]\n[*] ', '\n[/list]', 'bbcode'],
      ['fas fa-table', 'table', '[table]\n[tr][th]A[/th][th]B[/th][/tr]\n[tr][td]', '[/td][td]2[/td][/tr]\n[/table]', 'table'],
    ],
  ],
  markdown: [
    [
      ['fas fa-heading', 'heading', '## ', ''],
      ['fas fa-bold', 'bold', '**', '**'],
      ['fas fa-italic', 'italic', '*', '*'],
      ['fas fa-strikethrough', 'strike', '~~', '~~'],
      ['fas fa-underline', 'underline', '[u]', '[/u]', 'bbcode'],
    ],
    [
      ['fas fa-quote-left', 'quote', '> ', ''],
      ['fas fa-exclamation-triangle', 'spoiler', '>!', '!<'],
      ['fas fa-code', 'code', '`', '`'],
      ['fas fa-file-code', 'code_block', '```\n', '\n```'],
    ],
    [
      ['fas fa-link', 'link', '[', '](https://)'],
      ['fas fa-image', 'image', '![', '](https://example.com/image.png)'],
      ['fas fa-magnet', 'magnet', '[magnet]', '[/magnet]', 'magnet'],
    ],
    [
      ['fas fa-list-ul', 'list', '- ', ''],
      ['fas fa-list-ol', 'numbers', '1. ', ''],
      ['fas fa-tasks', 'tasks', '- [ ] ', '', 'tasklists'],
      ['fas fa-table', 'table', '| A | B |\n| --- | --- |\n| ', ' | 2 |', 'pipetables'],
      ['fas fa-minus', 'line', '\n---\n', ''],
    ],
  ],
};

function insert(textarea, before, after = '', placeholder = '') {
  const { selectionStart: start, selectionEnd: end, value } = textarea;
  const inside = value.substring(start, end) || placeholder;

  textarea.focus();

  if (!document.execCommand('insertText', false, before + inside + after)) {
    textarea.setRangeText(before + inside + after, start, end);
    textarea.dispatchEvent(new Event('input', { bubbles: true }));
  }

  textarea.setSelectionRange(start + before.length, start + before.length + inside.length);
}

export default class EditorToolbar extends Component {
  view() {
    const { tools } = editorRights();
    const groups = (BUTTONS[this.attrs.type] || [])
      .map((group) => group.filter(([, , , , needed]) => !needed || tools.includes(needed)))
      .filter((group) => group.length);

    return (
      <div className="AdvancedPages-toolbarButtons" role="toolbar" aria-label={t('label')}>
        {groups.map((group) => (
          <span className="AdvancedPages-toolbarGroup">
            {group.map(([icon, name, before, after]) => (
              <Button
                className="Button Button--icon Button--link"
                icon={icon}
                title={t(name)}
                aria-label={t(name)}
                onclick={() => insert(this.attrs.getTextarea(), before, after, name === 'line' ? '' : t('sample'))}
              />
            ))}
          </span>
        ))}
        {tools.includes('emoji') && (
          <Dropdown
            className="AdvancedPages-emoji"
            buttonClassName="Button Button--icon Button--link"
            menuClassName="AdvancedPages-emojiMenu"
            icon="far fa-smile"
            label=""
            accessibleToggleLabel={t('emoji')}
          >
            {EMOJI.map((sign) => (
              <Button className="AdvancedPages-emojiSign" aria-label={sign} onclick={() => insert(this.attrs.getTextarea(), sign)}>
                {sign}
              </Button>
            ))}
          </Dropdown>
        )}
      </div>
    );
  }
}
