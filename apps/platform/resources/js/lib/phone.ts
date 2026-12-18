/**
 * US phone numbers as people write them: (713) 555-0188.
 *
 * `typeUsPhone` formats as the person types (digits only, at most ten, a
 * leading 1 dropped); `showPhone` turns a stored +17135550188 into the same
 * shape and leaves other numbers as they are.
 */
export function typeUsPhone(input: string): string {
    let digits = input.replace(/\D/g, '');
    if (digits.length > 10 && digits.startsWith('1')) {
        digits = digits.slice(1);
    }
    digits = digits.slice(0, 10);

    if (digits.length === 0) return '';
    if (digits.length <= 3) return `(${digits}`;
    if (digits.length <= 6) return `(${digits.slice(0, 3)}) ${digits.slice(3)}`;

    return `(${digits.slice(0, 3)}) ${digits.slice(3, 6)}-${digits.slice(6)}`;
}

export function showPhone(phone: string): string {
    const digits = phone.replace(/\D/g, '');
    const us =
        digits.length === 11 && digits.startsWith('1')
            ? digits.slice(1)
            : digits.length === 10 && !phone.trim().startsWith('+')
              ? digits
              : null;

    return us === null ? phone : typeUsPhone(us);
}
