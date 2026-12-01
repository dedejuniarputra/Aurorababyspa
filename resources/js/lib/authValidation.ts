const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

/** Validate trimmed email format and length for auth forms. */
export function validateEmail(email: string): string | null {
    if (!email) return 'Email wajib diisi.';
    if (!EMAIL_PATTERN.test(email)) return 'Format email tidak valid.';
    if (email.length > 255) return 'Email maksimal 255 karakter.';
    return null;
}

/** Validate password presence, safe length bounds, and optional complexity. */
export function validatePassword(password: string, requireComplexity = false): string | null {
    if (!password) return 'Kata sandi wajib diisi.';
    if (password.length < 8) return 'Kata sandi minimal 8 karakter.';

    if (requireComplexity) {
        if (password.length > 20) return 'Kata sandi maksimal 20 karakter.';
        if (!/\d/.test(password)) return 'Kata sandi harus mengandung minimal 1 digit angka.';
        if (!/[^a-zA-Z0-9\s]/.test(password)) {
            return 'Kata sandi harus mengandung minimal 1 spesial character (.,#$!).';
        }
        return null;
    }

    if (password.length > 255) return 'Kata sandi maksimal 255 karakter.';

    return null;
}

