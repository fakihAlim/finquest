export function assetUrl(path) {
    const base =
        typeof window !== 'undefined' && typeof window.__FQ_BASE_PATH__ === 'string'
            ? window.__FQ_BASE_PATH__
            : '';
    const clean = path.startsWith('/') ? path : `/${path}`;
    return `${base}${clean}`;
}
