// Input masks for Brazilian formats. The server always strips them back to digits.
const digits = (value, max) => String(value ?? '').replace(/\D/g, '').slice(0, max);

export function maskCpf(value) {
    return digits(value, 11)
        .replace(/(\d{3})(\d)/, '$1.$2')
        .replace(/(\d{3})(\d)/, '$1.$2')
        .replace(/(\d{3})(\d{1,2})$/, '$1-$2');
}

export function maskPhone(value) {
    const d = digits(value, 11);
    if (d.length <= 2) return d.length ? `(${d}` : '';
    if (d.length <= 7) return `(${d.slice(0, 2)}) ${d.slice(2)}`;
    return `(${d.slice(0, 2)}) ${d.slice(2, 7)}-${d.slice(7)}`;
}

export function maskCep(value) {
    return digits(value, 8).replace(/(\d{5})(\d)/, '$1-$2');
}

/** 0–4 score for the password strength meter (guidance only; the server enforces the rules). */
export function passwordScore(password) {
    if (!password) return 0;
    let score = password.length >= 8 ? 1 : 0;
    if (password.length >= 12) score++;
    if (/[a-z]/.test(password) && /[A-Z]/.test(password)) score++;
    if (/\d/.test(password) && /[^A-Za-z0-9]/.test(password)) score++;
    return Math.min(score, 4);
}
