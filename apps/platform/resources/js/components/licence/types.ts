/** The licence journey (A10.3a) as the server presents it (LicenceJourneys). */
export type Portion = 'national' | 'state';

export type PortionResult = {
    passed: boolean | null;
    attempts: number;
    failed: number;
    on: string | null;
};

export type KitItem =
    | 'id'
    | 'confirmation'
    | 'final_simulation'
    | 'flashcards'
    | 'sleep';

export type Journey = {
    state: { code: string; name: string };
    steps: {
        code: string;
        title: string;
        detail: string;
        url: string | null;
        done_on: string | null;
        /** Checked off by REOS (the exam, once both portions are passed). */
        auto: boolean;
        /** Qualifying education: hours done on RealPod of the hours needed. */
        progress?: { done: number; needed: number } | null;
    }[];
    window: {
        filed_on: string | null;
        ends_on: string | null;
        days_left: number | null;
        months: number;
    };
    readiness: {
        percent: number | null;
        national: number | null;
        state: number | null;
        line: number;
        ready: boolean;
        simulations: number;
        needed: number;
    };
    exam: {
        vendor: string | null;
        book_url: string | null;
        on: string | null;
        estimated?: string | null;
        time: string | null;
        centre: string | null;
        days_to: number | null;
        directions_url: string | null;
    };
    kit: { items: { key: KitItem; done: boolean }[]; rules: string | null };
    results: {
        national: PortionResult;
        state: PortionResult;
        can_enter: boolean;
        attempts_allowed: number;
        passed_both: boolean;
    };
    retake: {
        portions: Portion[];
        topics: string[];
        more_education: boolean;
        attempts_left: Partial<Record<Portion, number>>;
    } | null;
    /** After passing: share the news (f05) until shared or skipped (A10.3b). */
    news: 'prompt' | 'shared' | 'skipped' | null;
    /** Broker offers (screen 17). */
    offers: {
        opted_in: boolean;
        city: string | null;
        open: number;
        /** Cities to pick from; empty means any city. */
        cities?: string[];
    };
};

/** A pass someone shared (f06). */
export type PassRow = {
    id: number;
    first_name: string;
    city: string | null;
    state: string;
    tip: string | null;
    on: string;
    congrats: number;
    sent: boolean;
    mine: boolean;
};

export type PassFeed = {
    week: number;
    state: string;
    readiness: number | null;
    passes: PassRow[];
};

/** A brokerage's offer (screen 17; recruiting). */
export type OfferRow = {
    id: string;
    brokerage: string;
    office_city: string;
    split_percent: number;
    monthly_fee_cents: number;
    fees: string | null;
    training: string | null;
    mentoring: boolean;
    /** Sponsored AI study help (A17.2): the candidate sees only that it's included. */
    ai_help?: boolean;
    /** The credits, for the brokerage only. */
    ai_credits?: number | null;
    message: string | null;
    status: 'open' | 'accepted' | 'declined' | 'withdrawn';
    rating: number | null;
    ratings: number;
    fit: boolean;
    contact: { name: string; email: string; phone: string | null } | null;
};

export type CandidateOffers = {
    opted_in: boolean;
    city: string | null;
    offers: OfferRow[];
};

/** A day such as "Mon, Dec 14" from "2026-12-14", whatever the viewer's zone. */
/** An exam time ("09:00") on the reader's clock style: "9:00 AM" (S23.8, B164). */
export function clockText(time: string, language: string): string {
    const [h, m] = time.split(':').map(Number);

    return new Intl.DateTimeFormat(language, {
        hour: 'numeric',
        minute: '2-digit',
        timeZone: 'UTC',
    }).format(new Date(Date.UTC(2026, 0, 1, h ?? 0, m ?? 0)));
}

/** The booked exam in one line: day, time at the test centre, and the centre. */
export function examLine(
    exam: { on: string | null; time: string | null; centre: string | null },
    language: string,
    centreTime: (time: string) => string,
): string {
    return [
        exam.on ? dayText(exam.on, language) : null,
        exam.time ? centreTime(clockText(exam.time, language)) : null,
        exam.centre,
    ]
        .filter(Boolean)
        .join(' · ');
}

export function dayText(day: string, language: string): string {
    // With the year when it isn't this year (S23.15, B334).
    const year = Number(day.slice(0, 4)) !== new Date().getFullYear();

    return new Intl.DateTimeFormat(language, {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
        ...(year ? { year: 'numeric' as const } : {}),
        timeZone: 'UTC',
    }).format(new Date(`${day}T00:00:00Z`));
}

/** Today as "2026-11-23" in the viewer's zone. */
export function todayIso(): string {
    const d = new Date();
    const pad = (n: number) => String(n).padStart(2, '0');

    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}

/** Switching to agent (A10.3c, f03 and 20). */
export type SwitchState = {
    number: string | null;
    check:
        | 'verified'
        | 'inactive'
        | 'name_mismatch'
        | 'not_found'
        | 'no_lookup'
        | null;
    checked_at: string | null;
    watching: boolean;
    record: {
        name: string;
        type: string;
        status: string;
        licensed_on: string | null;
        sponsor: string | null;
    } | null;
    can_switch: boolean;
    broker: { id: string; name: string } | null;
    switched: boolean;
};
