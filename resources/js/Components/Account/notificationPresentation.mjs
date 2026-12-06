const services = {
    spaces: { label: 'Aadi Properties', icon: 'spaces' },
    haul: { label: 'Aadi Vehicles', icon: 'haul' },
    raketeer: { label: 'Aadi Rakets', icon: 'raketeer' },
};

export function notificationPresentation(item) {
    const service = item.service || item.href?.match(/^\/offers\/(spaces|haul|raketeer)(?:\/|$)/)?.[1];
    return services[service] || { label: 'Aadi', icon: 'info' };
}

export function createNotificationTracker() {
    const seen = new Set();
    let initialized = false;

    return items => {
        const fresh = initialized ? items.filter(item => !item.read && !seen.has(item.id)).reverse() : [];
        for (const item of items) seen.add(item.id);
        initialized = true;
        return fresh;
    };
}
