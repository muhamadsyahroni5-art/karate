import { reactive } from 'vue';

/**
 * State global dialog konfirmasi. Dipakai oleh ConfirmDialog yang dipasang
 * sekali di AppLayout sehingga semua halaman memakai dialog in-app, bukan
 * window.confirm yang sering diblokir browser/webview.
 */
export const confirmState = reactive({
    open: false,
    title: 'Konfirmasi',
    message: '',
    detail: '',
    confirmLabel: 'Ya, Lanjutkan',
    cancelLabel: 'Batal',
    tone: 'danger',
});

let resolveCurrent = null;

/**
 * Tampilkan dialog konfirmasi dan tunggu pilihan pengguna.
 *
 * @param {string|{
 *     title?: string,
 *     message?: string,
 *     detail?: string,
 *     confirmLabel?: string,
 *     cancelLabel?: string,
 *     tone?: 'danger'|'primary'|'amber',
 * }} options
 * @returns {Promise<boolean>}
 */
export function confirmAction(options = {}) {
    const config = typeof options === 'string' ? { message: options } : options;

    if (resolveCurrent) {
        resolveCurrent(false);
        resolveCurrent = null;
    }

    confirmState.title = config.title ?? 'Konfirmasi';
    confirmState.message = config.message ?? 'Apakah Anda yakin ingin melanjutkan?';
    confirmState.detail = config.detail ?? '';
    confirmState.confirmLabel = config.confirmLabel ?? 'Ya, Lanjutkan';
    confirmState.cancelLabel = config.cancelLabel ?? 'Batal';
    confirmState.tone = config.tone ?? 'danger';
    confirmState.open = true;

    return new Promise((resolve) => {
        resolveCurrent = resolve;
    });
}

/**
 * Selesaikan dialog yang sedang terbuka.
 *
 * @param {boolean} value
 */
export function settleConfirm(value) {
    const resolver = resolveCurrent;

    resolveCurrent = null;
    confirmState.open = false;

    resolver?.(Boolean(value));
}
