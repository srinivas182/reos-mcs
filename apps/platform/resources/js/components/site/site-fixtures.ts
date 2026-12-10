import type { SiteBlock, SiteItem, SitePlan } from '@/types/site';

/** Realistic website sections for stories and tests (words as RealPod ships them). */
const item = (
    id: string,
    en: Record<string, string>,
    es: Record<string, string>,
    settings: Record<string, string | null> = {},
): SiteItem => ({ id, settings, text: { en, es } });

export const heroBlock: SiteBlock = {
    id: 'hero-1',
    type: 'hero',
    hidden: false,
    settings: {
        visual: 'plat',
        primary_href: '/get-started',
        secondary_href: '/for/agents',
        tone: 'blueprint',
    },
    text: {
        en: {
            badge: 'Now live in {state}',
            title: 'Your whole real estate career, in one place.',
            intro: 'Get licensed, pass the exam, stay compliant and grow your business. Courses, AI help and a virtual broker on the web and in the app, in English and Spanish.',
            primary: 'Start my license',
            secondary: "I'm already licensed",
        },
        es: {
            badge: 'Ya disponible en {state}',
            title: 'Toda su carrera en bienes raíces, en un solo lugar.',
            intro: 'Obtenga su licencia, apruebe el examen, cumpla con los requisitos y haga crecer su negocio.',
            primary: 'Comenzar mi licencia',
            secondary: 'Ya tengo licencia',
        },
    },
    items: [],
};

export const pathBlock: SiteBlock = {
    id: 'path-1',
    type: 'path',
    hidden: false,
    settings: { tone: 'plain' },
    text: {
        en: {
            title: 'Start wherever you are today',
            intro: 'RealPod follows the path from your first course to running a brokerage.',
        },
        es: {
            title: 'Comience desde donde está hoy',
            intro: 'RealPod acompaña el camino desde su primer curso hasta dirigir una agencia.',
        },
    },
    items: [
        item(
            'p1',
            {
                title: 'Becoming an agent',
                text: 'Qualifying courses, exam prep and practice tests.',
                link: 'Get licensed',
            },
            {
                title: 'Futuro agente',
                text: 'Cursos obligatorios y preparación para el examen.',
                link: 'Obtener mi licencia',
            },
            { href: '/for/candidates', icon: 'graduation' },
        ),
        item(
            'p2',
            {
                title: 'Licensed agent',
                text: 'CE tracked to your renewal and ads checked before they go out.',
                link: 'For agents',
            },
            {
                title: 'Agente con licencia',
                text: 'CE controlada hasta su renovación.',
                link: 'Para agentes',
            },
            { href: '/for/agents', icon: 'key' },
        ),
        item(
            'p3',
            {
                title: 'Broker or team leader',
                text: "Every agent's progress and one approvals queue.",
                link: 'For brokerages',
            },
            {
                title: 'Bróker o líder de equipo',
                text: 'El progreso de cada agente y una sola cola de aprobaciones.',
                link: 'Para agencias',
            },
            { href: '/for/brokerages', icon: 'building' },
        ),
        item(
            'p4',
            {
                title: 'Instructor or school',
                text: 'Build courses with AI and teach live classes.',
            },
            {
                title: 'Instructor o escuela',
                text: 'Cree cursos con IA y dé clases en vivo.',
            },
            { href: '/for/schools', icon: 'book' },
        ),
        item(
            'p5',
            {
                title: 'Service provider',
                text: "A verified profile in the agents' directory.",
            },
            {
                title: 'Proveedor de servicios',
                text: 'Un perfil verificado en el directorio de los agentes.',
            },
            { href: '/for/service-providers', icon: 'handshake' },
        ),
    ],
};

export const featuresBlock: SiteBlock = {
    id: 'features-1',
    type: 'features',
    hidden: false,
    settings: { tone: 'plain' },
    text: {
        en: { title: 'What your office gets' },
        es: { title: 'Lo que recibe su oficina' },
    },
    items: [
        item(
            'f1',
            {
                title: 'CE for the whole team',
                text: 'Who is current, who is due and who is late.',
            },
            {
                title: 'CE para todo el equipo',
                text: 'Quién está al día y quién está atrasado.',
            },
            { icon: 'calendar' },
        ),
        item(
            'f2',
            {
                title: 'One approvals queue',
                text: 'Ads, coordinator shares and documents wait in one queue.',
            },
            {
                title: 'Una sola cola de aprobaciones',
                text: 'Anuncios y documentos esperan en una sola cola.',
            },
            { icon: 'shield' },
        ),
        item(
            'f3',
            {
                title: 'Your policies, answered',
                text: 'The virtual broker answers agents from your manual.',
            },
            {
                title: 'Sus políticas, respondidas',
                text: 'El bróker virtual responde con su manual.',
            },
            { icon: 'message' },
        ),
        item(
            'f4',
            { title: 'Your brand', text: 'Your logo, colors and web address.' },
            {
                title: 'Su marca',
                text: 'Su logotipo, sus colores y su dirección web.',
            },
            { icon: 'building' },
        ),
    ],
};

export const showcaseBlock: SiteBlock = {
    id: 'showcase-1',
    type: 'showcase',
    hidden: false,
    settings: {
        visual: 'approvals',
        side: 'right',
        button_href: '/for/brokerages',
        tone: 'blueprint',
    },
    text: {
        en: {
            title: 'Run the office from one screen',
            intro: 'Brokers see who needs help before it turns into a problem.',
            button: 'See what brokers get',
        },
        es: {
            title: 'Dirija la oficina desde una sola pantalla',
            intro: 'Los brókers ven quién necesita ayuda a tiempo.',
            button: 'Ver lo que reciben los brókers',
        },
    },
    items: [
        item(
            's1',
            { text: "Every agent's courses, CE and license dates" },
            { text: 'Cursos, CE y fechas de licencia de cada agente' },
        ),
        item(
            's2',
            { text: 'One approvals queue for ads, shares and documents' },
            { text: 'Una sola cola de aprobaciones' },
        ),
    ],
};

