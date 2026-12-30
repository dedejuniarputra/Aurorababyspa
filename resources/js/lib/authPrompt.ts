import { router } from '@inertiajs/vue3';

let isLoggingOut = false;

/**
 * Lazy-loads SweetAlert2 preconfigured with a compact, responsive mobile-first auth popup style.
 */
export async function loadAuthSwal() {
    const { default: Swal } = await import('sweetalert2');

    return Swal.mixin({
        background: '#ffffff',
        color: '#0f2342',
        buttonsStyling: false,
        customClass: {
            popup: 'aurora-swal-popup',
            icon: 'aurora-swal-icon',
            title: 'aurora-swal-title',
            htmlContainer: 'aurora-swal-html',
            actions: 'aurora-swal-actions',
            confirmButton: 'aurora-swal-confirm',
            cancelButton: 'aurora-swal-cancel',
            loader: 'aurora-swal-loader',
            timerProgressBar: 'aurora-swal-progress',
        },
    });
}

/**
 * Lazy-loads SweetAlert2 and asks the user to confirm before logging out.
 */
export async function confirmAndLogout(): Promise<void> {
    if (isLoggingOut) return;

    const Swal = await loadAuthSwal();

    const result = await Swal.fire({
        icon: 'warning',
        title: 'Yakin ingin keluar?',
        text: 'Anda perlu masuk kembali untuk mengakses akun.',
        showCancelButton: true,
        confirmButtonText: 'Ya, Keluar',
        cancelButtonText: 'Batal',
        reverseButtons: true,
        focusCancel: true,
    });

    if (!result.isConfirmed) return;

    isLoggingOut = true;
    router.post(
        route('logout'),
        {},
        {
            onFinish: () => {
                isLoggingOut = false;
            },
        },
    );
}
