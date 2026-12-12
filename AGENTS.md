# Flutter UI/UX Design Rules

## Design Philosophy
- Design like a senior mobile product designer.
- Avoid generic AI-generated UI patterns.
- Prioritize usability, simplicity, and visual hierarchy.
- Reference real production mobile applications.

## Visual Rules
- Avoid excessive rounded cards.
- Avoid unnecessary gradients and shadows.
- Avoid nested containers without purpose.
- Use a consistent spacing system.
- Use intentional typography and font weights.
- Maintain a consistent icon style.
- Use whitespace intentionally.
- Do not put every section inside a card.
- Avoid decorative elements without a purpose.

## Flutter Implementation
- Centralize colors using ThemeData and ColorScheme.
- Centralize typography using TextTheme.
- Create reusable UI components.
- Avoid hardcoded styling across screens.
- Support different mobile screen sizes.
- Respect SafeArea and accessibility requirements.
- Handle loading, empty, error, and success states.

## Redesign Workflow
- Audit the existing UI before writing code.
- Use the UI/UX Pro Max skill.
- Establish a consistent design system.
- Preserve existing business logic, APIs, and navigation.
- Do not introduce unnecessary dependencies.
- Redesign one screen at a time.
- Run the app and inspect screenshots when possible.
- Run flutter analyze and relevant tests.
- Review the visual result before marking work complete.

# Backend Dashboard UI/UX Guidelines

## Design Direction
- Build a premium enterprise SaaS dashboard.
- Reference Stripe, Linear, Vercel and Attio.
- Prioritize usability and information density.
- Avoid generic AI-generated dashboard aesthetics.

## Visual Rules
- Avoid unnecessary gradients and glassmorphism.
- Avoid excessive rounded corners.
- Avoid oversized headings and KPI cards.
- Avoid unnecessary shadows and decorative icons.
- Use subtle borders and neutral backgrounds.
- Maintain consistent typography and spacing.
- Use accent colors intentionally.
- Use status colors only where meaningful.

## Dashboard Components
- Create a consistent sidebar and top navigation.
- Use compact, readable data tables.
- Support search, filtering and pagination.
- Provide consistent dropdowns and dialogs.
- Create reusable form components.
- Include loading, empty and error states.
- Use accessible and meaningful charts.
- Support responsive desktop and tablet layouts.

## Engineering Rules
- Preserve existing APIs and business logic.
- Preserve authentication and authorization.
- Preserve existing routes and functionality.
- Reuse the existing frontend framework.
- Do not introduce unnecessary dependencies.
- Centralize design tokens and shared components.
- Do not modify the backend or database schema.

## Workflow
- Audit the existing dashboard before editing.
- Use the installed UI/UX design skills.
- Establish a consistent design system.
- Redesign one representative page first.
- Inspect rendered browser screenshots.
- Test all affected functionality.
- Apply the approved design to remaining pages.