export const statsBlock: SiteBlock = {
    id: 'stats-1',
    type: 'stats',
    hidden: false,
    settings: { tone: 'ink' },
    text: {
        en: { title: 'Built for {state}, from the first lesson' },
        es: { title: 'Hecho para {state} desde la primera lección' },
    },
    items: [
        item(
            'n1',
            {
                value: '180',
                label: 'hours of qualifying education, tracked hour by hour',
            },
            { value: '180', label: 'horas de educación obligatoria' },
        ),
        item(
            'n2',
            { value: '2', label: 'languages on every lesson' },
            { value: '2', label: 'idiomas en cada lección' },
        ),
        item(
            'n3',
            { value: '24/7', label: 'AI help from your course' },
            { value: '24/7', label: 'ayuda con IA desde su curso' },
        ),
        item(
            'n4',
            { value: '1', label: 'account on the web, iPhone and Android' },
            { value: '1', label: 'cuenta en la web, iPhone y Android' },
        ),
    ],
};

export const packagesBlock: SiteBlock = {
    id: 'packages-1',
    type: 'packages',
    hidden: false,
    settings: { buyer: 'candidate', tone: 'plain' },
    text: {
        en: {
            title: 'Getting licensed',
            intro: 'Prices for {state}.',
            empty: 'Packages for your state are coming soon.',
        },
        es: {
            title: 'Para obtener la licencia',
            intro: 'Precios para {state}.',
            empty: 'Los paquetes para su estado llegarán pronto.',
        },
    },
    items: [],
};

export const plans: SitePlan[] = [
    {
        id: 1,
        product: 'Texas Pre-license Monthly',
        description: null,
        includes: ['All courses while subscribed'],
        interval: 'month',
        amount: 7900,
        charge: null,
    },
    {
        id: 2,
        product: 'Texas Pre-license Complete',
        description: null,
        includes: [
            'All 6 qualifying courses (180 hours)',
            'Exam success course and full simulations',
            '2 instructor sessions included',
        ],
        interval: 'once',
        amount: 49900,
        charge: 39900,
    },
];

export const faqBlock: SiteBlock = {
    id: 'faq-1',
    type: 'faq',
    hidden: false,
    settings: { tone: 'plain' },
    text: {
        en: { title: 'Questions people ask first' },
        es: { title: 'Lo primero que nos preguntan' },
    },
    items: [
        item(
            'q1',
            {
                question: 'Can I study in Spanish?',
                answer: 'Yes. Lessons, practice questions and the AI tutor work in English and Spanish.',
            },
            {
                question: '¿Puedo estudiar en español?',
                answer: 'Sí. Las lecciones y el tutor con IA funcionan en inglés y español.',
            },
        ),
        item(
            'q2',
            {
                question: 'Do I need the app?',
                answer: 'No. Everything works in your browser.',
            },
            {
                question: '¿Necesito la app?',
                answer: 'No. Todo funciona en su navegador.',
            },
        ),
    ],
};

export const ctaBlock: SiteBlock = {
    id: 'cta-1',
    type: 'cta',
    hidden: false,
    settings: { primary_href: '/#roles', secondary_href: '/login' },
    text: {
        en: {
            title: 'Start where you are today',
            intro: 'Creating your account takes a few minutes.',
            primary: 'Get started',
            secondary: 'Sign in',
        },
        es: {
            title: 'Comience desde donde está hoy',
            intro: 'Crear su cuenta toma unos minutos.',
            primary: 'Comenzar',
            secondary: 'Iniciar sesión',
        },
    },
    items: [],
};

export const appBlock: SiteBlock = {
    id: 'app-1',
    type: 'app',
    hidden: false,
    settings: {},
    text: {
        en: {
            title: 'Take RealPod with you',
            intro: 'Lessons offline and reminders on time, on iPhone and Android.',
            soon: 'Coming soon to the App Store and Google Play',
        },
        es: {
            title: 'Lleve RealPod con usted',
            intro: 'Lecciones sin conexión y recordatorios a tiempo.',
            soon: 'Próximamente en App Store y Google Play',
        },
    },
    items: [],
};

export const textBlock: SiteBlock = {
    id: 'text-1',
    type: 'text',
    hidden: false,
    settings: { tone: 'plain' },
    text: {
        en: {
            title: 'Why RealPod',
            body: 'A real estate career runs through many systems.\n\nRealPod puts the whole path in one place.',
        },
        es: {
            title: 'Por qué RealPod',
            body: 'Una carrera en bienes raíces pasa por muchos sistemas.\n\nRealPod reúne todo el camino en un solo lugar.',
        },
    },
    items: [],
};

export const contactBlock: SiteBlock = {
    id: 'contact-1',
    type: 'contact',
    hidden: false,
    settings: {},
    text: {
        en: {
            title: 'Send us a message',
            intro: 'Tell us a little about you and what you are looking for.',
            success: 'Thank you. We will reply by email.',
        },
        es: {
            title: 'Envíenos un mensaje',
            intro: 'Cuéntenos un poco sobre usted.',
            success: 'Gracias. Le responderemos por correo electrónico.',
        },
    },
    items: [],
};
