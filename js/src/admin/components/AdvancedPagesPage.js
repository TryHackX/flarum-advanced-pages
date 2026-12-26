import app from 'flarum/admin/app';
import ExtensionPage from 'flarum/admin/components/ExtensionPage';
import PagesList from './PagesList';

export default class AdvancedPagesPage extends ExtensionPage {
  pageTabItems() {
    const items = super.pageTabItems();

    items.add('pages', { id: 'pages', icon: 'far fa-file-alt', label: app.translator.trans('tryhackx-advanced-pages.admin.tabs.pages') }, 1000);

    return items;
  }

  pageTabContent(tab, vnode) {
    return tab === 'pages' ? <PagesList /> : super.pageTabContent(tab, vnode);
  }
}
