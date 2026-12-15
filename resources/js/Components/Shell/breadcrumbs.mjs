import { accountLinks } from '../Account/accountLinks.mjs';

const adminPages = {
    '/admin/dashboard': 'Dashboard',
    '/admin/analytics': 'Analytics',
    '/admin/approvals': 'Role approvals',
    '/admin/reports': 'Account reports',
    '/admin/users': 'Users',
    '/admin/listings': 'Properties',
    '/admin/vehicles': 'Vehicles',
    '/admin/services': 'Rakets & services',
    '/admin/wanted': 'Feed posts',
    '/admin/tickets': 'Support tickets',
    '/admin/aadiplus': 'Aadi Plus',
    '/admin/pages': 'Page management',
    '/admin/app-feedback': 'App feedback',
};

export function workspaceBreadcrumbs(url, workspace, isProvider = false) {
    const path = url.split('?')[0].replace(/\/+$/, '') || '/';
    if (workspace === 'admin') {
        const root = { label: 'Dashboard', href: '/admin/dashboard' };
        if (path === root.href) return [{ label: root.label }];
        if (/^\/admin\/users\/[^/]+\/listings$/.test(path)) {
            return [root, { label: 'Users', href: '/admin/users' }, { label: 'User listings' }];
        }
        if (/^\/admin\/tickets\/[^/]+$/.test(path)) {
            return [root, { label: 'Support tickets', href: '/admin/tickets' }, { label: 'Ticket' }];
        }
        return adminPages[path] ? [root, { label: adminPages[path] }] : [];
    }

    const links = accountLinks({ isProvider });
    const find = href => links.find(link => link.href === href);
    if (/^\/messages\/[^/]+$/.test(path)) return [{ label: 'Inbox', href: '/messages' }, { label: 'Conversation' }];
    if (/^\/my-listings\/[^/]+\/new$/.test(path)) return [{ label: 'My listings', href: '/my-listings' }, { label: 'Add listing' }];
    if (/^\/my-listings\/[^/]+\/[^/]+\/edit$/.test(path)) return [{ label: 'My listings', href: '/my-listings' }, { label: 'Edit listing' }];
    if (/^\/provider-applications\/[^/]+$/.test(path)) return [{ label: find('/become-provider').label, href: '/become-provider' }, { label: 'Application' }];
    if (path === '/portfolio/archive') return [{ label: 'Profile', href: '/profile' }, { label: 'Portfolio archive' }];
    if (path === '/requests') return [{ label: 'Inbox', href: '/messages' }, { label: 'Requests' }];
    if (path === '/my-listings' && !isProvider) return [{ label: 'My listings' }];
    const link = find(path);
    if (!link) return [];
    if (isProvider && ['/my-listings', '/provider/records'].includes(path)) {
        return [{ label: 'Dashboard', href: '/dashboard' }, { label: link.label }];
    }
    return [{ label: link.label }];
}
