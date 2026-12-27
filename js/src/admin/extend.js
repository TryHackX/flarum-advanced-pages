import app from 'flarum/admin/app';
import Alert from 'flarum/common/components/Alert';
import Extend from 'flarum/common/extenders';
import LinkButton from 'flarum/common/components/LinkButton';
import AdvancedPagesPage from './components/AdvancedPagesPage';
import CodePermissionDropdown from './components/CodePermissionDropdown';
import commonExtend from '../common/extend';

const PREFIX = 'tryhackx-advanced-pages.';
const README = 'https://github.com/TryHackX/flarum-advanced-pages';

const t = (key, params) => app.translator.trans(PREFIX + 'admin.' + key, params);
const section = (id) => () => ({ id, tab: 'settings', label: t('sections.' + id) });
const setting = (name, section) => () => ({
  type: 'boolean',
  setting: PREFIX + name,
  section,
  label: t('settings.' + name),
  help: t(`settings.${name}_help`),
});
const permission = (icon, label, name) => () => ({ icon, permission: 'advancedPages.' + name, label: t(`permissions.${label}_label`) });
const codePermission = (icon, type) => () => ({
  ...permission(icon, 'create_' + type, 'create.' + type)(),
  setting: () => <CodePermissionDropdown permission={'advancedPages.create.' + type} type={type} />,
});

export default [
  ...commonExtend,

  new Extend.Admin()
    .page(AdvancedPagesPage)
    .tab(() => ({ id: 'settings', icon: 'fas fa-sliders-h', label: t('tabs.settings') }))

    .section(section('readers'), 50)
    .section(section('authors'), 40)
    .section(section('bbcode'), 30)
    .section(section('posts'), 20)

    .setting(setting('toc', 'readers'))
    .setting(setting('search', 'readers'))
    .setting(setting('seo', 'readers'))
    .setting(setting('authors_need_approval', 'authors'))
    .setting(() => ({
      ...setting('edit_bar', 'authors')(),
      type: 'select',
      options: { button: t('settings.edit_bar_button'), bar: t('settings.edit_bar_bar'), off: t('settings.edit_bar_off') },
      default: 'button',
    }))
    .customSetting(
      () => (
        <Alert dismissible={false} type={app.data.advancedPages.phpPages === 'on' ? undefined : 'warning'}>
          {t('php.' + app.data.advancedPages.phpPages, { code: <code>{`'advancedPages' => ['php' => '${app.data.advancedPages.phpPages}']`}</code> })}{' '}
          <a href={README + '#php-pages'} target="_blank" rel="noopener">
            {t('php.more')}
          </a>
        </Alert>
      ),
      -10,
      'authors'
    )
    .setting(setting('bbcode_table', 'bbcode'))
    .setting(setting('bbcode_spoiler', 'bbcode'))
    .setting(setting('bbcode_center', 'bbcode'))
    .setting(setting('replace_forum_spoiler', 'posts'))
    .setting(setting('code_buttons_in_posts', 'posts'))
    .customSetting(
      () => (
        <LinkButton
          className="Button AdvancedPages-support"
          icon="fas fa-heart"
          href={README + '#support-the-project'}
          external={true}
          target="_blank"
        >
          {t('support.button')}
        </LinkButton>
      ),
      -10,
      'posts'
    )

    .permission(permission('fas fa-file-code', 'manage_pages', 'manage'), 'moderate', 70)
    .permission(permission('fas fa-font', 'create_text', 'create.text'), 'start', 67)
    .permission(permission('fas fa-code', 'create_bbcode', 'create.bbcode'), 'start', 66)
    .permission(permission('fab fa-markdown', 'create_markdown', 'create.markdown'), 'start', 65)
    .permission(permission('fas fa-external-link-alt', 'create_redirect', 'create.redirect'), 'start', 64)
    .permission(codePermission('fab fa-html5', 'html'), 'start', 63)
    .permission(codePermission('fab fa-php', 'php'), 'start', 62)
    .permission(permission('fas fa-eye-slash', 'view_spoilers', 'viewSpoilers'), 'view', 90),
];
