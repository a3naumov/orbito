export const projects = [
    {
        name: 'Atlas',
        key: 'AT',
        lead: 'Sofia Chen',
        description: 'Product development and release planning',
        tone: 'slate',
    },
    {
        name: 'Beacon',
        key: 'BCN',
        lead: 'Mia Torres',
        description: 'Support requests and operational follow-up',
        tone: 'green',
    },
    {
        name: 'Studio',
        key: 'STU',
        lead: 'Noah Park',
        description: 'Design system and shared assets',
        tone: 'purple',
    },
] as const;

const additionalProjects = (
    [
        ['Support', 'SUP', 'Customer support and response workflows'],
        ['Systems', 'SYS', 'Internal systems and integrations'],
        ['Talent', 'TLT', 'Hiring and onboarding initiatives'],
        ['Telemetry', 'TLM', 'Product events and observability'],
        ['Templates', 'TMP', 'Reusable project templates'],
        ['Testing', 'TST', 'Test coverage and quality checks'],
        ['Tools', 'TLS', 'Internal tools and automations'],
        ['Training', 'TRN', 'Team training and documentation'],
        ['Travel', 'TRV', 'Team travel and event logistics'],
        ['Trust', 'TRS', 'Trust and account security'],
        ['Updates', 'UPD', 'Release notes and product announcements'],
        ['Usage', 'USG', 'Usage analytics and reports'],
        ['Web', 'WEB', 'Website and content improvements'],
        ['Workflows', 'WFL', 'Workflow design and automation'],
    ] as const
).map(([name, key, description]) => ({
    name,
    key,
    description,
    lead: 'Mia Torres',
    tone: 'green',
}));

export const projectList = [...projects, ...additionalProjects];
