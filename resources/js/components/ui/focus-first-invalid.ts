import { nextTick } from 'vue';

/** Marks the FieldError messages: their text is announced when focus is already on the invalid control. */
const FIELD_ERROR_ATTRIBUTE = 'data-field-error';

/** Marks the live region created on first use and shared by the whole document. */
const ANNOUNCER_ATTRIBUTE = 'data-field-error-announcer';

/** Lets screen readers notice a newly created live region, and finish what they are saying, before a message. */
const ANNOUNCE_DELAY_MS = 100;

/** Messages are removed afterwards, so that reading the page later does not run into stale errors. */
const ANNOUNCEMENT_LIFETIME_MS = 7000;

/**
 * After a failed submission or step check, brings the member to the first invalid control inside `root`, so that the
 * error does not go unnoticed (WCAG 2.2 SC 3.3.1 and 4.1.3). Focus moves to the control, and screen readers read its
 * label, its invalid state and its error (aria-describedby). When focus is already on it (Enter pressed in the field
 * that failed), focus cannot move again, so its error is announced through a polite live region instead.
 *
 * Kit controls set aria-invalid on their focusable element (Reka UI forwards the focus of a RadioCards group to its
 * checked or first card); hidden controls, such as the other steps of a wizard, are skipped. Call it from the `onError`
 * of a visit (useForm has already stored the errors) or right after `form.setError()`.
 *
 * @returns whether an invalid control was found, so that the caller can fall back (to a heading, say) when none was.
 */
export async function focusFirstInvalid(root: ParentNode | null | undefined): Promise<boolean> {
    await nextTick();

    const control = Array.from(root?.querySelectorAll<HTMLElement>('[aria-invalid="true"]') ?? []).find(isFocusable);

    if (control === undefined) {
        return false;
    }

    if (control.contains(document.activeElement)) {
        announce(errorMessages(control));
    } else {
        control.focus();
    }

    return true;
}

/** Whether the element can take keyboard focus: in the tab order, enabled and rendered. */
function isFocusable(element: HTMLElement): boolean {
    return element.tabIndex >= 0 && !element.matches(':disabled') && element.getClientRects().length > 0;
}

/** The FieldError messages that the control points to with aria-describedby (its hint is left out). */
function errorMessages(control: HTMLElement): string {
    return (control.getAttribute('aria-describedby') ?? '')
        .split(/\s+/)
        .filter(Boolean)
        .map((id) => document.getElementById(id))
        .filter((element): element is HTMLElement => element?.hasAttribute(FIELD_ERROR_ATTRIBUTE) === true)
        .map((element) => element.textContent?.trim() ?? '')
        .filter(Boolean)
        .join(' ');
}

/** Says the message through the shared live region. Each message is a new entry, so a repeated error is said again. */
function announce(message: string): void {
    if (message === '') {
        return;
    }

    const region = liveRegion();
    const entry = document.createElement('p');
    entry.textContent = message;

    window.setTimeout(() => {
        region.append(entry);
        window.setTimeout(() => entry.remove(), ANNOUNCEMENT_LIFETIME_MS);
    }, ANNOUNCE_DELAY_MS);
}

/** The visually hidden, polite live region of the document, created on first use. */
function liveRegion(): HTMLElement {
    const existing = document.querySelector<HTMLElement>(`[${ANNOUNCER_ATTRIBUTE}]`);

    if (existing !== null) {
        return existing;
    }

    const region = document.createElement('div');
    region.setAttribute(ANNOUNCER_ATTRIBUTE, '');
    region.setAttribute('role', 'log');
    region.setAttribute('aria-live', 'polite');
    region.setAttribute('aria-relevant', 'additions');
    region.className = 'sr-only';
    document.body.append(region);

    return region;
}
