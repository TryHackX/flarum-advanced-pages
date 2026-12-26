import Component from 'flarum/common/Component';
import Icon from 'flarum/common/components/Icon';

const id = (tab) => 'advancedPages-tab-' + tab;
const PANEL = 'advancedPages-panel';
const STEPS = { ArrowRight: 1, ArrowLeft: -1 };

export default class EditorTabs extends Component {
  view(vnode) {
    const { tabs, active, onchange } = this.attrs;

    return (
      <div className="Tabs">
        <div className="Tabs-nav" role="tablist" onkeydown={(e) => this.move(e)}>
          {tabs.map(([name, icon, label]) => (
            <button
              type="button"
              id={id(name)}
              className="Button Button--link"
              role="tab"
              active={name === active || undefined}
              aria-selected={name === active ? 'true' : 'false'}
              aria-controls={PANEL}
              tabindex={name === active ? 0 : -1}
              onclick={() => onchange(name)}
            >
              <Icon name={icon} /> {label}
            </button>
          ))}
        </div>
        <hr className="Modal-divider" />
        <div className="Tabs-content" id={PANEL} role="tabpanel" aria-labelledby={id(active)}>
          {vnode.children}
        </div>
      </div>
    );
  }

  move(e) {
    const { tabs, active, onchange } = this.attrs;
    const step = STEPS[e.key] * (document.documentElement.dir === 'rtl' ? -1 : 1);

    if (!step) {
      e.redraw = false;

      return;
    }

    const at = tabs.findIndex(([name]) => name === active);
    const [next] = tabs[(at + step + tabs.length) % tabs.length];

    e.preventDefault();
    onchange(next);
    requestAnimationFrame(() => document.getElementById(id(next)).focus());
  }
}
