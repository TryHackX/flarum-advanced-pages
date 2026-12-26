import Button from 'flarum/common/components/Button';
import Modal from 'flarum/common/components/Modal';

export default class ConfirmModal extends Modal {
  className() {
    return 'AdvancedPages-confirmModal Modal--small';
  }

  title() {
    return this.attrs.title;
  }

  content() {
    return (
      <div className="Modal-body">
        {[].concat(this.attrs.message).map((line) => (
          <p>{line}</p>
        ))}
        <div className="AdvancedPages-confirmActions">
          {this.attrs.choices.map(([label, action, className]) => (
            <Button className={'Button ' + (className || '')} onclick={action}>
              {label}
            </Button>
          ))}
        </div>
      </div>
    );
  }
}
